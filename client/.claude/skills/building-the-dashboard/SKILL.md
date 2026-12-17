---
name: building-the-dashboard
description: Use when a Years Apart learner builds DashboardPage, KpiCard, ScoreBarChart, LeaderboardTable, the accuracy bar chart, the last 5 games, or shows the "-" rank for a player with no games.
---

# Building the dashboard

One `GET /api/dashboard`, three presentational components, **zero chart libraries**. Good milestone for practising
derived values, lists and tables.

## Pieces

| Component | Props | Notes |
|---|---|---|
| `DashboardPage` | — | Fetches once, owns loading / error / empty states |
| `KpiCard` | `label`, `value`, `icon` | 4 of them: total games, total points, accuracy, rank |
| `ScoreBarChart` | `items: [{ label, value, max }]` | Used twice: last 5 games' scores, accuracy % |
| `LeaderboardTable` | `rows`, `currentUserId` | Real `<table>`; highlight the player's own row |

## Pure-Tailwind bars

```jsx
export function ScoreBarChart({ title, items }) {
  return (
    <figure>
      <figcaption className="font-heading text-ink">{title}</figcaption>
      <ul className="mt-2 space-y-2">
        {items.map(item => {
          const pct = item.max > 0 ? Math.round((item.value / item.max) * 100) : 0
          return (
            <li key={item.key}>
              <div className="flex justify-between text-sm"><span>{item.label}</span><span>{item.value}</span></div>
              <div className="h-3 rounded-full bg-ink/10">
                <div className="h-3 rounded-full bg-aegean" style={{ width: `${pct}%` }} />
              </div>
            </li>
          )
        })}
      </ul>
    </figure>
  )
}
```

Why inline `style` for the width: Tailwind only generates classes it can **see** in the source; `w-[${pct}%]`
built at runtime doesn't exist. Show this standalone; the learner adapts it.

The **numbers are text** next to the bar, so the chart works without seeing the colours (and for screen readers).

## Derived, not stored

- `pct` is computed from `value` and `max` during render
- Score `max` per game: 10 rounds × points per round (ask the backend; the docs say a game scores 0–1000)
- Accuracy is already a number from the API — format it (`72%`), don't recompute it from other fields
- `rank` can be the string `"-"` (no games yet): render it as is, don't do maths on it

## Empty and new-player states

A member with 0 games: KPIs show `0` / `-`, the charts show "Play your first game" with a link to `/categories`
instead of empty bars. Loading: skeleton cards and rows with the same sizes as the real ones
(`showing-loading-and-errors`).

## Leaderboard table

- `<table>` with `<caption>`, `<thead>`, `<th scope="col">` — not divs (`building-accessible-ui`)
- `key` = user id, not the index
- Ordering comes from the server (`total_points DESC, accuracy DESC, completed_games DESC`). **Don't re-sort** in the
  client; if you must, copy first: `[...rows].sort(...)`
- Long nicknames: `truncate` + `title` attribute; on phones, let the table scroll horizontally in a wrapper

## Common mistakes

| Mistake | Fix |
|---|---|
| Installing Chart.js/Recharts | Not allowed by the spec (ADR-11); Tailwind divs |
| `className={`w-[${pct}%]`}` | Inline `style={{ width }}` |
| Division by zero → `NaN%` | Guard `max > 0` |
| `rows.sort()` in render | Mutates props; server order already correct |
| `"-" + 1` style bugs | Treat `rank` as display text |
| Bars without numbers | Always show the value as text |

## Quiz ideas

- "Why can't you write `w-[${pct}%]` in Tailwind?"
- "Why don't we store accuracy in a `user_stats` table, and what does that mean for the frontend?"
- "A new member opens the dashboard. What do they see, and why not empty bars?"
