# Years Apart

> **Status: Work in Progress (WIP)**  
> This repository is currently in active development. The structure below reflects the planned project layout; setup instructions, source code, and documentation are being added incrementally.

## About the Project

**Years Apart** is an interactive cultural heritage web game developed for the *Software Engineering for Web Applications* course (MSc in Web Intelligence, International Hellenic University).

Players are presented with two cultural heritage artifacts sourced from **Europeana** and must guess which one was created earlier. After each choice, the game reveals the historical dates, materials, and a short description of both artifacts. Guests can jump straight into a 10-round Quick Play session, while registered members can choose specific categories, track their progress on a personal dashboard, and compete on the leaderboard.

### Planned Tech Stack
* **Frontend:** React + Tailwind CSS (Vite)
* **Backend & Admin:** Laravel (PHP 8.4), Sanctum, Socialite (GitHub OAuth), Filament v5
* **Database & Cache:** MySQL 8.4, Redis 7
* **Runtime & Deployment:** FrankenPHP (Caddy), Docker Compose, GitHub Actions, Azure VM

---

## Planned Project Structure

```text
years-apart/
├── .github/
│   └── workflows/
│       ├── ci.yml                       # Pint + Pest on every pull request
│       └── deploy.yml                   # Test -> build image -> push to GHCR -> deploy to Azure VM
├── api/                                 # Laravel backend (application code only)
│   ├── Dockerfile                       # Multi-stage: base, dev, prod (includes React build)
│   ├── app/
│   │   ├── Console/Commands/            # EuropeanaSyncCommand, DevSeedCommand
│   │   ├── Contracts/                   # EuropeanaClientInterface
│   │   ├── Enums/                       # ArtifactStatus (pending / approved / rejected)
│   │   ├── Filament/Resources/          # UserResource, ArtifactResource, CategoryResource (/admin)
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Api/                 # Thin JSON API controllers
│   │   │   │   └── Auth/                # GitHubAuthController (web routes)
│   │   │   ├── Requests/                # Form Request validation
│   │   │   └── Resources/               # JSON API Resources
│   │   ├── Models/
│   │   └── Services/                    # Game engine, leaderboard & Europeana sync services
│   ├── config/
│   │   └── game.php                     # Rounds, min year gap, category minimums
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   │       └── data/                    # Sample JSON datasets for local seeding
│   ├── routes/                          # api.php, web.php
│   ├── phpunit.xml                      # Test environment configuration
│   └── tests/
│       ├── Feature/
│       ├── Unit/
│       └── Fixtures/europeana/          # Sample Europeana JSON responses for tests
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
│   │   ├── Caddyfile.dev                # Local web server config
│   │   ├── Caddyfile.prod               # Production SPA + Laravel routing
│   │   └── php.ini                      # Production PHP + OPcache settings
│   └── mysql/
│       └── init.sql                     # Initializes the local test database
├── data/                                # Local MySQL data directory (git-ignored)
│   └── .gitkeep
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