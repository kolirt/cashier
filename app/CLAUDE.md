# @cashier/app — frontend admin

Vue 3 + Vite + TypeScript SPA for the Cashier admin console. Closed panel: **no SSR,
`noindex`, robots-disallowed**. This file is the instruction hub — read the per-layer
`CONVENTIONS.md` before touching a layer.

## Commands

```bash
yarn dev          # Vite dev server (host 0.0.0.0, port 5180)
yarn type-check   # vue-tsc --build (project references)
yarn lint         # eslint . --fix --cache
yarn build:dev    # type-check → lint → vite build --mode development
yarn build:prod   # type-check → lint → vite build --mode production
yarn preview      # preview the production build
```

`build:dev` / `build:prod` are the only build entry points — a bare `vite build` is never
used, because `vite-plugin-robots` needs an explicit `--mode` to pick the right
`.robots.<mode>.txt`.

## Architecture — Feature-Sliced (numbered layers)

`src/` uses numbered-prefix FSD layers. Import **DOWN only** (a layer imports only from
higher-numbered layers):

- `01-app/` — composition root: `entryClient.ts`, `initial-plugins/` (`createApp`,
  `initHttpRequest`), plugin factories, `App.vue`, `types/env.d.ts`.
- `02-pages/` — routing: route builders, page components (thin frames), layouts, middlewares.
- `03-widgets/` — stateful composites reused on 2+ pages (empty for now).
- `04-features/` — one user action = one slice (empty for now).
- `05-composition/` — stateless entity-UI composites (empty for now).
- `06-entities/` — business entities: full slice `api/` + `model/` + `ui/` (`session`).
- `07-shared/` — domain-neutral primitives: `assets/`, `config/`, `lib/`, `ui/`, `utils/`.

Dependency direction: `01-app → 02-pages → 03-widgets → 04-features → 05-composition →
06-entities → 07-shared`. Each slice/segment exposes a barrel `index.ts` as its public API;
consumers import the barrel, never deep file paths. Same-layer slices never import each other.

## Key patterns (defer to the layer `CONVENTIONS.md` for detail)

- **HTTP** — every request goes through `07-shared/lib/http-request` (`useHttpRequest()`).
  Raw `fetch`/`axios` at a call site is forbidden. HTTP calls live **only** in
  `06-entities/*/api/`. CSRF is merged inside http-request (no separate module).
- **Data** — TanStack Query. Queries (`use*Query`, `06-entities/*/model/query/`) import
  `useQuery` from `07-shared/lib/query` (SSR-safe wrapper). Mutations (`use*Action`,
  `model/action/`) import `useMutation` directly. Keys via `@lukemorales/query-key-factory`.
- **State** — module-reactive singletons, **no Pinia / no `defineStore`**. Setters are bare
  exported functions; `useXStore()` returns only computed projections. Persistence via
  `07-shared/lib/local-persistence` (never touch `localStorage` directly).
- **Routing** — routes built with `page()`/`group()` (`02-pages/utils`); names from the
  `RouteNames` enum (`07-shared/config`); layouts from the `Layouts` enum; middlewares are
  per-file, wired by an ordered `beforeEach` chain. 404 is implicit (no catch-all route).
- **Auth** — `session` entity: `isAuthenticated` store flag + `login`/`logout`/`me`. Auth
  queries are gated (`enabled`) and tagged (`meta.requiresAuth`) for eviction. 401 →
  auto-logout handler registered at boot.
- **Modals** — `@kolirt/vue-modal`, groups `default` + `confirm`. A concrete modal renders
  through its group `*ModalWrapper`; opening goes through a `use*Modal` composable.
- **Forms** — `@kolirt/vue-validation-kit` (`useForm` + `ValidationForm`/`ValidationField`),
  wrapped by `07-shared/ui/form`. Every control renders `FormField` as its root
  (`delegateFormFieldProps`); native `<select>`/`<input type="checkbox">` at call sites are
  forbidden — use `Form`, `FormTextField`, `Select` (reka-ui), `Checkbox` (label = default slot,
  clickable), `ColorPicker`, `TranslatableInput`. A control without `name` works standalone
  (filters outside a validation form).
- **Buttons** — label is ALWAYS the default slot, never a prop (`PrimaryButton`, `TextButton`,
  `ActionButton` for icon-only table row actions with tooltip, `BackLink`).
- **Shop context** — the sidebar switcher (`03-widgets/shop-context-switcher`) sets the global
  active shop (`useActiveShop()` / `setActiveShop()` from `06-entities/shop`). Shop-scoped
  sections (regions, cities, streets, kitchens, zones, delivery/payment, catalog) filter lists
  by `shop_id: activeShopId` and create records inside the active shop — a shop select inside
  forms/filters is an anti-pattern.
- **UI** — reka-ui headless primitives + CVA + Tailwind CSS v4; `cn()` (clsx + tailwind-merge).
- **Env** — `VITE_API_URL` (backend base, `http://localhost:8000` in dev — саме `localhost`,
  бо route-групи бекенду обмежені `domain(config('app.url'))`), `VITE_APP_ORIGIN`.
  Read via `import.meta.env`; never hardcode environment-varying values.

## Backend contract (Sanctum SPA, kolirt/laravel-api-response envelope)

- CSRF: `GET {API}/api/csrf` → `{ result: { csrfToken } }`; sent as `X-CSRF-TOKEN` on mutations.
- `POST {API}/api/crm/auth/login` `{ email, password }` → `{ ok, result: User }`.
- `GET {API}/api/crm/auth/me` → `{ ok, result: User }`.
- `POST {API}/api/crm/auth/logout` → `{ ok }`.
- Requests send cookies (`credentials: 'include'`) for the Sanctum SPA session.

## Path alias

`@/*` → `./src/*`.
