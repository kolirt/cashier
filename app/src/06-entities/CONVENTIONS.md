# 06-entities — business entities

Each entity is a **full slice** declared at once: `api/` + `model/` (+ `ui/` when it has
display components). Imports only from `07-shared`. Cross-entity references are `import type`
only (via `@x/`); no runtime cross-entity imports.

## Slice anatomy

```
{entity}/
  api/          # backend calls — the ONLY place that calls useHttpRequest()
    {op}.ts     #   each file declares its own Payload/Response types
    types.ts    #   types shared across 2+ api files (e.g. the entity's core type)
    index.ts
  model/
    store/      # module-reactive state + bare setters (no Pinia)
    query/      # use*Query + keys (query-key-factory) + predicates
    action/     # use*Action mutations
    index.ts
  index.ts      # public barrel
```

## Rules

- **HTTP lives here and nowhere else.** `api/` files call `useHttpRequest()`; no other layer
  makes network calls.
- The **api response type IS the app type** — no separate domain model, no DTO mapping.
  `api/types.ts` is the single source of truth (e.g. `User`).
- Queries: `use*Query` in `model/query/`, import `useQuery` from `07-shared/lib/query`, always
  have a `select` (envelope is `{ ok, result }`, default unwrap `select: (r) => r.result`).
- Mutations: `use*Action` in `model/action/`, import `useMutation`/`useQueryClient` directly.
- Store: module-level `reactive`, setters exported as bare functions, `useXStore()` returns
  computed projections only.

## `session` entity (auth)

- `api/` — `login` (`POST /api/crm/auth/login`), `me` (`GET /api/crm/auth/me`),
  `logout` (`POST /api/crm/auth/logout`); `User = { id, name, email }`.
- `model/store/` — `isAuthenticated` flag persisted at `session.authenticated`;
  `markAuthenticated()` / `clearAuthenticated()`.
- `model/query/` — `useMeQuery` (gated by `enabled`, tagged `meta.requiresAuth`),
  `isAuthQuery` predicate, `sessionKeys`.
- `model/action/` — `useLoginAction` (mark + invalidate `me`), `useLogoutAction`
  (`onSettled` clear + `removeQueries({ predicate: isAuthQuery })`).
