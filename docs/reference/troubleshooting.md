# Troubleshooting

Common problems by what you see: components without styles, classes that do nothing, components that don't react, errors when a view compiles, dark mode, translations, icons, toasts, modals and uploads.

## Components have no styles

Buttons look like plain text, fields have no border, modals show open in the page flow.

The package's stylesheet is not in your Tailwind build. Check, in order:

- `resources/css/app.css` imports it after Tailwind, with a path relative to that file:

```css
@import "tailwindcss";
@import "../../vendor/datalogix/tallkit/resources/css/tallkit.css";
```

- The CSS was built again after the import was added (`npm run dev` running, or `npm run build`), and the page loads that build: with [`tk:html`](../guides/html.md), `resources/css/app.css` is included through Vite when the file exists and Vite runs or has a manifest; in a layout of your own, through `@vite(...)`.
- The build can see `vendor/`. A Docker or CI step that runs `npm run build` before `composer install`, or without the `vendor/` folder, fails to resolve the import or builds without the package. Install the Composer packages first.

The stylesheet adds the package's views and classes as Tailwind sources by itself (`@source '../views'` and `@source '../../src'`), so no `@source` line is needed for TALLKit, even with `@import "tailwindcss" source(none)`.

## A class has no effect

A class you put on a component (`class="bg-brand-500"`, `icon:class="text-amber-500"`) is in the HTML but changes nothing.

Tailwind generates a class only when it finds its full name in a file it scans. Two usual causes:

- **The name is put together at runtime**: `class="text-{{ $color }}-500"` or `'bg-'.$status.'-100'` in PHP. Tailwind never sees `text-red-500` written anywhere. Write every possible class in full (`['paid' => 'text-green-600', 'late' => 'text-red-600'][$status]`), or use the component's `color` prop, which takes any palette name without generated classes: `<tk:badge :color="$status === 'paid' ? 'green' : 'red'" />` ([Colors & theming](../guides/colors.md)).
- **The file is not scanned**: Tailwind 4 scans your project but skips what `.gitignore` lists and `vendor/`. Classes written in a gitignored folder, in a package of your own installed in `vendor/`, or stored in the database are not found. Add the folder with `@source` in `app.css`, or list the classes with `@source inline("...")`.

When the class is generated but loses to the component's own, check [Colors & theming](../guides/colors.md#how-the-package-css-layers-with-yours): the package's defaults have no specificity and its own CSS sits in the `base` and `components` layers, so a utility wins, except for the few rules that need `!`.

## A variant, size or color has no effect

A component written with `variant="primay"`, `size="huge"` or `color="grene"` renders with its default look: an unknown value falls back without an error. With `app.debug` on, each unknown value is logged once per request as a warning in the app's log (`TALLKit: unknown variant "primay" on <tk:button>, which falls back to its default. Known values: ...`), with the values the component knows, also for a value set in `config('tallkit.defaults')`. Nothing is logged with `app.debug` off. A `size` with a number (an HTML `size="5"` on a select) and a frame's `variant` with a color name (`<tk:header variant="blue">`) are not warned about.

## Components render but do nothing

Dropdowns don't open, modals don't show, tabs don't switch, and toasts never appear. The markup is there, but the JavaScript is not running.

### The script is not on the page

Look for `<script src="/tallkit/tallkit.js?id=...">` before `</body>` in the page source. The tag is injected automatically into HTML pages that render a component or a Livewire component, but not into:

- redirects, responses without `</html>` and, with `app.debug` on, server errors;
- responses the app already compressed (a `Content-Encoding` header);
- pages served from a response cache, or built by an internal sub-request, which render no component in this request;
- a page with no component that later reaches pages with them through `wire:navigate`.

Put `@tallkitScripts` in the layout of those pages (before `@livewireScripts`), or set `inject_assets` to `true` in `config/tallkit.php` to inject it into every HTML page. See [Scripts & assets](../getting-started/scripts.md#automatic-injection).

### The script is there, but Alpine is not

The package logs what went wrong to the browser console, with a `[tallkit]` prefix:

| Message | What to do |
|---------|------------|
| `Alpine had already started when tallkit loaded: load tallkit.js before Alpine (or Livewire).` | Your layout starts Alpine before the package script runs. Put `@tallkitScripts` before `@livewireScripts` and before your own Alpine script, with `inject_assets` set to `false`. |
| `Alpine started without window.Alpine: register tallkit with Alpine.plugin(tallkit) (dist/tallkit.esm.js).` | Your bundle imports Alpine without exposing it on `window`. Register the package as a plugin of that Alpine ([ESM plugin](../getting-started/scripts.md#esm-plugin)). |
| `No Alpine found on the page, and loading it is turned off (tallkit.load_alpine).` | `load_alpine` is `false` and the page has no Alpine. Load Alpine with its plugins yourself, or set `load_alpine` back to `true`. |
| `Alpine could not be loaded.` | The package tried to load Alpine from unpkg.com and the request failed: no network, a blocker, or a Content Security Policy without `unpkg.com` (see [below](#a-content-security-policy-blocks-the-scripts)). |

### Alpine runs twice

The console shows `Detected multiple instances of Alpine running`, or components react twice to one click. The first is Livewire's warning: its script found an Alpine already on the page. The usual cause is Alpine loaded by the app on a page that also has Livewire, which ships Alpine with the plugins the package needs: a `<script>` tag for Alpine from a CDN, or `import Alpine from 'alpinejs'` and `Alpine.start()` in `resources/js/app.js`. Remove that Alpine and use Livewire's; to register your own Alpine components, listen to `alpine:init`.

The package itself loads Alpine only when the page has none once the document has loaded. An app without Livewire that starts its bundled Alpine later than that (a lazy import) can end up with two: register the package as an [ESM plugin](../getting-started/scripts.md#esm-plugin) of your Alpine and set `load_alpine` and `inject_assets` to `false`.

## A Content Security Policy blocks the scripts

The console shows `Refused to execute inline script` or `Refused to load the script` errors from the browser, and the components are inert or the dark mode script does not run.

- **The nonce**: give your app a nonce with `Vite::useCspNonce()` in a middleware, as for Vite's own tags. The package script tag, the dark mode script of [`tk:appearance`](../components/appearance.md), the flashed toasts of [`tk:toast.flashed`](../components/toast.md), the [`tk:google`](../components/google.md) tags and the inline scripts of [`tk:html`](../guides/html.md) take it, and the tags the package adds later take the page's. Without Vite's nonce, pass one yourself: `@tallkitScripts(['nonce' => $nonce])`, `<tk:html :nonce="$nonce">`, `<tk:appearance :nonce="$nonce" />`.
- **The hosts**: the package loads Alpine from `unpkg.com` when the page has none, and the charts, editors, highlight.js and the calendar load their libraries from `cdn.jsdelivr.net` and `esm.sh`. [Scripts & assets](../getting-started/scripts.md#content-security-policy) lists every directive and host.

## A Blade directive inside a tag breaks the view

A view fails with a `ParseError` such as `syntax error, unexpected token "endif", expecting end of file`, or a component is missing from the page and the page source has a literal `<x-tallkit::input ...>` tag where it should be.

Inside a `<tk:...>` tag, Blade only takes `@class(...)` and `@style(...)`. Any other directive written among the attributes (`@if ... @endif`, `@disabled($locked)`, `@checked(...)`) breaks the tag: depending on where it sits, Blade either compiles PHP that does not parse, or doesn't recognize the tag as a component and prints it as it is.

```blade static
{{-- Breaks --}}
<tk:input
    name="email"
    @if ($locked) disabled @endif
/>
```

Bind the attribute instead: a `false` or `null` value leaves it out.

```blade static
<tk:input
    name="email"
    :disabled="$locked"
/>
```

For classes, `@class(['opacity-50' => $locked])` works on the tag, as does `:class="$locked ? 'opacity-50' : null"`.

## The log warns that "the component slot depth moved"

With `APP_DEBUG` on, the log has `TALLKit: the component slot depth moved by N during the request…` after a page rendered without an error. To know which fields sit directly in a [`tk:field.group`](../components/field.md), the package counts, while a page renders, the component slots opened and closed (code added to each compiled view that has a `tk:` tag); a successful request should end where it started. A difference of N means N slots were counted as opened and never closed (a negative N, the reverse), so the field groups rendered after that point may show their fields' errors in the wrong place. Nothing is thrown, and the warning is logged at most once per request.

- Run `php artisan view:clear`: views compiled by another version of the package, or before a change to a template, are the usual cause.
- Look for a view that leaves a component tag half rendered on success: a `@php return; @endphp`, an `@break` or `@continue` out of a loop from inside a component's slot, or a directive among a tag's attributes ([above](#a-blade-directive-inside-a-tag-breaks-the-view)).
- If it persists after clearing the views, report it with the template that triggers it; turning off `APP_DEBUG`, as in production, only hides the warning.

## A component keeps its old state after a Livewire update

A Livewire request changes the options of a combobox, the content of an editor or the data of a chart, but the component on the page still shows the old ones.

Several components keep their own state in the browser and are left alone by Livewire's morph (`wire:ignore`): the pickers that hold their value in a hidden field ([Combobox](../components/combobox.md), [Date picker](../components/date-picker.md), [Color picker](../components/color-picker.md)...), the editors, [OTP](../components/otp.md), [Credit card](../components/credit-card.md), and what [Fetchable](../components/fetchable.md) and [Loadable](../components/loadable.md) loaded. Their bound value still follows `wire:model` both ways; what they were rendered with (options, toolbar, settings) does not change. The [Date picker](../components/date-picker.md) and the [Composer](../components/composer.md) leave out only their panel and their field: the date picker's trigger (icon, placeholder, classes) and the composer's slots follow each update.

To render one again, give it a `wire:key` that changes with what it shows:

```blade static
<tk:combobox
    wire:model="city"
    :options="$cities"
    wire:key="city-{{ $state }}"
/>
```

When `$state` changes, the key changes, and Livewire replaces the combobox with a new one built from the new `$cities`.

Others keep only their open or selected state on purpose (`wire:ignore.self`): an open [modal](../components/modal.md), [dropdown](../components/dropdown.md) or [popover](../components/popover.md) stays open, a [tab group](../components/tab.md) keeps its tab and the [sidebar](../components/sidebar.md) its drawer. Close them from PHP (`$this->modal('edit')->close()`) or bind the tab group with `wire:model`.

## Dark mode flashes, or doesn't follow the toggle

- **A light flash before a dark page**: the dark mode script is missing from the `<head>`. [`tk:html`](../guides/html.md) includes it; a layout of your own needs `<tk:appearance />` in the `<head>`, before the stylesheets ([Appearance](../components/appearance.md#without-tkhtml)). With `:appearance="false"` on `tk:html`, nothing sets the mode.
- **The toggle changes nothing**: the components switch on the `dark` class of `<html>`, through the `@custom-variant dark` the stylesheet declares. A `@custom-variant dark` of your own that reads `prefers-color-scheme` instead of the class makes your pages follow the system only. Keep the package's variant, or declare yours after the import with the same class selector.
- **Fields or tables inside an inverse card or header have the page's colors**: a `@custom-variant dark` of your own leaves out the scheme classes the panels use. Copy the one in [Media-based dark mode](../guides/colors.md#media-based-dark-mode), or add the scheme selectors of `resources/css/theme.css` to yours.
- **Your own markup stays light**: give it `dark:` classes; the package's colors switch by themselves.

## Texts are not translated

- **The locale's file name**: the package's texts are JSON translations keyed by the English text, and Laravel reads the file named exactly after `app.locale`. The package ships `pt_BR.json`: with `APP_LOCALE=pt-BR` (a hyphen), nothing is found. Use `pt_BR`.
- **Another language**: add the English texts as keys of your app's `lang/{locale}.json`; the package's `lang/pt_BR.json` lists the package's own texts. Your keys win over the package's, so the same file changes a text it already has ([Configuration](../getting-started/configuration.md#translations)).
- **A label you passed stays in English**: labels, placeholders and the other texts you give the components go through `__()` too, so they need a key in your JSON file. A label derived from a field name (`first_name` shows "First Name") is translated by its headline. A text that is also the name of one of your translation files (`Pagination`, `Validation`) is shown as written.

## Icons don't show

An icon renders nothing: there is no error and no placeholder, only a warning in the log with `APP_DEBUG` on. The icon name is looked up, in order, in the icons the package ships, in `storage/app/tallkit/icons/` and, when found in neither, on [Iconify](https://icon-sets.iconify.design/), **after** the response is sent. So:

- **Which icon is missing**: with `APP_DEBUG` on, each icon that renders nothing logs a warning in the app's log (`storage/logs/laravel.log` by default) naming it and the reason.
- **Missing on the first visit, there on the next**: the icon was fetched after the first response. Run `php artisan tallkit:icons` on deploy (`php artisan optimize` runs it) to fetch every icon your views name ahead of time. Names that come from data or variables are not found in the views: pass them as arguments, `php artisan tallkit:icons mdi:truck mdi:package`.
- **Never shows**: the name does not exist. `php artisan tallkit:icons --missing` lists the names your views use that Iconify doesn't have, and fails when there are any; run it in CI. A name without a collection (`home`) is tried in the collections of `tallkit.icon.collections`, in order. A name found nowhere is not looked up again for `tallkit.icon.missing_ttl` seconds (a day): after fixing a name, run `php artisan tallkit:icons` again, which retries at once.
- **No network in production**: with `tallkit.icon.fetch` set to `false`, or a server that can't reach `api.iconify.design`, only the icons fetched by `tallkit:icons` at build time show. When Iconify does not answer, the package waits a minute before asking again.
- **Several servers or a read-only disk**: icons are stored in `storage/app/tallkit/icons/` of the server that fetched them. Run `tallkit:icons` as part of each server's deploy, or of the image build.

## Toasts or modals from PHP don't show

- **No toast area**: toasts appear in [`tk:toast`](../components/toast.md), which `tk:html` renders. A layout of your own needs `<tk:toast />` in the `<body>`.
- **A modal is open**: while a modal is open, the rest of the page is inert, toasts included. Close the modal first (`$this->modal('invite')->close()`, then `$this->toast()...`), or put a [`tk:alert`](../components/alert.md) inside the modal.
- **The request returned JSON**: a toast sent outside Livewire is flashed and shown by the next page rendered; a JSON response doesn't show it, and it waits in the session for the next page.
- **`$this->modal()` doesn't reach the modal**: inside a Livewire component, `$this->modal($name)` opens only the modals that component renders. For a modal in the layout or in another component, use `TALLKit::modal($name)->show()` ([Modal](../components/modal.md#opening-from-the-server-or-from-javascript)).
- **`confirm="..."` asks nothing**: the question goes through the shared dialog, [`tk:confirm`](../components/modal.md#asking-from-a-button-or-from-javascript), which `tk:html` renders. A layout of your own needs `<tk:confirm />` once.

## Uploads fail or are refused

- **A large file fails in a Livewire form**: Livewire first uploads the file to a temporary folder, and its limit applies before your rules. The package raises it to the largest `tallkit.upload.max_size` (at least Livewire's own 12 MB), unless your app sets `livewire.temporary_file_upload.rules` itself or `tallkit.upload.livewire_max_size` is `false`. PHP and the web server have limits too: `upload_max_filesize` and `post_max_size` in `php.ini`, and `client_max_body_size` in nginx, must allow the file.
- **The type or the size is refused**: a file must have one of the extensions of `tallkit.upload.allowed_extensions` (extra kinds and extensions go in `tallkit.upload.file_types`, which only adds what that list allows) and fit `tallkit.upload.max_size`, in KB per kind: 5 MB for images, 50 MB for videos and 20 MB for the rest by default ([Configuration](../getting-started/configuration.md#config-file), [Upload](../components/upload.md)).
- **An editor's upload answers 403**: `The upload link is invalid or has expired. Reload the page and try again.` The signed link in the page lasts `tallkit.upload.url_ttl` minutes and works only for the user it was made for; reloading the page signs a new one. A 401 means the user is no longer signed in.
- **Uploaded images don't load in the editor**: the editors' uploads go to the `public` disk by default; run `php artisan storage:link` ([Configuration](../getting-started/configuration.md#editor-uploads)).
- **`tallkit:prune-uploads` refuses to run**: it prints `Tell TALLKit which uploads are in use first, in a service provider` until your app registers `TALLKit::resolveUploadsInUseUsing(...)` ([PHP helpers](../guides/php.md#pruning-uploads)).

## Memory grows in queue workers or Octane

Without OPcache in the CLI (`opcache.enable_cli=0`, PHP's default), each render of a compiled view compiles its closures again and keeps about 262 bytes per closure: 1,000 renders of a component add 15.5 MB and take 21.7 ms, against no growth and 3.7 ms with OPcache. Set `opcache.enable_cli=1` for queue workers, Octane workers and long Artisan commands ([Configuration](../getting-started/configuration.md#long-running-processes)).

## An overridden view is ignored

A copy of a component's view in `resources/views/tallkit/` (at the same path as in the package's `resources/views/`) replaces it, but the folder is looked for when the app boots. After creating the folder, restart long-running processes (Octane, queue workers) and run `php artisan view:clear` if the old compiled view is still served ([Configuration](../getting-started/configuration.md#customizing-the-views)).
