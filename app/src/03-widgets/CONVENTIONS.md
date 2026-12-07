# 03-widgets — stateful composites

Stateful composite blocks reused on 2+ pages, or a large independent block that stands
alone. Imports from `04-features` and below; consumed by `02-pages`.

**Empty for now** — no widgets yet. Add the first one as `{widget}/` (optionally under a
kebab-case domain group when 2+ related widgets exist) with `ui/` + `model/` segments and a
barrel `index.ts`.

## Rules

- A widget may hold view-state (module-reactive, no persistence) in `model/`.
- Not every page block is a widget — uncombined main content stays in the page component.
- Same-layer widgets never import each other; lift shared code down to a lower layer.
- No HTTP here — data comes from `06-entities/*` queries via `04-features` or props.
