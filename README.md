# Years Apart

> **Status: Work in Progress (WIP)**  
> This repository is in active development. The local Docker stack is ready (see [Local Development](#local-development-docker)); application features are being added incrementally.

## About the Project

**Years Apart** is an interactive cultural heritage web game developed for the *Software Engineering for Web Applications* course (MSc in Web Intelligence, International Hellenic University).

Players are presented with two cultural heritage artifacts sourced from **Europeana** and must guess which one was created earlier. After each choice, the game reveals the historical dates, materials, and a short description of both artifacts. Guests can jump straight into a 10-round Quick Play session, while registered members can choose specific categories, track their progress on a personal dashboard, and compete on the leaderboard.

### Tech Stack
* **Frontend:** React 19 + Tailwind CSS 4 (Vite 8, Node 26 LTS)
* **Backend & Admin:** Laravel 13 (PHP 8.5), Sanctum, Socialite (GitHub OAuth), Filament v5
* **API Documentation:** API Platform for Laravel (OpenAPI / Swagger UI at `/api/docs`)
* **Dev Tooling:** Laravel Boost (AI guidelines, skills & MCP server for AI coding assistants)
* **Database & Cache:** MySQL 9.7 LTS, Redis 8
* **Runtime & Deployment:** FrankenPHP (Caddy, Classic Mode), Docker Compose, GitHub Actions, Azure VM

---

## Local Development (Docker)

The whole stack runs in Docker with **the same commands on Windows (WSL2), macOS (Apple Silicon & Intel) and Linux**. Every base image is official multi-arch (`linux/amd64` + `linux/arm64`), so there are no OS-specific Compose files.

| Container | Image | Purpose |
| :--- | :--- | :--- |
| `api` | `dunglas/frankenphp:1-php8.5-alpine` | Laravel 13 on FrankenPHP (Classic Mode, no Octane) |
| `client` | `node:26-alpine` | Vite dev server with hot reload |
| `mysql` | `mysql:9.7` | Primary database (`utf8mb4_0900_ai_ci`) |
| `redis` | `redis:8-alpine` | Game sessions, cache & locks |

### Prerequisites
* **Docker Desktop** (or Docker Engine + Compose v2 on Linux). Nothing else: PHP, Composer and Node run inside the containers.
* **Windows:** use **WSL2** and clone the repository **inside the Linux filesystem** (for example `~/code/years-apart`), **not** under `C:\` / `/mnt/c/...`. Files on the Windows drive are very slow through Docker, and hot reload cannot detect changes there. Open the folder from WSL (`code .`) and run every command in the WSL terminal.
* **Linux:** after copying `.env`, set `UID` and `GID` to the output of `id -u` and `id -g` so files created by the containers belong to you.

### First run
```bash
cp .env.example .env                         # single root env file, local-only defaults
docker compose build
docker compose run --rm api composer install
docker compose run --rm client npm install
docker compose up -d
docker compose exec api php artisan migrate
docker compose exec api php artisan dev:seed          # categories, approved artifacts, sample accounts and games (no API key needed)
docker compose exec api php artisan app:create-user   # asks for nickname, email, password, admin yes/no
```

To import artifacts from Europeana, set `EUROPEANA_API_KEY` in `.env` (free key: https://pro.europeana.eu/page/get-api), then restart the API container (`docker compose up -d api`).

| URL | What |
| :--- | :--- |
| http://localhost:5173 | React app (Vite). Proxies `/api`, `/sanctum`, `/auth/*`, `/admin`, `/livewire` to Laravel |
| http://localhost:8000 | Laravel directly (`/up` health check, `/api/health` stack check) |
| http://localhost:8000/api/docs | Interactive API documentation (Swagger UI) |
| http://localhost:8000/admin | Hidden admin panel (Filament). Administrators only: guests are sent to `/admin/login`, non-admins get `403`. Not linked from the React app |
| `localhost:3306` | MySQL (`DB_USERNAME` / `DB_PASSWORD` from `.env`). Also creates `years_apart_testing` for tests |
| `localhost:6379` | Redis (password `REDIS_PASSWORD` from `.env`) |

The MySQL and Redis ports are bound to `127.0.0.1` only. If one is already taken on your machine, change `APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT` or `FORWARD_REDIS_PORT` in `.env`.

### Everyday commands
```bash
docker compose up -d                              # start the 4 containers
docker compose ps                                 # status / health
docker compose logs -f api client                 # follow logs
docker compose exec api php artisan <command>     # artisan, e.g. migrate, make:model
docker compose exec api php artisan app:create-user               # create a user (asks for anything missing)
docker compose exec api php artisan app:create-user admin you@example.com secret123 yes   # same, all at once
docker compose exec api php artisan dev:seed      # JSON file -> your database (safe to repeat, blocked in production)
docker compose exec api php artisan dev:export    # your approved artifacts -> JSON file, to commit for the team
docker compose exec api vendor/bin/pest           # run the test suite
docker compose exec api php artisan cs            # fix code style with Pint
docker compose exec api php artisan cs --test     # only check code style, change nothing
docker compose exec api composer require <pkg>    # PHP packages
docker compose exec client npm install <pkg>      # JS packages (node_modules lives in a Docker volume)
docker compose down                               # stop (data is kept)
docker compose down -v                            # stop AND wipe MySQL/Redis data & node_modules
```

### Notes
* **One `.env` only**, at the repository root. Laravel has no `api/.env`; Compose passes the variables to the containers. Never commit `.env`. The committed `.env.example` holds only local-only dummy values.
* **Admin panel (`/admin`):** manage Users and Categories, run "Import from Europeana" on the Artifacts page (1–100 items per click, saved as *pending*), then edit, approve or reject each artifact. Create the first administrator with `app:create-user` (answer `yes` to admin).
* **Sample accounts (`dev:seed`, local only):** admin `admin@yearsapart.test`; members `maria@yearsapart.test`, `nikos@yearsapart.test`, `eleni@yearsapart.test`. Password for all: `password123`.
* **Sharing curated artifacts:** approve them in `/admin`, run `dev:export`, and commit `api/database/seeders/data/sample-dataset.json`. Teammates pull it and run `dev:seed`, which never changes records they already have.
* **Tests never touch your data.** Pest runs against the separate `years_apart_testing` database (forced in `api/phpunit.xml`), and `tests/TestCase.php` refuses to start if it would point anywhere else. No test calls Europeana or a museum website: HTTP is faked and stray requests fail.
* **No email/SMTP container.** The app has no email flows. Local login uses email + password; GitHub OAuth is configured only in production.
* **Hot reload not working?** Set `VITE_USE_POLLING=true` in `.env` and run `docker compose up -d client`. It is only needed when the repository sits on a slow or network filesystem.
* **AI assistants (Laravel Boost):** Agent instructions live in the root `CLAUDE.md`, `api/CLAUDE.md` (generated by Boost; edit our rules in `api/.ai/guidelines/`, then run `docker compose exec api php artisan boost:update`). The `laravel-boost` MCP server in `.mcp.json` runs inside the `api` container, so start the stack first.
* **Learning React with Claude (frontend team):** `client/` ships mentor skills: Claude explains each concept, gives you tasks, reviews your code and prepares you for the oral exam, while **you** write the code. Start Claude Code inside `client/` (`cd client && claude`), then type `/years-apart-mentor` (or `/years-apart-mentor status`, `quiz`, `summary`, `exam`). Your progress is saved in `.learning/PROGRESS.md` (git-ignored, personal). Details: `client/CLAUDE.md`.
* **Line endings:** `.gitattributes` forces LF. If you cloned before it existed on Windows, run `git add --renormalize .`.

---

## Project Structure

```text
years-apart/
├── .github/
│   └── workflows/
│       ├── ci.yml                       # Pint + Pest on every pull request
│       └── deploy.yml                   # Test -> build image -> push to GHCR -> deploy to Azure VM
├── api/                                 # Laravel backend (application code only)
│   ├── Dockerfile                       # Multi-stage: base, dev, prod (includes React build)
│   ├── app/
│   │   ├── Console/Commands/            # CodeStyleCommand (cs), CreateUserCommand (app:create-user), DevSeedCommand, DevExportCommand; planned: EuropeanaSyncCommand
│   │   ├── Contracts/                   # EuropeanaClientInterface (tests swap in a fake client)
│   │   ├── DTOs/                        # Data passed between layers (SearchCriteria, ImportSummary, NewUserData, ...)
│   │   ├── Enums/                       # ArtifactStatus (pending / approved / rejected), DiscardReason
│   │   ├── Filament/
│   │   │   ├── Resources/               # UserResource, ArtifactResource, CategoryResource (/admin)
│   │   │   └── Support/                 # ExternalLink (safe new-tab links)
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Api/                 # Thin JSON API controllers
│   │   │   │   └── Auth/                # GitHubAuthController (web routes)
│   │   │   ├── Requests/                # Form Request validation
│   │   │   └── Resources/               # JSON API Resources
│   │   ├── Models/
│   │   ├── Providers/Filament/          # AdminPanelProvider (/admin panel setup)
│   │   ├── Repositories/                # The only database layer: ArtifactRepository, CategoryRepository, UserRepository
│   │   ├── Services/                    # Europeana import (client, mapper, date parser, image checker), users,
│   │   │                                #   categories, artifact curation, game engine, dashboard & leaderboard
│   │   └── Support/                     # HistoricalYear (-478 -> "478 BCE")
│   ├── config/
│   │   └── game.php                     # Rounds, points, min year gap, category minimum, leaderboard size
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   │       └── data/                    # Sample JSON datasets for local seeding
│   ├── routes/                          # api.php, web.php
│   ├── phpunit.xml                      # Test environment configuration
│   └── tests/
│       ├── Fakes/                       # FakeEuropeanaClient
│       ├── Feature/
│       ├── Unit/
│       └── Fixtures/europeana/          # Real Europeana search responses (trimmed, API key redacted)
├── client/                              # React + Tailwind CSS (Vite) frontend
│   ├── Dockerfile                       # Local development (Vite)
│   ├── public/
│   │   └── fallback-artifact.svg        # Fallback image for unavailable museum URLs
│   └── src/
│       ├── api/                         # HTTP client & API wrappers
│       ├── context/                     # AuthContext
│       ├── hooks/                       # useGameSession
│       ├── components/                  # layout/, game/, dashboard/, common/
│       ├── pages/
│       ├── utils/                       # formatYear.js
│       ├── App.jsx
│       └── main.jsx
├── docker/
│   ├── frankenphp/
│   │   ├── Caddyfile.dev                # Local web server config (Classic Mode, HTTP :80)
│   │   ├── php-dev.ini                  # Local PHP settings
│   │   ├── Caddyfile.prod               # Production SPA + Laravel routing
│   │   └── php.ini                      # Production PHP + OPcache settings
│   └── mysql/
│       └── init/01-testing-db.sh        # Creates the local test database on first run
├── docs/
│   ├── project-description.md           # Application description
│   ├── team-roles.md                    # Scrum roles
│   ├── functional-requirements.md       # Requirements, priorities & assignments
│   ├── use-case-diagram.md              # Use-case diagram
│   ├── mockups/                         # Interactive wireframe & exported Figma screens
│   ├── ux/                              # UX test plan & results
│   ├── architecture/                    # System architecture & ADR documents
│   └── meeting-notes/                   # Team meeting notes
├── .dockerignore
├── .env.example                         # Single root environment template
├── .gitattributes                       # Enforces LF line endings
├── .gitignore
├── compose.yaml                         # Shared services (api, mysql, redis)
├── compose.override.yaml                # Local development overrides
├── compose.prod.yaml                    # Production (Azure VM) overrides
├── README.md
└── RUNBOOK.md                           # Server operations, rollback & fallback steps