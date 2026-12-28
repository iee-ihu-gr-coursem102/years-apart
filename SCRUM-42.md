## Description

This story implements the authenticated Member Profile REST API for *Years Apart*, enabling logged-in players to fetch their current account state, update their display nickname, change their local password, or permanently delete their account and game history.

Because *Years Apart* supports two distinct account types—local email/password accounts and passwordless GitHub OAuth accounts—the profile endpoints must clearly expose whether the authenticated user has a local password (has_password). The frontend relies on this flag to conditionally render or hide password-related forms, and the backend must enforce the same rules strictly on the server so passwordless GitHub accounts cannot set or modify a local password through the password-change endpoint.

Account deletion is permanent and destructive: it must remove the user's database record (cascading cleanly to delete all of their saved games rows), invalidate their active web session so the cookie cannot be reused, and require current_password verification for accounts that have a local password. For passwordless GitHub-only accounts, account deletion is permitted directly from the authenticated session without requiring a fresh OAuth round-trip.

## Tech Stack & Versions

- **Framework:** Laravel 13 *(latest stable: 13.x; no formal LTS — author's discretion)*
- **Auth Package:** Laravel Sanctum *(latest stable compatible with Laravel 13 — author's discretion)*
- **Language:** PHP 8.4 *(latest stable: 8.6; no formal LTS — author's discretion)*
- **Database:** MySQL 8.4 LTS *(latest LTS: 9.7 LTS — author's discretion)*
- **Session Driver:** SESSION_DRIVER=database (backed by MySQL sessions table)
- **Locale:** Strictly English (APP_LOCALE=en)

## Requirements & Contracts

### 1. REST API Endpoints

All endpoints require an authenticated Sanctum session (auth:sanctum) and return JSON (401 Unauthorized for unauthenticated requests with Accept: application/json).

| Method | Endpoint | Access | Behavior |
| --- | --- | --- | --- |
| GET | /api/me | Member (auth:sanctum) | Returns the currently authenticated user's profile payload (200 OK). |
| PATCH | /api/profile/nickname | Member (auth:sanctum) | Validates and updates the authenticated user's nickname, returning the updated user payload (200 OK). |
| PATCH | /api/profile/password | Member (auth:sanctum) | Changes the password for local-password accounts only; returns 204 No Content (or 200 OK with confirmation message). Blocked for passwordless GitHub-only accounts. |
| DELETE | /api/profile | Member (auth:sanctum) | Permanently deletes the authenticated user (cascading to games), logs them out, invalidates the session, and returns 204 No Content. |

### 2. Endpoint Validation & Security Contracts

- **Current User (**&#x47;ET /api/me):
  - Return a consistent user JSON resource containing id, nickname, email, and has_password (boolean, derived from password !== null).
  - Never expose password, remember_token, or internal admin/OAuth fields.
- **Update Nickname (**&#x50;ATCH /api/profile/nickname):
  - nickname: required, string, trimmed, valid length bounds matching registration rules (e.g., 2–100 characters).
  - Must only update nickname—ignore or reject attempts to alter email, is_admin, password, or github_id.
- **Change Password (**&#x50;ATCH /api/profile/password):
  - **GitHub-Only Guard:** If has_password === false (password === null), reject the request immediately with HTTP 403 Forbidden (with a clear English message indicating password management is unavailable for GitHub-only accounts).
  - **Local Account Validation:**
    - current_password: required, must match the authenticated user's stored password hash (current_password validation rule).
    - password: required, confirmed (password_confirmation), enforcing the same secure minimum password rules as registration, and stored hashed.
- **Delete Account (**&#x44;ELETE /api/profile):
  - **Local Accounts (**&#x68;as_password === true): Require current_password and verify it against the user's stored password hash before deleting; reject with 422 Unprocessable Entity if missing or incorrect.
  - **GitHub-Only Accounts (**&#x68;as_password === false): Allow deletion directly from the authenticated session without requiring a password or fresh GitHub OAuth re-authentication.
  - **Session & Data Cleanup:**
    - Delete the users row inside a safe flow so MySQL's ON DELETE CASCADE removes all associated games records.
    - Log the user out of the web guard, invalidate the session, and regenerate the CSRF token so the former session cookie is immediately unusable.

## Boundaries (Out of Scope)

- Do **not** implement email address changes, avatar uploads, or password-reset email flows.
- Do **not** build the React frontend /profile page or delete confirmation modal in this story (handled in the Frontend Profile story).
- Do **not** implement Redis game session cleanup logic yet if the Redis game engine (WP4) does not exist yet—keep the deletion service clean and extensible for WP4 if needed.
- Follow the repository's coding standards and architectural conventions (CLAUDE.md) for request validation, thin controllers, services, and API resources.

## Acceptance Criteria & Verification

- [ ] GET /api/me returns 401 Unauthorized JSON for guests and 200 OK with id, nickname, email, and accurate has_password (true for local users, false for GitHub-only users) for authenticated members.
- [ ] PATCH /api/profile/nickname updates the user's nickname in MySQL, rejects empty/too-short/too-long nicknames with 422, and ignores any submitted is_admin or email fields.
- [ ] PATCH /api/profile/password updates the hashed password for a local user when the valid current_password and confirmed new password are provided, allowing subsequent login with the new password and rejecting the old one.
- [ ] PATCH /api/profile/password rejects an incorrect current_password with 422 and rejects passwordless GitHub-only accounts (has_password === false) with 403 Forbidden.
- [ ] DELETE /api/profile requires a valid current_password for local accounts (rejecting wrong/missing passwords with 422), deletes the user and cascades to delete all of their games records, invalidates the session, and returns 204 No Content.
- [ ] DELETE /api/profile allows a passwordless GitHub-only user to delete their account without supplying a password, cascades to their games records, invalidates the session, and returns 204 No Content.
- [ ] Automated Pest feature tests cover all four endpoints, including guest rejection, nickname validation, password change success/failure, GitHub-only password block, and account deletion cascade + session invalidation.
- [ ] Code formatting passes Laravel Pint (pint --test) with zero violations and all Pest tests pass.