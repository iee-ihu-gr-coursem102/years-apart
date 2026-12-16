# 01 — System Overview

## 1. Project Summary

**Years Apart** is a English-language cultural heritage web game built for the *Software Engineering for Web Applications* course (MSc in Web Intelligence, International Hellenic University). Players are presented with two cultural heritage artifacts from the same category and must guess which one was created earlier. After each selection, the application reveals both historical dates, materials, English descriptions, and Europeana attribution.

* **Target Language (MVP):** English only (`en`, `APP_LOCALE=en`)
* **Team:** 7-person Scrum team (tracked in Jira, delivered via GitHub: `https://github.com/iee-ihu-gr-coursem102/years-apart`)
* **Key Deadlines:** Intermediate milestone on **13 December 2026**; final delivery on **6 January 2027**
* **Core Course Constraints:**
  * All Europeana API communication happens strictly on the backend (API key never exposed to the browser).
  * Substantial curated dataset stored in a relational database (MySQL), targeting 40+ approved artifacts per playable category (minimum 20).
  * Clean, modular Object-Oriented code (target: methods $\le 15$ lines).
  * Deployed and publicly accessible online on a real server.

---

## 2. High-Level Architecture

In production on Azure, **FrankenPHP** (classic mode, powered by Caddy) acts as both the HTTPS reverse proxy and PHP application server. It serves the compiled React SPA (`/`) alongside the Laravel **RESTful API** (`/api/*`), GitHub OAuth routes (`/auth/github/*`), and the hidden developer-only Filament admin panel (`/admin/*`) from a single origin—eliminating CORS friction and enabling secure cookie-based authentication.

```mermaid
flowchart TB
    Browser[Player Browser / Mobile]
    AdminBrowser[Developer Browser /admin]

    subgraph AzureVM["Azure Ubuntu VM (Standard_B2s — 4 GB RAM)"]
        subgraph Docker["Docker Compose (Production: 3 Containers)"]
            FrankenPHP["api Container\nFrankenPHP (Caddy + PHP 8.5)\nAuto-HTTPS (80/443)"]
            StaticSPA["React + Tailwind\nCompiled /dist Static Files"]
            LaravelAPI["Laravel RESTful API\nSanctum + Socialite + Pest"]
            Filament["Filament v5\n/admin (Hidden, Dev-Only)"]
            MySQL[(mysql Container\nMySQL 9.7 LTS\nNamed Volume)]
            Redis[(redis Container\nRedis 8\nActive Games + Locks)]
        end
    end

    Europeana[Europeana Search API\nprofile=rich]
    GitHubOAuth[GitHub OAuth]

    Browser -- "HTTPS (/, /api/*, /auth/github/*)" --> FrankenPHP
    AdminBrowser -- "HTTPS (/admin/*)" --> FrankenPHP

    FrankenPHP --> StaticSPA
    FrankenPHP --> LaravelAPI
    FrankenPHP --> Filament

    LaravelAPI --> MySQL
    LaravelAPI --> Redis
    Filament --> MySQL
    Filament -- "Manual Sync (Batch 15-30)" --> Europeana
    LaravelAPI -- "OAuth Redirect/Callback" --> GitHubOAuth
```

---

## 3. Technology Stack

| Layer | Technology | Role in Years Apart |
| :--- | :--- | :--- |
| **Frontend** | React 19 + Tailwind CSS 4 (Vite 8, Node 26 LTS) | English-only SPA, 9 player-facing flows across 7 routes, pure-Tailwind bar charts. |
| **Backend API** | Laravel 13 (PHP 8.5) | **RESTful API** (`/api/*`), clean OOP service layer, Sanctum SPA cookie auth, Socialite GitHub OAuth. |
| **Web Server / Proxy** | FrankenPHP (Classic Mode) | Caddy + PHP binary (no Octane/worker mode). Auto-HTTPS, serves React `/dist` + Laravel. |
| **Admin Panel** | Filament v5 (inside `api`) | Developer-only `/admin` panel for User Management and Europeana Import/Review. |
| **Primary Database** | MySQL 9.7 LTS | Users, login sessions (`SESSION_DRIVER=database`), categories, curated artifacts, completed games. |
| **Game State & Locks** | Redis 8 | Ephemeral 10-round game sessions (1-hour TTL JSON payload) and `Cache::lock` concurrency guards. |
| **External Data** | Europeana Search API | Queried strictly from backend via Filament Action or Artisan CLI—never live in gameplay. |
| **API Documentation** | API Platform for Laravel 5.0 (docs-only) | Interactive Swagger UI + OpenAPI 3.2 spec at `/api/docs`, generated from per-feature documentation classes (ADR-18). |
| **Testing & Style** | Pest + Laravel Pint | Automated API feature/unit tests (with MySQL + Redis in CI) and code style checks. |
| **Infrastructure** | Docker + Azure Ubuntu VM | Multi-arch containers locally; GitHub Actions bakes & pushes prod image to GHCR; VM only pulls. |
| **CI/CD** | GitHub Actions | Automated Pint + Pest on PRs; build → GHCR push → SSH pull/restart on merge to `main`. |
| **Dev Tooling (local only)** | Laravel Boost | AI coding guidelines, agent skills and an MCP server (run inside the `api` container) for the team's AI assistants (ADR-20). Dev dependency, never deployed. |

### Optional Stretch Goals (Strictly Deferred Until MVP Is Complete)
* **Azure AI Translator (F0 Free Tier):** 2M characters/month free for translating non-English Europeana descriptions into English during sync.
* **`fail2ban`:** SSH brute-force protection on the Azure VM (low priority since SSH is key-only).

---

## 4. Monorepo Directory Structure

```text
years-apart/
├── .gitattributes                 # Enforces LF line endings across Windows & Mac
├── .gitignore                     # Ignores .env, vendor/, node_modules/
├── .dockerignore                  # Excludes .env, vendor/, node_modules/, .git, docs/
├── .env.example                   # Pre-filled local defaults (dummy APP_KEY, DB/Redis passwords)
├── .github/
│   └── workflows/
│       ├── ci.yml                 # Pint + Pest (MySQL + Redis) on every PR to main
│       └── deploy.yml             # Test -> Build & push to GHCR -> SSH pull & up on Azure
├── api/                           # Laravel RESTful API + Filament v5 + Pest tests (bind-mounted locally)
│   ├── Dockerfile                 # Multi-stage (frontend_builder, base, dev, prod)
│   ├── app/
│   ├── database/
│   ├── routes/
│   └── tests/
├── client/                        # React + Tailwind CSS (Vite) frontend (bind-mounted locally)
│   ├── Dockerfile                 # Dev stage (Vite hot-reload)
│   └── src/
├── docker/
│   └── frankenphp/
│       ├── Caddyfile.dev          # Local dev Caddy config
│       └── Caddyfile.prod         # Production Caddy config (Auto-HTTPS + inverted @spa matcher)
├── docs/
│   ├── mockups/                   # Exported PNGs + interactive wireframe HTML
│   └── architecture/              # These 6 architecture documents
├── compose.yaml                   # Shared base services (api, mysql, redis) + healthchecks
├── compose.override.yaml          # Local dev only (4 containers: adds Vite client, bind mounts, localhost ports)
├── compose.prod.yaml              # Azure VM only (3 containers: GHCR image, named mysql_data volume)
├── RUNBOOK.md                     # Start/stop VM, rollback tag, local laptop exam fallback
└── README.md                      # Quickstart guide (plain docker compose commands)
```

---

## 5. Production URL Routing (FrankenPHP / Caddy)

Because all routes share one domain (`https://<app-name>.<region>.cloudapp.azure.com`), Caddy uses an **inverted matcher**: it matches our known React SPA paths (`@spa`) to serve static files, and routes **everything else** (Laravel RESTful API, Sanctum, GitHub OAuth, Filament `/admin`, Livewire, and all Filament assets) directly to Laravel (`php_server`).

| URL Pattern | Handled By | Purpose |
| :--- | :--- | :--- |
| `/`, `/auth`, `/quick-play`, `/categories`, `/dashboard`, `/profile`, `/play/*`, `/assets/*`, `/fallback-artifact.svg`, `/favicon.ico` | Static React SPA (`/app/public_spa`) | Player-facing React Router pages and compiled static assets. |
| Everything else (`/api/*` incl. `/api/docs`, `/sanctum/*`, `/auth/github/*`, `/admin*`, `/livewire/*`, `/vendor/*`, `/up`, etc.) | Laravel (`php_server`) | RESTful API, API docs (Swagger UI + assets), Sanctum CSRF, GitHub OAuth, Filament admin & assets, healthcheck. |