# 05 — DevOps, Docker, FrankenPHP & Azure Deployment

## 1. Local Development Setup (Plain `docker compose`, Zero Automation)

Teammates need only **Docker Desktop**. Nothing runs automatically on container startup—every step is explicit, with **no `Makefile`** and **no `.env` bind-mount hacks**.

### Local Workspace Layout
```text
years-apart/
├── compose.yaml
├── compose.override.yaml
├── compose.prod.yaml
├── .env                   # Single root .env (copied from .env.example)
├── api/                   # Laravel backend (bind-mounted)
├── client/                # React frontend (bind-mounted)
└── data/                  # Local mounted volumes (data/mysql, data/redis) — in .gitignore & .dockerignore
```

### First-Run Commands (Identical Across Windows, WSL2, Mac & Linux)
1. `.env.example` ships with a dummy local `APP_KEY` and local `DB_PASSWORD` / `REDIS_PASSWORD` pre-filled (passed via `env_file: .env`).
2. Run:
   ```bash
   cp .env.example .env
   docker compose run --rm api composer install
   docker compose run --rm client npm install
   docker compose up -d
   docker compose exec api php artisan migrate
   docker compose exec api php artisan dev:seed
   ```
* `dev:seed` loads categories and sample approved artifacts from a JSON file in the repo and **refuses to run** when `APP_ENV=production`.
* Commit `.gitattributes` (`* text=auto eol=lf`). Never hardcode `platform:` in Compose files—all base images are native multi-arch (`amd64` + `arm64`).

---

## 2. The 3 Docker Compose Files

| File | Environment | Containers & Storage |
| :--- | :--- | :--- |
| `compose.yaml` | Shared Base | `api`, `mysql`, `redis`, `env_file: .env`, healthchecks (`mysqladmin ping`, `redis-cli -a $$REDIS_PASSWORD ping`). Declares **no** MySQL storage path. |
| `compose.override.yaml` | **Local Dev** | **4 containers:** adds `client` (Vite), bind-mounts `./api:/app`, `./client:/app`, `./data/mysql:/var/lib/mysql`, `./data/redis:/data`. |
| `compose.prod.yaml` | **Azure VM** | **3 containers:** pulls pre-built GHCR `api` image, mounts named volume `mysql_data:/var/lib/mysql`, `caddy_data:/data`, `caddy_config:/config`. Soft memory limits (`mem_reservation`), MySQL `innodb-buffer-pool-size=512M`, Redis `--maxmemory 128mb --maxmemory-policy volatile-lru --requirepass ${REDIS_PASSWORD}`. DB/Redis ports closed to public internet. |

---

## 3. Production FrankenPHP Build & Inverted Caddyfile

### Multi-Stage `api/Dockerfile` (Build Context: Monorepo Root)
* **Stage 1 (`frontend_builder`):** `node:22-alpine` runs `npm ci && npm run build` in `client/`.
* **Stage 2 (`base`):** `dunglas/frankenphp:1-php8.4-alpine` installs `pdo_mysql`, `redis`, `intl`, `zip`, `opcache`, `bcmath` (drops `pcntl`, which is Octane-only) and copies `php.ini-production` + opcache config.
* **Stage 3 (`dev`):** Copies `docker/frankenphp/Caddyfile.dev`.
* **Stage 4 (`prod`):** Installs `composer install --no-dev --optimize-autoloader`, runs `php artisan filament:assets`, copies `/client/dist` into `/app/public_spa`, and copies `docker/frankenphp/Caddyfile.prod`.
* `.dockerignore` excludes `.env`, `vendor`, `node_modules`, `.git`, and `data/`.

### Production `docker/frankenphp/Caddyfile.prod` (Inverted `@spa` Matcher)
```caddyfile
{$SERVER_NAME:localhost} {
    encode zstd gzip

    @spa path / /auth /quick-play /categories /dashboard /profile /play/* /assets/* /fallback-artifact.svg /favicon.ico
    handle @spa {
        root * /app/public_spa
        try_files {path} /index.html
        file_server
    }

    handle {
        root * /app/public
        php_server
    }
}
```

---

## 4. Azure VM Setup (Azure for Students — Dead Simple)

* **VM:** Single Ubuntu Linux VM (`Standard_B2s` or closest 4 GB Intel/AMD SKU allowed by the student subscription; avoid 1 GB and ARM). 30 GB Standard SSD + Static Public IP + free Azure DNS label (`<app-name>.<region>.cloudapp.azure.com`).
* **Cost Control:** Create a $50 budget alert (50% / 80%), enable nightly **Auto-shutdown** (Stop *deallocated*), never upgrade to Pay-as-you-go.
* **Networking & Security:** Open only `80/tcp`, `443/tcp`, `443/udp`, and key-only `22/tcp`. Keep MySQL and Redis internal to Docker.
* **Logs & Backups:** Default Docker logging (no `journald` host config; clear logs manually on the VM if needed). No paid backups—data is protected by the named `mysql_data` volume and never running `migrate:fresh` in production.
* **Runbook & Exam Fallback:** Maintain `RUNBOOK.md` (start/stop VM, rollback to previous GHCR tag, and rehearsed local laptop `docker compose up` + `dev:seed` fallback).

---

## 5. CI/CD Pipeline (GitHub Actions + GHCR)

The Azure VM **never** builds React or PHP. GitHub Actions tests, bakes the production image, pushes it to **GHCR**, and SSHs into Azure to pull and restart.

1. **CI (`.github/workflows/ci.yml` — Every PR to `main`):**
   * Runs on Ubuntu with MySQL 8.4 and Redis service containers.
   * Executes `vendor/bin/pint --test` and `vendor/bin/pest`.
2. **CD (`.github/workflows/deploy.yml` — On merge to `main` + manual `workflow_dispatch`):**
   * **Test job:** Runs Pint + Pest (deploy only runs if green).
   * **Build job:** Builds `api/Dockerfile` (`target: prod`) and pushes `ghcr.io/iee-ihu-gr-coursem102/years-apart:latest` and `:${{ github.sha }}` to GHCR. *(Set the GHCR package visibility to **Public** after the first push for unlimited free pulls.)*
   * **Deploy job:** SSHs into Azure (`AZURE_VM_HOST`, `AZURE_VM_USER`, `AZURE_SSH_KEY`) and runs:
     ```bash
     cd /opt/years-apart
     export IMAGE_TAG=${{ github.sha }}
     docker compose -f compose.yaml -f compose.prod.yaml pull api
     docker compose -f compose.yaml -f compose.prod.yaml up -d
     docker compose -f compose.yaml -f compose.prod.yaml exec -T api php artisan migrate --force
     docker compose -f compose.yaml -f compose.prod.yaml exec -T api php artisan optimize
     docker image prune -af --filter "until=72h"
     ```
   * Verify health via `GET https://<domain>/up`.