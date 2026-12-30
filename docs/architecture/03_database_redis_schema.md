# 03 — Database (MySQL) & Game Session Store (Redis)

## 1. MySQL 9.7 LTS Relational Schema

MySQL stores all persistent entities: users, Laravel login sessions (`sessions`), categories, curated Europeana artifacts, and completed game summaries. Database collation is `utf8mb4` with `utf8mb4_0900_ai_ci` for proper English sorting and character support.

### Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ GAMES : plays
    CATEGORIES ||--o{ ARTIFACTS : contains
    CATEGORIES ||--o{ GAMES : scopes

    USERS {
        bigint id PK
        varchar nickname
        varchar email UK
        varchar password "Nullable (GitHub OAuth)"
        varchar github_id UK "Nullable"
        boolean is_admin "Default false (not fillable)"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        varchar slug UK
        varchar name_el
        text description_el
        varchar icon "Emoji or icon key"
        timestamp created_at
        timestamp updated_at
    }

    ARTIFACTS {
        bigint id PK
        varchar europeana_id UK
        bigint category_id FK "ON DELETE RESTRICT"
        varchar title
        varchar title_original "Nullable"
        int year "Signed, CHECK (year <> 0)"
        varchar date_raw "Nullable (original Europeana date)"
        varchar material "Nullable"
        text description
        text description_original "Nullable"
        varchar image_url
        varchar source_url "Nullable (Europeana record)"
        varchar rights_url "Nullable"
        varchar data_provider "Nullable"
        enum status "pending | approved | rejected (default pending)"
        timestamp created_at
        timestamp updated_at
    }

    GAMES {
        bigint id PK
        char session_uuid UK "CHAR(36) for idempotent save"
        bigint user_id FK "ON DELETE CASCADE"
        bigint category_id FK "Null for All Categories games, or if the category is deleted later (ON DELETE SET NULL)"
        int score "0 to 1000"
        tinyint correct_answers "0 to 10"
        tinyint total_rounds "Default 10"
        timestamp completed_at
        timestamp created_at
        timestamp updated_at
    }
```

### Key Schema Design Decisions

* **`status` Enum Replaces `is_active`:** `ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'`. Rejecting an artifact keeps its `europeana_id` in MySQL so future Europeana syncs never re-import it. Gameplay strictly filters `WHERE status = 'approved'`.
* **Signed Integer Years (`artifacts.year`):** Negative integers for BCE (`-478` = `478 π.Χ.`), positive for CE (`1504` = `1504 μ.Χ.`), with `CHECK (year <> 0)` since there is no year 0.
* **Idempotent Game Persistence (`games.session_uuid`):** `CHAR(36) UNIQUE` paired with `Game::firstOrCreate(['session_uuid' => $token], ...)` guarantees a double-click on Round 10 can never save duplicate games.
* **Direct Dashboard & Leaderboard Queries (No `user_stats` Table):** KPIs and rankings are queried directly from `games` inside `DashboardService` (using composite index `(user_id, completed_at)`):
  * Accuracy: `SUM(correct_answers) / SUM(total_rounds) * 100`
  * Tie-breaker: `total_points DESC, accuracy DESC, total_games DESC, user_id ASC`
  * The rank is never saved. MySQL calculates it with `ROW_NUMBER()` on every request. It is `null` for users with 0 games.
* **Indexes:**
  * `artifacts`: composite index `(status, category_id, year)`
  * `games`: composite index `(user_id, completed_at)`

---

## 2. Game Engine (`DeckBuilder`) & Redis 8 Sessions

### 2.1 Upfront Deck Generation (`DeckBuilder`)
Instead of running `ORDER BY RAND()` on every round, `DeckBuilder` builds all 10 valid pairs **once** when `POST /api/games` is called:

1. Load `(id, category_id, year)` for all `status = 'approved'` artifacts in the requested scope (one category, or all playable categories for All Categories and guest games).
2. Group rows by `category_id` and shuffle each group.
3. Loop 10 times: pick a random category, then two random unused items of it where `abs($a->year - $b->year) >= config('game.min_year_gap')`. Accept them only if the items left can still fill the remaining rounds; otherwise try another pair. This way a deck is never refused when 10 valid pairs exist.
4. If 10 valid pairs cannot be formed, throw `InsufficientArtifactsException` (`409`).
5. Store the immutable 10-pair `deck` in Redis. Uniqueness and the same-category rule are guaranteed by construction—no `seen_artifact_ids` list or cross-category fallback is needed.

### 2.2 Redis Session Structure
Redis is used strictly for ephemeral game sessions and concurrency locks (login sessions live in MySQL).

* **Key:** `game:session:{uuid}` (Redis hash; the UUID is the public `session_token`)
* **TTL:** `3600` seconds (1 hour), refreshed on each interaction. The answer of Round 10 sets `status = completed` and keeps the game for 5 minutes for safe network retries. Reading a completed game does not extend this. The values and the TTL are written in one transaction.
* **Concurrency Guard:** `POST /answer` and `POST /next` run inside `Cache::store('redis')->lock("game:lock:{uuid}", 5)->block(3, fn)` via `GameSessionService::withLock()`.
* **Anti-cheat:** the deck never leaves the server. `GameSessionService` returns the current pair and, after the answer, the next pair. The API uses the next pair only for `next_image_urls`.

| Field | Example | Notes |
| :--- | :--- | :--- |
| `mode` | `member` | `quick` (guest) or `member` |
| `user_id` | `42` | Empty for guests |
| `category_id` | `2` | Empty for All Categories games and for guests, who always play with all the categories |
| `round` | `3` | 1 to 10 |
| `score` | `200` | +100 per correct answer |
| `correct` | `2` | Number of correct answers |
| `status` | `active` | `active` or `completed` |
| `deck` | `[[14,87],[3,41],…]` | JSON, 10 pairs of artifact IDs. Never changes |
| `answered` | `1` | `1` if the current round is answered, otherwise `0` |
| `last_result` | `{"is_correct":true,"correct_artifact_id":19,"chosen_artifact_id":19,"score":200,"correct":2,"game_completed":false}` | JSON result of the current round. Empty until it is answered |
