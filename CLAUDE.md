# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

TALLKit (`datalogix/tallkit`) is a Laravel package of anonymous Blade components for the TALL stack (PHP 8.2+, Tailwind 4, Alpine, Laravel 12.14+/13, optional Livewire 4.2+). There is no app here: components are exercised by the Pest suite (Orchestra Testbench), the Vitest suite in `tests/js` and the Orchestra Workbench in `workbench/` (served by `composer serve`), where the browser tests write the pages they need (Livewire pages in `workbench/resources/views/pages`, plain ones in `workbench/resources/views/plain`).

## Commands

```bash
composer setup                 # composer install + npm install + npm run build
composer dev                   # composer install + npm install + npm run watch
composer serve                 # builds the workbench CSS (npm run workbench), then serves workbench/ at http://127.0.0.1:8000
composer test                  # pest; writes a coverage report, so needs PCOV or XDEBUG_MODE=coverage (else -- --no-coverage); JS tests run with npm test
composer lint                  # checks only: pint --test, scripts/format-views.php --test, phpstan (Larastan level 5), rector --dry-run, npm run lint
composer format                # rector, pint --blade, then scripts/format-views.php (fixes PHP and Blade style)
vendor/bin/pest --no-coverage                       # tests only, without a coverage driver
vendor/bin/pest --filter "test name"                # single test
vendor/bin/pest tests/Unit/HelpersTest.php          # single file
vendor/bin/pest --testsuite Unit                    # Unit or Feature
npm run lint                   # eslint + prettier --check + stylelint (resources/css)
npm run format                 # prettier --write + eslint --fix + stylelint --fix (resources/css)
npm test                       # Vitest (tests/js); -- --coverage for resources/js/utils and mixins
npm run build                  # builds dist/ (UMD tallkit.js + tallkit.min.js, ESM tallkit.esm.js, manifest.json)
npm run watch                  # rebuilds both bundles on change
```

Node `^20.19.0 || ^22.13.0 || >=24`; Vitest needs `^22.12.0 || ^24.0.0 || >=26.0.0` and stylelint (`npm run lint`/`format`, so `composer lint`) `^22.22.2 || ^24.15.0 || >=26`. `npm run watch` (and `composer dev`) runs both watchers with `&`, which needs a Unix shell: on Windows, run `npm run watch:script` and `npm run watch:esm` in two terminals. PHPStan reads `phpstan.neon.dist`; `testbench.yaml` boots the service provider for Larastan. Rector reads `rector.php`, which skips per file the rules that would break code there.

`dist/` is committed and served to apps as-is: run `npm run build` after any change in `resources/js`. For timing measurements run PHP with `XDEBUG_MODE=off`; the tests then need `vendor/bin/pest --no-coverage`, since `phpunit.xml.dist` asks for a coverage report.

CI requires 100% PHP line coverage (`min-coverage` of the datalogix workflow): check it with `XDEBUG_MODE=coverage vendor/bin/pest --parallel --coverage` before pushing. The Vitest coverage (`resources/js/utils` and `mixins`) has no minimum.

## Architecture

**Components are anonymous Blade views** in `resources/views/<component>/<component>.blade.php` (sub-parts as sibling files, e.g. `accordion/item.blade.php`), registered under the `tallkit` namespace. Apps can override any view by mirroring its path in `resources/views/tallkit/`, which is registered first.

**`tk:` tag syntax** comes from three Blade compiler hooks registered in `TALLKitServiceProvider::registerTagCompiler()`, called from `register()` when `blade.compiler` resolves. All three are `prepareStringsForCompilationUsing` hooks, so they run before Blade stores `@php`/`@verbatim` blocks, before Livewire's `wire:key` precompiler (added in its boot) and before Blaze's own hook (added once the app booted); they skip `{{-- --}}`, `@verbatim` and `@php` blocks themselves:
- `View/Compilers/PreviewSourceCompiler` runs first and puts the Blade written inside each `<tk:preview>` (any of the four tag prefixes) in its `source` attribute (base64), so the preview can show its code; what sits between `{{-- demo --}}` and `{{-- /demo --}}` renders but stays out of the source.
- `View/Compilers/ComponentTagCompiler` rewrites `<tk:foo>`, `<tallkit:foo>` and `<x-tk::foo>` as `<x-tallkit::foo>` (`TAG_PREFIX` lists the four; a self-closing tag with `slot="name"`, in any of them, goes inside `<x-slot:name>`), which Blade, Livewire and Blaze then compile as standard component tags.
- `View/Compilers/PropsCompiler` rewrites `@props(...)` **only in package views and their app overrides in `resources/views/tallkit/`** to fix forwarded bound props being escaped twice, kebab-case props not reaching their camelCase name, and a prop written on the tag beating the same prop forwarded through `:attributes` (a slot still wins). Values written on a tag are defaults the caller can replace; to force one, drop the key from the forwarded bag (`->except('icon')`). Every string in a bag is HTML, as Blade's own attributes are: `withProps()` escapes the view variables it puts back, and PropsCompiler decodes each prop one level. So a view variable is text; HTML read from the bag stays in the bag or is declared in `@props`. It also adds `app('tallkit')->state('assets')['components'] = true` to each compiled package view, which the `'auto'` script injection reads (no view composer), and merges `config('tallkit.defaults')[<tag>]` into the bag before `@props` (the tag name comes from the view path: `table/column/column.blade.php` is `table.column`). For Blaze, which reads `@props` keys at compile time, it writes out the `...TALLKit::elementProps()`/`fieldProps()`/`fieldControlProps()` spreads as literal keys, rebuilds the bag with `$attributes::class` (Blaze's `BlazeAttributeBag`), and after `@props` unsets the variables named as non-prop attributes, as Blade does.

**Blaze** (`livewire/blaze`) is optional and never a dependency (not even dev): `bootBlaze()` adds the package views to it when it is installed and `tallkit.blaze` is on, except `stepper/` and `field/group/`, whose children find them in Blade's component stack (`InteractsWithStepper`, `deferFieldGroupError`); `errorBagName()` reads Blaze's data stack before Blade's. `bootCompiledViews()` clears the compiled views when the package version changes or Blaze is turned on or off (stamp in `view.compiled/.tallkit-version`). `tests/TestCase.php` registers Blaze's provider when the class exists, so a CI job that installs it runs the whole suite through it; locally, `composer require --dev livewire/blaze`, run the tests, then restore `composer.json`/`composer.lock` and `composer install`. `scripts/bench-blaze.php` (export-ignored, needs Blaze installed the same way) measures every component's Usage example on Blade and on Blaze and writes the JSON the site's Blaze benchmark page reads.

**`TALLKit` class (`src/TALLKit.php`)** is a singleton exposed as the `TALLKit` facade/alias and used directly in views (`TALLKit::elementProps()`, `TALLKit::isColor()`, `TALLKit::dataKey()`...). Its logic lives in the `src/Concerns/InteractsWith*` traits, one per domain (field, color, icon, toast, modal, upload, ...). Global helpers in `src/helpers.php` (`toast`, `alert`, `route_detect`), for apps.

**Attribute forwarding** between nested components goes through `ComponentAttributeBag` macros in `View/ComponentAttributeBagMixin.php` (`withElementProps`, `withFieldProps`, `withFieldControlProps`, `withProps`, `classes`, `dataKey`, `fieldContext`, ...). Prefixed attributes like `icon:size` or `content:class` target sub-elements. Most visual components ultimately render through `tk:element`. Classes are joined by `ClassBuilder` and merged with tailwind-merge by `ClassCache`, which caches them across requests (persisted on app terminate, and when an Octane worker stops).

**Request-scoped state** (generated ids, field bags, icon/avatar lookups, the `assets` flags) lives in the single `scoped` binding `tallkit.state`, read through `TALLKit::state('name')`, which creates each store on first use (defaults for `assets` and the `livewire-queries` WeakMap are in `TALLKit::state()`).

**Livewire integration** is enabled only when Livewire is installed: `src/Livewire` adds component mixins (toast, modal, alert, notification, upload), the `DateRange` property synthesizer, notification actions and toast redirects.

**Assets**: the `/tallkit/tallkit.js` route is registered by `TALLKitServiceProvider::bootRoutes()`; `Http/Controllers/AssetController` serves `dist/tallkit.js` with `app.debug` on and `dist/tallkit.min.js` otherwise, versioned by `dist/manifest.json`. `Assets/AssetManager` registers the `@tallkitScripts` directive and builds the tag; `AssetInjector` injects it before `</body>` according to `tallkit.inject_assets` and the `TALLKit::state('assets')` flags (`scripts` set by the directive, `components` by the code PropsCompiler adds; `'auto'` also injects when a Livewire component rendered). Config defaults are in `config/tallkit.php`; translations in `lang/`.

**Uploads and commands**: `bootRoutes()` also registers `POST /tallkit/upload` (`Http/Controllers/UploadController`, validated by `Rules/Upload`, for the editors' images and videos) when `tallkit.upload.enabled`, with the middleware, route and guard from `tallkit.upload.*`. Its `tallkit.uploads` rate limiter is registered before the cached-routes return, since cached routes keep `throttle:tallkit.uploads` and throw without it. Artisan commands: `tallkit:icons` (fetches the icons the views use ahead of time) and `tallkit:prune-uploads` (deletes uploaded files nothing uses anymore).

**JavaScript** (`resources/js`): `tallkit.js` is the UMD entry (reads `data-*` options from its script tag), `esm.js` exports an `Alpine.plugin`. The global object is defined in `core.js` and exposed as `window.tallkit` (also `TALLKit`). `alpine.js` loads Alpine from unpkg when absent, adds the `$tk`/`$tallkit` magics and the `tallkit` store, and auto-registers every function exported from `components/*.js` as `Alpine.data`. Shared behavior lives in `mixins/` and `utils/`.

**CSS** (`resources/css/tallkit.css`) is imported by the app's Tailwind entry and `@source`s the package views; colors are CSS-variable palettes (`tallkit-color-*`).

## Conventions

- Names derived from the prefix (`data-tallkit-*` attributes, `tallkit:*` events, `tallkit.*` storage keys) always come from the paired PHP/JS helpers (`TALLKit::PREFIX`, `dataKey`, `eventName`, ...), never string literals. A PHP method and a JS util that do the same job share the name (`resolveLocale`, `localeFirstDayOfWeek`); rename both together. `tk` is only the component tag prefix (`<tk:...>`, plus the `$tk` Alpine magic); CSS variables, classes, utilities and keyframes use `tallkit-` (`--tallkit-fill`, `tallkit-color-red`).
- `string|slot` props are tested with `TALLKit::hasContent()` in views, not truthiness or `isset` (`false` is empty, `0` is content). Views call `TALLKit::` methods, never global functions (another package may declare one with the same name first); `src/helpers.php` only has the public `toast()`, `alert()` and `route_detect()`.
- `with*Props(get_defined_vars())` puts the view's own props back in the bag, so a value written on the tag after it (`:icon="..."`) is only forced with `->except()`.
- A `null` in a forwarded bag (from `merge` or written on the tag) beats the child's own default for that key: send a key only when it has a value (`merge($cond ? ['aria-current' => 'page'] : [])`).
- Views are formatted by `pint --blade` and then `scripts/format-views.php` (both run by `composer format`; `composer lint` runs them on a copy and compares), which puts each attribute of a tag with two or more on its own line (also in the ```` ```blade ```` blocks of `README.md` and `docs/*.md`, where the content of a broken tag goes on its own line too) and aligns multi-line class strings (lines at the opening quote's indent + 4, closing quote at its indent). Pint alone would join any tag that fits in 120 columns; don't hand-format against this output.
- Each component is documented in `docs/<component>.md`; the README only links to the site (https://tallkit.on-forge.com/), which reads `docs/`. The site renders every ```` ```blade ```` block of a doc's Usage section live (inside a Livewire page), so each must work on its own: no `...` as content, no invented files or images (use a reachable `https://` URL), no Alpine variable without the `x-data` that defines it, and no property or method name reused with another meaning across the examples of one doc. Examples that need the app (a `wire:` action, `$this`, data from a controller, an `App\` class) are shown as code on the site. Project skills in `.claude/skills/` cover creating (`new-component`), documenting (`document-component`), reviewing (`review-component`) and browser-testing (`browser-test`, on the workbench) a component.
- After changing a component, run `review-component` on it, then `document-component` to bring `docs/<component>.md` up to date.
- The guides in `docs/` follow the code they describe: the requirements and the tag syntax in `introduction.md`, the installation in `installation.md`, `config/tallkit.php` and `lang/` in `configuration.md`, the helpers, the facade, the Livewire mixins and the Artisan commands in `php.md`, the script tag and assets in `scripts.md`, `resources/js` (the `tallkit` object, magics, directives, events) in `javascript.md`, the color palettes and CSS layers in `colors.md`, and the `with*Props`/`*Props()` groups in `shared-props.md`. Update the guide in the same change.
- `resources/boost/guidelines/core.blade.php` ships with the package (Laravel Boost): keep it in step with the API it shows, and add a new component to its component list.
- `docs/` ships with the package (the Boost guideline points agents to `vendor/datalogix/tallkit/docs/`). `tests/`, `.claude/` and the dev-only config files (`package.json`, `eslint.config*`, `phpstan.neon*`...) are `export-ignore`d in `.gitattributes`; keep new dev-only files listed there.
- Public API is what `docs/` names (helpers, facade methods, props, slots, events); other `TALLKit` methods are internal and may change in a minor release. Renaming or removing public API needs a major.
- Issues and pull requests: English
- Commits: Conventional Commits
