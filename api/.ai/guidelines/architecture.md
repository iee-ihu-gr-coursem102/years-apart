# Years Apart — Backend architecture rules

Source of truth: `docs/architecture/` (especially `02_backend_api_admin.md` and the ADR log).

## Layers
**Controller → Service → Repository → Model**
- **Form Requests** (`app/Http/Requests`) validate input and role constraints.
- **Controllers** (`app/Http/Controllers/Api`) are thin. They take validated input, call one Service, and return a Laravel **JsonResource** (`app/Http/Resources`) with a correct status code.
- **Services** (`app/Services`) hold business logic, rules and transactions. They never use HTTP or API Platform classes (`Request`, `Response`, `JsonResource`, `ApiPlatform\*`).
- **Repositories** (`app/Repositories`, interfaces in `app/Repositories/Contracts`, bound in a service provider) are the **only** layer that queries or persists through Eloquent.
- **DTOs** carry structured data between layers.
- **Models** represent database entities only.

## Rules
- Methods are **≤ 15 lines** (course requirement). Extract private methods or small classes.
- Never expose artifact `year`, `date_raw`, `description` or `correct_artifact_id` before the player has answered (anti-cheat).
- Never expose `password`, `remember_token`, `is_admin` or `github_id`. `is_admin` is never `$fillable`.
- JSON keys are `snake_case`. All user-facing text is English (`APP_LOCALE=en`).

## API documentation (API Platform, docs-only — ADR-18)
- API Platform only renders `/api/docs`; it never serves endpoints. **Never** add `#[ApiResource]` to Eloquent models or create API Platform resources, providers or processors.
- **Every new or changed `/api/*` route must update its documentation in the same PR:** one `final` class per feature in `app/OpenApi/Endpoints/` implementing `App\OpenApi\Contracts\DocumentsEndpoints`, registered in `AppServiceProvider::OPENAPI_ENDPOINTS`. Build it with the helpers in `App\OpenApi\Support\Spec`, following `SystemEndpoints`.
- Response schemas are **allow-lists**: list only the fields the JsonResource actually returns.
