# 01-app — composition root

The app bootstrap layer. Owns the entry file, `initial-plugins/`, the Vue plugin factories,
and `App.vue`. May import from any lower layer; nothing imports from here.

## What lives here

- `entryClient.ts` — the single entry (`index.html` points at it). SPA: no `entryServer.ts`.
  Boot order: `createApp({ ssr: false })` → `initHttpRequest(queryClient)` →
  `await router.isReady()` → `app.mount('#app')`.
- `initial-plugins/` — the pre-mount layer, with a barrel `index.ts`:
  - `createApp.ts` — builds the Vue app, imports the global stylesheet
    (`@/07-shared/assets/styles/main.css`), and registers every plugin via
    `app.use(create*())`. Returns `{ app, router, queryClient }`.
  - `httpRequest.ts` — `initHttpRequest(queryClient)`: registers the http-request singletons
    once at boot (notification handler → toast; unauthorized handler → auto-logout).
- `plugins/` — one factory file per plugin (`router.ts`, `vueQuery.ts`, `modal.ts`,
  `validationKit.ts`), re-exported from `plugins/index.ts`.
- `types/env.d.ts` — Vite ambient types + the `ImportMetaEnv` augmentation (`VITE_*`).
- `App.vue` — renders the resolved layout around `<RouterView>`, mounts the modal group
  targets and the toast container.

## Rules

- Every plugin is configured in its **factory file**, never inline in the entry or
  `createApp`. The entry and `createApp` stay a thin list of calls.
- Module augmentations are colocated with the plugin that owns them (`RouteMeta` in
  `plugins/router.ts`, `queryMeta` in `plugins/vueQuery.ts`, modal groups in `plugins/modal.ts`).
- SPA only — `createApp` uses Vue's `createApp` (no `createSSRApp`, no per-request factory,
  no `entryServer.ts`, no head plugin — the admin is `noindex` via `index.html`). Factories
  still accept an `ssr?` flag so the code stays SSR-ready; it is always `false` here.
