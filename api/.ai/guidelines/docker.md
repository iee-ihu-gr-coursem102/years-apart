# Years Apart — Docker-only workflow

- There is **no PHP, Composer or Node on the host**. Every command runs inside the Docker Compose containers, from the repository root:
  - `docker compose exec api php artisan <command>`
  - `docker compose exec api composer <command>`
  - `docker compose exec api vendor/bin/pint` (code style; CI runs `vendor/bin/pint --test`)
- Wherever the guidelines and skills below say `php artisan …`, `composer …`, `vendor/bin/…` or `php …`, **prefix the command with `docker compose exec api`**.
- Configuration comes from the **single root `.env`** (copied from the root `.env.example`). There is **no `api/.env`**. Never create one, and never run `key:generate` or `composer setup`.
- Services on the Docker network: MySQL host `mysql`, Redis host `redis`. Local URLs: API http://localhost:8000, SPA http://localhost:5173, API docs http://localhost:8000/api/docs.
- FrankenPHP runs in **Classic Mode** (no Octane/worker mode). Do not add Octane-specific code.
- Deployment target is a single **Azure Ubuntu VM** via GitHub Actions + GHCR (`docs/architecture/04_devops_docker_frankenphp_azure.md`), not Laravel Cloud.
