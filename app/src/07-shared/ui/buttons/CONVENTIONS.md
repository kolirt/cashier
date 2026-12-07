# Button conventions (`07-shared/ui/buttons/`)

Button-specific rules on top of base `07-shared/ui/`.

Every component under `buttons/` (except `base-button/` itself) is one of:
1. **Regular button** — inherits from `BaseButton`.
2. **Button group** — compound container wrapping `reka-ui` `Primitive`, optionally coordinating state with children.

## Reference files

| Task | Open |
|---|---|
| Regular button with CVA variants | `primary-button/`, `text-button/` |
| The base itself (do not modify casually) | `base-button/` |

## Rule 1 — Regular buttons inherit from `BaseButton`

### `interface.ts`

- `interface {Name}ButtonProps extends PublicBaseButtonProps` (from `../base-button`).
- Add only button-specific CVA variants (`variant`, `size`, `rounded`, …).
- **Never redeclare** inherited props (`loading`, `disabled`, `icon`, `class`, …).
- Reference: `primary-button/interface.ts` (CVA + `setButtonVariables`, `extends PublicBaseButtonProps`).

### `{Name}Button.vue`

- Root MUST be `<BaseButton>`.
- Forward base props via `delegateBaseButtonProps(props)`. *Why:* manual `reactivePick` drifts when `PublicBaseButtonProps` evolves.
- Pass `icon-class="…"` when the button needs canonical icon sizing.
- Reference: `primary-button/PrimaryButton.vue`.

### `index.ts`

Re-exports component + interface types. Reference: `primary-button/index.ts`.

## Rule 2 — Groups are the only exception to `BaseButton` inheritance

Group components (`*-button-group/`) wrap `reka-ui` `Primitive` and render children through `<slot />`.

- `interface.ts` extends `PrimitiveProps` (**not** `PublicBaseButtonProps`).
- Must explicitly declare `class?: HTMLAttributes['class']` (not inherited).
- `.vue` renders `<Primitive v-bind="delegatePrimitiveProps(props)">`.

Two subtypes: **stateful** (Rule 3) and **layout-only**. No groups exist in this project yet —
port the etalon `tab-button-group/` shape when the first one is needed.

## Rule 3 — Stateful groups MUST have `context.ts`, `v-model`, and may override child props

A group is **stateful** when it coordinates something across children (active value, selection,
toggled item, radio semantics).

1. **`context.ts`** with provide/inject + typed `use{Group}` hook.
2. **`v-model`** — `const modelValue = defineModel<T | null>()`.
3. **Generic** — `<script generic="T" lang="ts" setup>`.
4. **Writes props into context during setup** — at minimum `activeValue` (the `defineModel` ref)
   and `select` (setter), plus projected group-level props (`variant`, `size`, …).

**Layout-only groups** do NOT get `context.ts` or `v-model`. *Why:* empty context is dead code
future readers will try to extend.

### Prop override resolution

| Prop family | Resolution |
|---|---|
| Stylistic (`variant`, `size`, `rounded`) | **Local wins**: `props.variant \|\| group?.variant` |
| Selection / active (`active`, `selected`) | **Group wins** when it has `activeValue` and child has `value` |
| Click / toggle | Child MUST call `group.select(props.value)` in `@click` |

Children still follow Rule 1 and feed resolved values through
`mergeDelegatedProps(props, resolvedOverrides)` → `delegateBaseButtonProps`.

## Rule 4 — Register every new button alphabetically in `buttons/index.ts`

`buttons/index.ts` re-exports every child via `export * from './{folder}'`. New components
(regular AND groups) MUST be inserted in **alphabetical position**. Never append.

## The `.btn` CSS system

`BaseButton` always applies the `.btn` class (`07-shared/assets/styles/components.css`).
Colors come from CSS variables set per-variant via `setButtonVariables({ … })`
(`base-button/helpers.ts`): `--foreground-color`, `--background-color`, `--border-color`
plus `-hover-` / `-active-` counterparts. `.btn` wires hover, `.is-active`, `:disabled`,
`.loading`, and the **press effect** (`&:active:not(.disable-active)` → `scale-95`;
opt out per-button with the `disableActiveEffect` prop). Add new colors to the static
mapping in `helpers.ts` — Tailwind must see the literal arbitrary-property classes.

## Anti-patterns

- ❌ `extends PrimitiveProps` on a regular (non-group) button — loses `loading`/`icon`/`to`/`autoFocus`.
- ❌ Native `<button>` or `<Primitive>` as root of a regular button — MUST be `<BaseButton>`.
- ❌ Bare `<button>` anywhere in app code — use a concrete button component.
- ❌ Manual `reactivePick(props, 'loading', 'disabled', …)` — use `delegateBaseButtonProps`.
- ❌ Redeclaring `class?: HTMLAttributes['class']` on a `PublicBaseButtonProps` descendant.
- ❌ `context.ts` for a layout-only group.
- ❌ Appending to `buttons/index.ts` instead of alphabetical slot.

## Reuse

| Need | Use | Location |
|---|---|---|
| Forward `BaseButton` props | `delegateBaseButtonProps()` | `../base-button` (`helpers.ts`) |
| Forward `Primitive` props | `delegatePrimitiveProps()` | `@/07-shared/utils` |
| Merge resolved context over raw props | `mergeDelegatedProps()` | `@/07-shared/utils` |
| CSS color variables for a variant | `setButtonVariables({ … })` | `../base-button` (`helpers.ts`) |
| Class merging | `cn()` | `@/07-shared/utils` |
| Inline IIFE in templates | `call(() => …)` | `@/07-shared/utils` |

## Checklists

**Regular button**
- [ ] Folder is kebab-case ending in `-button`.
- [ ] `interface.ts` exports `{Name}ButtonProps extends PublicBaseButtonProps`.
- [ ] CVA variants use `setButtonVariables({ … })` for colors.
- [ ] Root is `<BaseButton v-bind="delegateBaseButtonProps(props)">`.
- [ ] Classes via `cn(xxxButtonVariants({ … }), props.class)`.
- [ ] `index.ts` exports `{ default as XxxButton }` + types/variants.
- [ ] Registered in `buttons/index.ts` alphabetically.
