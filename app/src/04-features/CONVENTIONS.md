# 04-features — user actions

One user action = one slice (a mutation form, a read-trigger, an imperative flow). Imports
from `05-composition` and below; consumed by `03-widgets` / `02-pages`.

**Empty for now** — auth login/logout currently live as thin calls to the `session` entity
actions directly from the page/layout. Promote to a feature slice when a flow grows its own
UI + orchestration.

## Rules

- A feature composable wraps an entity `use*Action` and exposes a clean `submit()` /
  `isPending`; it adds no extra cache logic.
- Feature state is declared **inside the composable body** (fresh per mount), not at module
  level.
- No direct HTTP — always through an entity `api` fn behind a query/action.
- Layout: `{feature}/` (optionally under a domain group) with `ui/` + `model/` + barrel.
