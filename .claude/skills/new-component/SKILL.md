---
name: new-component
description: Create a new TALLKit component from scratch - agree on the API first, then write the view, script, styles and tests, and finish by running browser-test, review-component and document-component in sequence. Use when asked to create, add or build a new component (e.g. "create a stepper component", "cria um componente de rating").
argument-hint: <component> [what it does]
---

# New component

Arguments: `$ARGUMENTS`

The first word is the component name, in kebab-case (e.g. `stepper`); the rest describes what
it does. If no name or no description was given, ask and stop. Create one component per run.

Read `resources/views/<component>/` first: if it already exists, say so and stop; changing a
component goes through `review-component`.

## 1. Agree on the API, without editing anything

- Find the closest existing components (same kind of UI, same field or menu or disclosure
  family) and read their views, scripts and `docs/components/<other>.md`. The new component follows how
  they name and shape props, slots, events and sub-components (`size`, `color`, `label`,
  `icon`, `disabled`, `<tk:x.item>`...); say which ones it mirrors.
- A different layout or look of the same component is a `variant` (as in `tk:comment`,
  `tk:timeline`, `tk:upload`, `tk:heatmap`), not a boolean prop per look; reuse a variant name
  the existing components already give to the same look before inventing one.
- Find the WAI-ARIA APG pattern it implements, if any, and the roles, states and keyboard
  interaction the pattern requires.
- Look for what already does part of the job: `tk:element`, the `TALLKit::` helpers in
  `src/Concerns/`, the bag macros in `View/ComponentAttributeBagMixin.php`, the mixins in
  `resources/js/mixins/` and the utils in `resources/js/utils/`. Build on them instead of
  writing a parallel version.

Present the proposal and stop until the user approves it:

- The tags and what goes inside what (a small tree when there are sub-components)
- A usage example of the default case and of each notable variant
- Props per tag (name, type, default, what it does), slots, events (name, detail, when)
- Model binding (`wire:model` / `x-model`) and the shape of the value, if any
- APG pattern and keyboard table
- Files to create, and any shared file to change, with who else uses it
- Any new dependency (composer/npm), which needs explicit approval

## 2. Implement

Follow `CLAUDE.md` and the existing components; the points that are easy to miss:

- **View**: `resources/views/<component>/<component>.blade.php`, sub-parts as sibling files
  (`<component>/item.blade.php`). Use `...TALLKit::elementProps()` (or the field groups) when
  the component renders through `tk:element`, put the props back with
  `with*Props(get_defined_vars())`, test `string|slot` props with `TALLKit::hasContent()`, expose
  inner elements through prefixed attributes (`icon:`, `content:`), and send a key in a merged
  bag only when it has a value. A child that needs its parent's props reads them with `@aware`
  before looking the parent up another way. Every text shown to the user gets its `lang/pt_BR.json` entry
  and is translated once: follow "Texts and translation" in `CLAUDE.md` (no `__()` for a prop
  that translates, `TALLKit::translated()` for a text already translated, `jsTranslate()` for
  labels built in the browser, `plainText()`/`ariaLabel()` for accessible names, data never
  translated).
- **Prop left out or written as `null`**: `@props` gives both the same default. When they must
  differ (a `read` that takes a `read_at`, where `null` means unread), read
  `$attributes->has('read')` in a `@php ... @endphp` block before `@props`, while the bag still
  has the key. Never the one-line `@php(...)` there: the package's compilers skip `@php` blocks
  and stop finding the `@props` after it, so the view fails to compile.
- **Script**, only if the component needs one: a function exported from
  `resources/js/components/<name>.js`, which is registered as `Alpine.data` automatically.
  Events through `emit()`, names through `dataKey` / `eventName` / `storageKey` (never
  literals), listeners removed on destroy, `wire:ignore.self` on roots the script changes.
  Then `npm run build`.
- **Styles**: Tailwind classes in the view; `resources/css/` only for what classes cannot do.
  Colors through the `TALLKit::` color helpers and the `tallkit-color-*` palettes.
- **Icons**: names carry their collection (`mdi:check`). If the view uses an icon no other
  view uses, rebuild the bundle with `tallkit:icons --bundle`.
- **Livewire**: if the component needs a mixin, synthesizer or action, it goes in
  `src/Livewire`, enabled only when Livewire is installed.
- **Tests**: Pest tests in `tests/Feature/View/Components/<Name>Test.php`, one file per
  component with its sub-parts (render with `Blade::render('<tk:...>')` and assert on roles,
  ARIA, ids and the props that change the markup). A component that uses `@aware` gets one test
  of what the child inherits, nested in a parent, which is what breaks under Blaze; run it
  with Blaze installed as `review-component` says. A new JS util or mixin gets a Vitest file in
  `tests/js/`.
- **Shipped guides**: add the component to the list in `resources/boost/guidelines/core.blade.php`,
  on its own line under its category, with a short hint in parentheses when the name alone doesn't say what it
  does. If it uses a config key (`config/tallkit.php`, `docs/getting-started/configuration.md`), update them.

Then run `composer format`, `npm run format` if any JS or CSS changed, `composer lint`,
`XDEBUG_MODE=off vendor/bin/pest --parallel --no-coverage` and `npm test`, and fix what fails.
When `src/` changed, also `XDEBUG_MODE=coverage vendor/bin/pest --parallel --coverage --min=100`
(CI requires 100% line coverage); it needs PCOV or Xdebug, and without one say in the report
that coverage was not measured.

**Merge conflicts** (when the branch is rebased or merged): in `dist/`, take the base branch's
version, finish the merge, then `npm run build` and commit the result; in append-only files
(`lang/pt_BR.json`, its keys kept sorted, and the `review-component` records), keep both
sides.

## 3. Finish, in this order

Each step uses the result of the previous one, so do not reorder or skip them:

1. **Test in the browser** with the `browser-test` skill, on a workbench page with every
   variant from step 1: the keyboard table from step 1, focus, events, a Livewire update, and
   a clean console.
   Fix what fails before going on.
2. **Review** with the `review-component` skill, as `<component> full`. Report its findings,
   wait for the user's answer and implement what was approved, as that skill says. The
   documentation must describe the code after these fixes.
3. **Document** with the `document-component` skill: it writes `docs/components/<component>.md`
   and lists what the site needs (a new slug in its `Showcase::CATEGORIES`).

## 4. Report

Say what was created, the results of each step in 3,
and anything left unverified. End with a "Changed files" section, one line per file, as in
`review-component`. Do not commit.
