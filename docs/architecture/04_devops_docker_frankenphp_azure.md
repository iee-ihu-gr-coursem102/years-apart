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
├── client/                # React frontend (bind-mounted; node_modules in a Docker volume)
└── docker/                # Caddyfile.dev, php-dev.ini, mysql/init/ (creates the test DB)
```

### First-Run Commands (Identical Across Windows, WSL2, Mac & Linux)
1. `.env.example` ships with a dummy local `APP_KEY` and local `DB_PASSWORD` / `REDIS_PASSWORD` pre-filled (passed via `env_file: .env`).
2. Run:
   ```bash
   cp .env.example .env
   docker compose build
   docker compose run --rm api composer install
   docker compose run --rm client npm install
   docker compose up -d
   docker compose exec api php artisan migrate
   docker compose exec api php artisan dev:seed
   ```
* `dev:seed` loads categories and sample approved artifacts from a JSON file in the repo and **refuses to run** when `APP_ENV=production`.
* Commit `.gitattributes` (`* text=auto eol=lf`). Never hardcode `platform:` in Compose files—all base images are native multi-arch (`amd64` + `arm64`).

### Local Data Storage (Named Docker Volumes — ADR-17)

**What it is:** A named volume is storage that Docker creates and manages itself, outside the project folder. It is declared once in `compose.yaml` and mounted into a container by name, instead of pointing at a host folder such as `./data/mysql`. Data in a named volume survives `docker compose down` and container rebuilds.

| Volume | Mounted At | Holds |
| :--- | :--- | :--- |
| `mysql_data` | `mysql:/var/lib/mysql` | MySQL databases (`years_apart`, `years_apart_testing`) |
| `redis_data` | `redis:/data` | Redis append-only file (game sessions, locks) |
| `caddy_data` / `caddy_config` | `api:/data`, `api:/config` | Caddy certificates & runtime config |
| `client_node_modules` | `client:/app/node_modules` | Linux-native npm packages (local dev only) |

**Why we chose it (instead of `./data/` bind mounts):**
* **Performance:** On macOS and Windows, bind-mounted folders go through a slow file-sharing layer. Database I/O on a named volume runs at native Linux speed.
* **No permission problems:** MySQL and Redis write files as their own internal users. In a host folder these files end up with the wrong owner on Linux, or cause permission errors on Windows. Named volumes avoid this completely.
* **Same on every OS:** No `data/` folder to create, `.gitignore` or clean up, and no OS-specific paths.
* **Same as production:** The Azure VM already uses named volumes (`mysql_data`), so local and production storage behave the same way.
* **Correct native binaries:** `client_node_modules` keeps Linux-built packages (Vite 8 / Rolldown) separate from any macOS/Windows `node_modules` on the host.

**Everyday commands:**
```bash
docker volume ls                 # list volumes (prefixed with the project name, e.g. years-apart_mysql_data)
docker compose down              # stop containers — data is kept
docker compose down -v           # stop AND delete all volumes (fresh database, re-run npm install & migrate)
```
To browse the data, connect a database client (TablePlus, DBeaver, MySQL Workbench) to `127.0.0.1:3306`, rather than opening files on disk.

---

## 2. The 3 Docker Compose Files

| File | Environment | Containers & Storage |
| :--- | :--- | :--- |
| `compose.yaml` | Shared Base | `api` (FrankenPHP 8.5), `mysql` (`mysql:9.7`), `redis` (`redis:8-alpine`), `env_file: .env`, healthchecks (`/up`, `mysqladmin ping`, `redis-cli -a $$REDIS_PASSWORD ping`), named volumes `mysql_data`, `redis_data`, `caddy_data`, `caddy_config`. |
| `compose.override.yaml` | **Local Dev** | **4 containers:** adds `client` (Vite), bind-mounts `./api:/app` and `./client:/app` (with a named `client_node_modules` volume), exposes MySQL/Redis on `127.0.0.1`. Data lives in named volumes `mysql_data` / `redis_data` (reset with `docker compose down -v`). |
| `compose.prod.yaml` | **Azure VM** | **3 containers:** pulls pre-built GHCR `api` image, mounts named volume `mysql_data:/var/lib/mysql`, `caddy_data:/data`, `caddy_config:/config`. Soft memory limits (`mem_reservation`), MySQL `innodb-buffer-pool-size=512M`, Redis `--maxmemory 128mb --maxmemory-policy volatile-lru --requirepass ${REDIS_PASSWORD}`. DB/Redis ports closed to public internet. |

---

## 3. Production FrankenPHP Build & Inverted Caddyfile

### Multi-Stage `api/Dockerfile` (Build Context: Monorepo Root)
* **Stage 1 (`frontend_builder`):** `node:26-alpine` runs `npm ci && npm run build` in `client/`.
* **Stage 2 (`base`):** `dunglas/frankenphp:1-php8.5-alpine` installs `pdo_mysql`, `redis`, `intl`, `zip`, `opcache`, `bcmath` (drops `pcntl`, which is Octane-only) and copies `php.ini-production` + opcache config.
* **Stage 3 (`dev`):** Copies `docker/frankenphp/Caddyfile.dev`.
* **Stage 4 (`prod`):** Installs `composer install --no-dev --optimize-autoloader`, runs `php artisan filament:assets`, copies `/client/dist` into `/app/public_spa`, and copies `docker/frankenphp/Caddyfile.prod`.
* `.dockerignore` excludes `.env`, `vendor`, `node_modules`, `.git`, and `docs/`.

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

* **API docs need no Caddy rule:** `/api/docs*` and the Swagger UI assets under `/vendor/api-platform/*` are not in `@spa`, so they fall through to Laravel (`php_server` serves the static files from `/app/public`). The assets are published by composer's `post-autoload-dump` script during `composer install`, including the `prod` stage's `--no-dev` install.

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
   * Runs on Ubuntu with MySQL 9.7 and Redis 8 service containers.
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