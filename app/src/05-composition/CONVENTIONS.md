# 05-composition — stateless entity-UI composites

Stateless composites that lay out an entity and its relations. **No state, no data
fetching, no routing.** Actions arrive via slots, not props. Imports from `06-entities` and
`07-shared`; consumed by `04-features` / `03-widgets` / `02-pages`.

**Empty for now.** Add a slice `{composition}/` (optionally under a domain group) with a
`ui/` segment and a barrel `index.ts` when a reusable, state-free entity layout is needed.

## Rules

- Pure presentation: receives entity data as props, emits nothing stateful, fetches nothing.
- Interactive affordances are passed in through slots so the composite stays context-free.
- Same-layer slices never import each other.
