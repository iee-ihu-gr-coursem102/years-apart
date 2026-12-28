## Description

This story implements the authenticated Member Dashboard and Global Leaderboard REST API endpoint (`GET /api/dashboard`) for *Years Apart*.

After completing 10-round games, registered members visit the Dashboard to review their long-term performance and see how they stack up against other players. To keep the frontend simple and avoid multiple round-trip requests on page load, a single endpoint returns everything the Dashboard screen needs in one cohesive JSON payload: the member's 4 personal KPIs (total games, total points, global accuracy percentage, and leaderboard rank), their 5 most recent completed games (powering the pure-Tailwind score bar list), and the global leaderboard table.

By design, *Years Apart* intentionally avoids a separate denormalized `user_stats` table so there is zero risk of stats drifting out of sync with actual game history. Instead, all KPIs, recent games, and leaderboard rankings are computed directly from the indexed games table in MySQL. Accuracy must be calculated as a true global ratio (`SUM(correct_answers) / SUM(total_rounds) * 100`) rather than averaging individual game percentages, and leaderboard ties must follow a strict, deterministic ordering so rankings remain consistent and fair across requests.

## Tech Stack & Versions

- **Framework:** Laravel 13 *(latest stable: 13.x; no formal LTS — author's discretion)*
- **Language:** PHP 8.4 *(latest stable: 8.6; no formal LTS — author's discretion)*
- **Database:** MySQL 8.4 LTS *(latest LTS: 9.7 LTS — author's discretion)*
- **Testing:** Pest *(latest stable compatible with Laravel 13 — author's discretion)*
- **Locale:** Strictly English (APP_LOCALE=en)

## Requirements & Contracts

### 1. REST API Endpoint

| Method | Endpoint | Access | Behavior |
| --- | --- | --- | --- |
| GET | /api/dashboard | Member (auth:sanctum) | Returns the authenticated member's 4 KPIs, their last 5 completed games, and the global leaderboard (200 OK). Unauthenticated requests return 401 Unauthorized JSON. |

### 2. KPI Calculation Contract

Compute all personal KPIs directly from the authenticated user's rows in games:

- `total_games` (integer): Total count of completed games (0 for a brand-new member).
- `total_points` (integer): Cumulative SUM(score) across all completed games (0 if no games played).
- `accuracy` (number, 0 to 100): Global accuracy percentage calculated strictly as `(SUM(correct_answers) / SUM(total_rounds)) * 100`, rounded cleanly (e.g., to 1 decimal place). Return 0 when total_rounds is 0 (never divide by zero or return NaN). Do **not** average per-game accuracy percentages.
- `rank` (nullable integer): The member's 1-based position in the global leaderboard ranking. Return null when the member has 0 completed games (unranked).

### 3. Recent Games Contract (Last 5 Games)

- Return up to the **5 most recently completed games** for the authenticated user, ordered by `completed_at DESC` (with `id DESC` as tie-breaker).
- Each entry includes:
  - `id` (integer)
  - `score` (integer)
  - `correct_answers` (integer)
  - `total_rounds` (integer)
  - `category` (nullable object with slug and English name, or null when `category_id` is null for "All Categories" games)
  - `completed_at` (ISO-8601 timestamp)
- Return an empty array `[]` when the user has not completed any games yet.

### 4. Global Leaderboard Contract

- Include only registered users who have completed **at least 1 game** (users with 0 games do not appear on the leaderboard).
- Rank players deterministically using the following tie-break order:
  1. `total_points DESC`
  2. `accuracy DESC` (`SUM(correct_answers) / SUM(total_rounds)`)
  3. `total_games DESC`
  4. Stable tie-breaker (e.g., `user_id ASC`) so equal players never flicker in order.
- Return the top entries (e.g., top 10 or top 20, configurable) where each row contains:
  - `rank` (1-based integer)
  - `user_id` (integer)
  - `nickname` (string)
  - `total_points` (integer)
  - `total_games` (integer)
  - `accuracy` (number, 0 to 100)
  - `is_current_user` (boolean, true only for the authenticated member's row so the frontend can highlight it)
- **Privacy Guard:** Never expose email, password, github_id, or is_admin in leaderboard entries.
- **Query Efficiency:** Leverage SQL aggregations (`GROUP BY`, `SUM`, `COUNT`) and the existing `(user_id, completed_at)` index rather than loading all games rows into PHP memory or triggering N+1 category/user queries.

## Boundaries (Out of Scope)

- Do **not** create a `user_stats` table or trigger-based denormalization—all metrics must query games directly.
- Do **not** expose a public/unauthenticated leaderboard endpoint in this story.
- Do **not** build the React frontend `/dashboard` page or bar charts in this story (handled in WP6).
- Follow the repository's coding standards and architectural conventions (CLAUDE.md) for thin controllers, dedicated query/dashboard services, API Resources, strict typing, and method length limits.

## Acceptance Criteria & Verification

- [ ] Unauthenticated requests to `GET /api/dashboard` return 401 Unauthorized JSON.
- [ ] A newly registered member with 0 completed games receives 200 OK with `total_games: 0`, `total_points: 0`, `accuracy: 0`, `rank: null`, `recent_games: []`, and the current global leaderboard (without division-by-zero errors).
- [ ] A member with multiple completed games receives accurate `total_games`, `total_points`, global accuracy (`SUM(correct_answers) / SUM(total_rounds) * 100`), and exact rank matching the global ordering.
- [ ] `recent_games` returns at most 5 games ordered newest-first (`completed_at DESC`), properly representing both specific categories and "All Categories" (`category_id = null`) games.
- [ ] `leaderboard` excludes users with 0 games, sorts accurately by `total_points DESC`, then `accuracy DESC`, then `total_games DESC`, flags `is_current_user: true` solely on the authenticated user's row, and omits email and sensitive user attributes.
- [ ] Automated Pest feature tests verify guest rejection, zero-game empty state, global accuracy math (distinct from per-game average), Last 5 Games ordering and limit, leaderboard ranking and tie-breaking, and absence of sensitive fields.
- [ ] Code formatting passes Laravel Pint (`pint --test`) with zero violations and all Pest tests pass.