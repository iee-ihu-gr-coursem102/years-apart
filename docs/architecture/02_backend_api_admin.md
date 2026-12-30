# 02 — Backend RESTful API, Auth, Europeana Sync & Filament Admin

## 1. OOP & Clean Code Standards

To satisfy the course evaluation criteria (real OOP, reusable abstractions, and methods $\le 15$ lines), the Laravel backend follows a strict **Thin Controller → Service → Repository → Model** architecture (ADR-19):

* **Form Request Classes (`app/Http/Requests/`):** Handle all input validation and role constraints (e.g., rejecting `category_slug` for guest Quick Play).
* **Controllers (`app/Http/Controllers/Api/`):** Only accept validated input, delegate to a Service, and return an API Resource with standard RESTful HTTP status codes (`200`, `201`, `204`, `401`, `403`, `404`, `409`, `422`, `429`). `GameExceptionRenderer` turns the exceptions of the game services into these codes.
* **Services (`app/Services/`):**
  * `DeckBuilder` — Pure, unit-testable OOP class that builds all 10 valid same-category pairs upfront at game start (configurable `$minGap` in `config/game.php`).
  * `GameService` — Used by the game endpoints. Connects the playable categories, the deck, the Redis session and the artifacts of the current round.
  * `GameSessionService` — Manages Redis game sessions, `withLock()` concurrency guard (`Cache::lock`), answer validation, and round advancement.
  * `GameCompletionService` — Persists completed member game summaries to MySQL idempotently via `firstOrCreate(['session_uuid' => ...])`. Called by `GameSessionService` when Round 10 is answered. Guests and members who deleted their account are skipped.
  * `DashboardService` — Computes the 4 KPI cards, Last 5 Games list, and Leaderboard rankings directly from `games`.
  * `EuropeanaClient` — implements `App\Contracts\EuropeanaClientInterface`, bound in the service container so tests swap in `Tests\Fakes\FakeEuropeanaClient` (and `Http::fake()` for the client's own tests).
  * `ImageAvailabilityChecker` — Validates image URLs concurrently via `Http::pool()` with a `GET Range: bytes=0-0` fallback on `403`/`405`.
  * `EuropeanaSyncService` — Coordinates fetching, filtering, image checking, and inserting `status = 'pending'` records without touching existing rows.
* **Repositories (`app/Repositories/`):** The **only** layer that queries or persists data through Eloquent. Plain `final` classes without interfaces, one per model, each touching only its own table. Services are tested with the real repositories against the `years_apart_testing` database.
* **DTOs:** Carry structured data between Controllers, Services and Repositories instead of loose arrays.
* **Layer rules:** Services never use HTTP or API Platform classes (`Request`, `JsonResource`, `ApiPlatform\*`). Eloquent models are never annotated with `#[ApiResource]`. Models only represent database entities.
* **API Resources (`app/Http/Resources/`):** Laravel `JsonResource` classes (not an API Platform concept). They control exact JSON payloads—ensuring artifact `year`, `material`, `description`, and attribution are **never** leaked before the player submits an answer.
* **Code Style & Testing:** Enforced in CI via **Laravel Pint** (`vendor/bin/pint --test`) and **Pest** (`vendor/bin/pest`) running against real MySQL 9.7 and Redis 8 service containers.

---

## 2. Authentication & User Management

### 2.1 Login Methods & No Email Infrastructure
* Supported login methods: **Email + Password**, or **GitHub OAuth**. No Google OAuth and no SMTP/email server or password-reset emails.
* Login sessions are stored in MySQL (`SESSION_DRIVER=database`) so restarting or stopping the Azure VM does not log users out.
* Authenticated local users can change their password inside `/profile`.

### 2.2 Laravel Sanctum SPA Cookie Auth
* Uses **Laravel Sanctum stateful session cookies** (`HttpOnly`, `Secure`, `SameSite=Lax`).
* `SANCTUM_STATEFUL_DOMAINS` includes `localhost:5173` for local dev with the Vite proxy.
* React calls `GET /sanctum/csrf-cookie` before auth mutations and sends `Accept: application/json` on every API request.
* The `ForceJsonResponse` middleware sets this header for every `/api/*` request, so all errors are JSON for any client. Only the API documentation (`/api/docs`) is excluded.
* Calls `session()->regenerate()` after login and invalidates the session on logout.
* Named rate limiters protect `login`, `register`, and `POST /api/games`. Password change and account deletion share a limit of 5 requests per minute per user.

### 2.3 GitHub OAuth (Laravel Socialite — Production Only)
* **Single OAuth App (Azure Prod Only):** One GitHub OAuth App registered with callback `https://<azure-dns-name>/auth/github/callback`. Client ID, Secret, and explicit `GITHUB_REDIRECT_URI` live only in the Azure server's `.env`.
* **Local Development:** Uses email + password only (`.env.example` leaves GitHub keys empty). Tests mock OAuth with `Socialite::fake('github')`.
* **Routes (Web middleware, full-page browser redirect):**
  * `GET /auth/github/redirect` — Redirects browser to GitHub requesting `user:email` scope.
  * `GET /auth/github/callback` — Uses the verified primary email from GitHub.
* **Safe Account Linking:** If the verified GitHub email matches an existing local account, attach `github_id` **and set `password = null`** so a pre-registered unverified local password cannot be used to hijack the account. In the same transaction, delete the account's rows in `sessions` and replace its `remember_token`, so anyone already signed in is signed out. Never link an account that has a different `github_id`. Call `session()->regenerate()` after `Auth::login($user)`.
* **Errors:** Failures redirect to `/auth?error=<code>`: `github_unavailable` (no credentials, e.g. locally), `github_cancelled`, `github_email_unverified`, `github_account_conflict`, `github_failed`.
* **Passwordless Profile Handling:** `GET /api/me` returns `has_password: boolean` so React hides the "Change Password" form for GitHub-only accounts.

---

## 3. RESTful API Endpoints

### Auth & Profile
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/sanctum/csrf-cookie` | Public | Issues CSRF cookie for SPA requests. |
| `POST` | `/api/register` | Guest | Creates user (`nickname`, `email`, `password`) and starts session (`201`). |
| `POST` | `/api/login` | Guest | Authenticates user via email + password (`200`). |
| `POST` | `/api/logout` | Member | Invalidates session cookie (`204`). |
| `GET` | `/api/me` | Member | Returns user profile (`id`, `nickname`, `email`, `has_password`). |
| `PATCH` | `/api/profile/nickname` | Member | Updates player's display nickname. |
| `PATCH` | `/api/profile/password` | Member | Changes password (requires `current_password`; rejected if `has_password === false`). |
| `DELETE` | `/api/profile` | Member | Permanently deletes user account (requires current password for local users; confirmation modal for GitHub-only users). |

### Gameplay (10 Rounds, Same-Category Pairs, Anti-Cheat)
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/categories` | Public | Lists every category with $\ge 20$ approved artifacts (`slug`, `name`, `description`, `icon`, `approved_artifacts_count`). The first entry is All Categories (`slug`: `all`), whose count is the total of the others. The list is empty if no category is playable. |
| `POST` | `/api/games` | Guest or Member | Builds the full 10-pair deck via `DeckBuilder`, stores session in Redis, returns `session_token` (UUID) + Round 1 pair (without years). Members send the `category_slug` of one playable category (`422` for any other), or play with all the playable categories by sending `all`, `null` or no `category_slug`. Guests must not send a category (`422`): they always play with all the playable categories. `409` if the artifacts cannot fill 10 rounds. Limit: 20 new games per minute, per account or per IP address for guests. |
| `GET` | `/api/games/{token}` | Session Owner | Returns full state snapshot (`round`, `score`, current pair, `answered`, and reveal data if answered) so browser refresh resumes cleanly. Verifies `user_id === auth()->id()` for member games. |
| `POST` | `/api/games/{token}/answer` | Session Owner | Wrapped in `Cache::lock`. Validates `artifact_id` is in the current pair. Idempotent: if already answered, returns `last_result`. Reveals **both** artifacts (`year`, `material`, `description`, `data_provider`, `rights_url`, `source_url`), `correct_artifact_id`, and next pair's image URLs for prefetching. |
| `POST` | `/api/games/{token}/next` | Session Owner | Valid only when `answered = true` and the game is not completed. Advances to the next round. The game is completed by the **answer** of Round 10, not by this endpoint. |

### Dashboard & Leaderboard
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/dashboard` | Member | Returns `stats` (`total_games`, `total_points`, `accuracy`, `rank`: `null` if 0 games), `recent_games` (last 5) and `leaderboard` (top 10: `total_points DESC, accuracy DESC, total_games DESC, user_id ASC`). `rank` is the position among all players, so it can be lower than the top 10. |

---

## 4. Europeana Data Sync Strategy

Gameplay **never** calls Europeana live. All artifacts are imported manually and reviewed before entering the active game pool.

1. **Single-Request Rich Search:**
   `EuropeanaClient` queries `GET https://api.europeana.eu/record/v2/search.json` with `wskey={EUROPEANA_API_KEY}`, `query={keyword}`, `qf=TYPE:IMAGE`, `media=true`, `reusability=open`, `profile=rich`, `cursor=*`, `rows={1..100}`.
2. **Language & Date Parsing:**
   Prefers `dcTitleLangAware` and `dcDescriptionLangAware` (`en` → `en` → fallback) and stores originals in `title_original` / `description_original` plus raw date in `date_raw`. Discards wide/ambiguous ranges and year `0`. Commit 2–3 real Europeana JSON fixtures in `api/tests/Fixtures/` to unit-test BCE/CE parsing.
3. **Concurrent Image Validation:**
   `ImageAvailabilityChecker` runs parallel HTTP `HEAD` requests via `Http::pool()` (3–5s timeout, following redirects). If a museum server returns `403` or `405` to `HEAD`, falls back to `GET` with `Range: bytes=0-0`.
4. **Review Gate (`status = 'pending'`):**
   New records are inserted with `status = 'pending'`. Existing `europeana_id` rows (including `rejected` ones) are **never** overwritten or re-imported.
5. **Dual Trigger:**
   Both the Filament Import modal (1–100 items per click, default 15, synchronous) and `php artisan europeana:sync` invoke `EuropeanaSyncService`.

---

## 5. Hidden Developer Admin Panel (Filament v5)

* **Location:** Installed inside the Laravel `api` container at `/admin`.
* **Visibility & Security:** Zero links exist in React. Protected server-side by `users.is_admin === true` via `canAccessPanel()`, with `is_admin` kept strictly out of `$fillable`. First admin is created via Artisan command/seeder.
* **Resources:**
  1. `UserResource`: Search, view, edit (`nickname`, `email`, `is_admin`), and delete users.
  2. `ArtifactResource`: Image thumbnails, formatted year (`π.Χ.`/`μ.Χ.`), editable `year` and English title/description, `status` (`pending` / `approved` / `rejected`) filter and bulk actions, plus the **"Import from Europeana"** header action.
  3. `CategoryResource`: CRUD for categories with counts of approved artifacts.

---

## 6. API Documentation (`/api/docs`, API Platform — ADR-18)

* **What:** Interactive Swagger UI at `/api/docs` plus the OpenAPI 3.2 specification (`/api/docs.jsonopenapi`), generated by **API Platform for Laravel 5.0** (`config/api-platform.php`: title "Years Apart API", snake_case, no API Platform resources, no `/mcp` endpoint).
* **Docs-only:** API Platform never serves an endpoint. Our Laravel routes and controllers answer every request. `App\OpenApi\YearsApartOpenApiFactory` decorates API Platform's `OpenApiFactoryInterface` and asks each registered documentation class to add its paths, schemas and tags.
* **Adding docs in a feature story:**
  1. Create one `final` class per feature in `app/OpenApi/Endpoints/` (e.g. `GameEndpoints`) implementing `App\OpenApi\Contracts\DocumentsEndpoints`, using the helpers in `App\OpenApi\Support\Spec`. Follow `SystemEndpoints`.
  2. Register it in `AppServiceProvider::OPENAPI_ENDPOINTS`.
  3. **Same PR rule:** every new or changed `/api/*` route updates its docs class in the same pull request.
* **Security:** Schemas are allow-lists matching the JsonResource output. They never contain `password`, `remember_token`, `is_admin`, `github_id`, or unanswered-round fields (`year`, `date_raw`, `description`, `correct_artifact_id`). `/admin` is never documented. Authenticated operations reference the `sanctumSession` cookie security scheme.
* **Assets:** Swagger UI files are published to `api/public/vendor/api-platform/` by the composer `post-autoload-dump` script (git-ignored). Locally, open the docs at http://localhost:8000/api/docs.

