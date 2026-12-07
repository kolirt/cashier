# 02-pages — routing, pages, layouts, middlewares

Route-level assembly. Imports from `03-widgets` and below; consumed only by `01-app`.

## Structure

- `types.ts` — `Route` and `Middleware` types (the single home for both).
- `config/` — `Layouts` enum, `GlobalMiddlewares` ordered array, `fallbackRoute`.
- `utils/` — route builders `page()`, `group()`, `redirect()`, and `getDefaultMeta()`.
  One per file + a barrel.
- `routes/` — one file per domain (`auth.ts`, `dashboard.ts`), composed in `routes/index.ts`.
- `layouts/` — `<Name>Layout.vue`; the file stem equals its `Layouts` enum value.
- `global-middlewares/` — run on every navigation (`handle404`, `layout`, `closeModals`).
- `middlewares/` — per-route guards (`auth`, `guest`), attached via `meta.middleware`.
- `ui/` — page components `<Name>Page.vue`, lazily imported by routes.

## Rules

- Route records are **never hand-written** — always `page()` / `group()` / `redirect()`.
- Page components are **always lazy**: `() => import('@/02-pages/ui/...Page.vue')`.
- Route names come from the `RouteNames` enum (`07-shared/config`), never inline strings.
- Layout is an **enum value** (`Layouts.X`), resolved to a component at runtime by the global
  `layout` middleware (`import.meta.glob('../layouts/*.vue')`).
- A middleware is `(to, from) => false | void | object`: return an object → redirect (by
  name); return `false` → bounce to `fallbackRoute`; return nothing → continue.
- Middleware wiring is one ordered `beforeEach` chain in `01-app/plugins/router.ts`:
  `[...GlobalMiddlewares, ...(to.meta.middleware ?? [])]`. Global order:
  `handle404 → layout → closeModals`.
- **404 is implicit** — no catch-all route, no `NotFoundPage`. `handle404` assigns error meta
  to an unmatched route and `ErrorLayout` self-renders the 404.
- Private pages are `noindex` (global meta in `index.html`); this admin ships no public pages,
  so no per-page SEO/JSON-LD is required.
