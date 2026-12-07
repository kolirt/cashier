# 07-shared — domain-neutral primitives

Infrastructure, utilities, UI primitives, and app-wide singletons. The lowest layer —
imports from nothing above it. `app` and `shared` are layer+segment (no slice level);
code inside may import freely within the layer.

## Segments

- `config/` — cross-layer constants/enums (values only; no reactive state). `RouteNames`
  lives here (lower layers need it). `enum` for runtime identifiers, `as const` for value maps.
- `lib/` — infrastructure modules, one folder each with a pure-barrel `index.ts`:
  - `http-request/` — the shared request wrapper (`useHttpRequest`) built on native `fetch`.
    Base URL from `VITE_API_URL`, `credentials: 'include'`, `Accept: application/json`.
    **CSRF is merged inside** (no separate module — avoids a circular import); exports
    `ensureCsrf` / `invalidateCsrf`. FormData by default; `asJson` for JSON; `put/patch/delete`
    tunneled over POST via `_method`. Typed `HttpRequestError`; 404 → `HttpAbortError`; 401 →
    registered unauthorized handler; 419 → refresh CSRF + retry once. Notification /
    unauthorized handlers are module singletons set once at boot.
  - `query/` — SSR-safe TanStack wrappers: `useQuery`/`useInfiniteQuery` (wrapped in
    `withSsrBlock`) and `useSsrQuery`/`useSsrInfiniteQuery` (owned typed const bindings).
    Entities import from here, never from `@tanstack/vue-query` directly.
  - `local-persistence/` — imperative `get`/`set`/`remove` over `localStorage`, SSR-guarded,
    JSON-serialised. The **only** place that touches Web Storage. Keys are declared at the
    call site (flat dot-namespace); no central registry here.
  - `toast/` — thin `useToast()` over `vue-sonner` + `ToastContainer`.
- `ui/` — presentational primitives (reka-ui + CVA + Tailwind v4):
  - `buttons/` — the `BaseButton` system (see `buttons/CONVENTIONS.md`): every concrete button
    (`PrimaryButton`, `TextButton`, …) inherits from `base-button/`; colors via
    `setButtonVariables`, behaviour (hover/press-scale/loading/disabled) via the `.btn` CSS
    system in `assets/styles/components.css`. No bare `<button>` anywhere in app code.
  - `icons/` — icon components (`LoaderIcon`, lucide-based).
  - `form/` — `Form` (over `ValidationForm`) + `FormTextField` (over `ValidationField`) +
    `Checkbox` (reka-ui).
  - `map/` — `PolygonMapEditor` (Leaflet + @geoman-io/leaflet-geoman-free, OSM tiles, no API
    keys). GPS polygons via `v-model: LatLng[][]` — array of polygons, each an array of
    `{lat, lng}` points (legacy `zones.paths` shape). Props: `center` (default Lviv), `zoom`,
    `color`, `readonly` (view-only: no toolbar, no editing). The map is created in
    `onMounted` and fully destroyed in `onUnmounted`; Leaflet/Geoman CSS and the Vite
    marker-icon path fix are encapsulated in the component. Toolbar/tooltips use Geoman's
    built-in `ua` locale.
    ```vue
    <PolygonMapEditor v-model="paths" class="h-120" />
    <PolygonMapEditor :model-value="zone.paths" readonly />
    ```
  - `modals/` — group infrastructure `groups/<group>/*ModalWrapper.vue` + `*ModalTarget.vue`,
    and concrete shared modals (`confirm-modal/`) with a co-located `use*Modal` composable.
- `utils/` — pure helpers (`cn()` = clsx + tailwind-merge).
- `assets/` — static assets; `assets/styles/main.css` is the global stylesheet (Tailwind v4
  `@theme` tokens), imported by `01-app/initial-plugins/createApp.ts`.

## Rules

- Each `lib/`/`ui/` module is a folder with a **pure-barrel** `index.ts` (re-exports only).
- Never hardcode environment-varying values here — they come from `import.meta.env` (`VITE_*`).
  Static display values (site name) may live in `config/`.
- Folder names are kebab-case; component files are `PascalCase.vue`; composables `useXxx.ts`.
- Component props/types live in a sibling `interface.ts`, not inline-only in the `.vue`.
