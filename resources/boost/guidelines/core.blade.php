## TALLKit

TALLKit (`datalogix/tallkit`) provides anonymous Blade components for the TALL stack, written as `&lt;tk:name>` tags (`&lt;tallkit:name>`, `<x-tallkit::name>` and `<x-tk::name>` work too). Each component is documented in `vendor/datalogix/tallkit/docs/components/<name>.md` (props, slots, events, examples); the guides are `vendor/datalogix/tallkit/docs/getting-started/` (`introduction.md`, `installation.md`, `scripts.md`, `configuration.md`, `recipes.md`), `docs/guides/` (`php.md`, `shared-props.md`, `javascript.md`, `colors.md`, `html.md`) and `docs/reference/` (`testing.md`, `troubleshooting.md`).

### Use a component before writing UI

Before writing markup, Alpine or JavaScript for any interface (a form, a field, a menu, a dialog, a table, a chart, a layout), check the list below for a component that does it, read its doc and use it, with its props and slots, instead of hand-written HTML. Compose several when one alone is not enough, and fall back to `tk:element` or plain markup only when nothing fits.

- Actions:
  - button
  - fab (floating action button)
  - link
  - copyable
  - submit
  - dropdown
  - menu
  - context (right-click menu)
  - command (searchable command menu/palette)
  - danger-zone (confirmed destructive action)
- Forms:
  - form (form.actions: the submit and cancel row that sticks to the bottom of long forms)
  - field
  - fieldset
  - label
  - legend
  - error
  - input (`stepper` adds minus/plus buttons to a number input, with `min`, `max` and `step`)
  - textarea
  - password
  - money
  - credit-card (card preview and its form fields)
  - otp
  - select
  - combobox
  - autocomplete
  - listbox
  - checkbox
  - radio
  - switch
  - toggle
  - slider
  - rating (stars)
  - range (from/to numbers)
  - date-picker
  - time-picker
  - datetime-picker
  - phone (international number)
  - color-picker
  - upload
  - address (Brazilian address and its form)
  - clearable
  - terms (accept-terms checkbox)
  - composer (chat message box)
  - similar (warns about similar records before creating one, with the `ConfirmsSimilar` Livewire trait)
- Editors and code:
  - tiptap
  - quill
  - tinymce
  - editorjs
  - highlightjs
  - code
  - preview
  - pretty-print-json
- Data display:
  - table (with `table.toolbar` for search, filters and actions, `table.columns-menu` in a `button.menu`, and a `bulk-actions` slot for selected rows)
  - list
  - data-list (label/value pairs)
  - card
  - accordion
  - avatar
  - image (lazy `<img>` with `ratio`, `fit`, `rounded`, a placeholder or `fallback` image when it fails, and a `caption`)
  - badge
  - status (stat tile; `:sparkline="[3, 5, 8]"` draws a small trend line under the value)
  - sparkline (tiny SVG trend line, no script)
  - kbd
  - icon
  - display (read-only field)
  - property (compact property shown and changed in place, in a `property.group` row)
  - time (relative time; `live` keeps it up to date in the browser, `elapsed` is a running timer)
  - progress
  - skeleton
  - timeline (event history)
  - heatmap (counts per day as a calendar of colored cells, or a grid of weeks)
  - comment (a thread of comments with avatar, author and time, in a `comment.group` with a reply slot)
  - kanban (cards moved between columns by dragging or with the keyboard)
  - item (settings rows, linked record rows, rows that run an action)
  - file (a stored file as a link, a group of them, or its inline preview: image, PDF, video, audio or text)
  - flag (country flag)
  - carousel
  - calendar
  - full-calendar
- Charts:
  - chart
  - apexcharts
  - chartjs
  - echarts
  - frappe-charts
- Feedback:
  - alert
  - toast
  - notification
  - modal
  - popover
  - loading
  - empty (empty state with an action; `search` (the name of the search property or query parameter, or `true` for `search`) for "No results for …" with a clear-search button, `term` for the searched text)
  - loadable (loading/empty/error states)
  - fetchable (fetch a URL and show it)
- Navigation:
  - nav
  - breadcrumb
  - pagination
  - tab
  - stepper
  - sidebar
  - toc
  - switcher (page title that jumps between records)
- Layout and text:
  - html (page shell; documented in docs/guides/html.md)
  - google (Fonts, Analytics, Tag Manager and Consent Mode tags in the `<head>`)
  - cookie-banner (asks for the Consent Mode choice, with a preferences dialog per category)
  - layout
  - page (and `page.header`: breadcrumbs, a `prepend` logo, `h1` title or a `tk:switcher` in its `title` slot, subtitle, `facts` and actions)
  - header
  - main
  - aside
  - footer
  - container
  - section
  - content
  - heading
  - text
  - separator
  - spacer
  - element
  - brand
  - appearance (light/dark switch)
  - transition
  - tree (expandable hierarchy from `items` or nested `tree.item`; `selectable` binds one value, `checkable` binds the checked leaf values with tri-state branches)
  - item.group `sortable` (rows with a `key` reordered by dragging their grip or with the keyboard; `wire:model` gets the keys in order, `name` sends one `name[]` input per key in a plain form, `sorted` event)

### Setup and behavior

- The script tag is injected on pages that render a component or a Livewire component. Add `@tallkitScripts` (before `@livewireScripts`) when `tallkit.inject_assets` is `false`, or in a layout whose pages without components `wire:navigate` to pages with them.
- The stylesheet is imported in the Tailwind entry, after `tailwindcss`: `@import "../../vendor/datalogix/tallkit/resources/css/tallkit.css";`
- Icon names include the Iconify collection (`mdi:check`).
- `color="teal"` uses a built-in palette, and every `color` prop also takes `accent` (the app's accent) and `inverse`; a custom color name goes in `tallkit.colors` with a `.tallkit-color-{name}` class.
- `variant` follows one vocabulary on surfaces (badge, alert, status, card, avatar): `solid` (filled with the color), `soft` (tinted background), `subtle` (faint gray background, the color on the text or icon), `outline` (border only), `ghost` (nothing around); buttons and layout frames keep their own names (`docs/guides/colors.md#variants`).
- `color="inverse"` surfaces (card, alert, status) and `inverse`/`accent` frames flip the color scheme of their content; `scheme="dark"` or `scheme="light"` on a card, header, footer, sidebar or aside forces one (`docs/guides/colors.md#color-schemes`).
- Fields build their label, error and Livewire binding from the name or `wire:model`.
- A clickable card is `tk:card href="..."` (or `route="..."`): the whole card becomes the link and the buttons inside keep working; never wrap a card in an `<a>`.
- `variant="cards"` (bordered tiles) or `variant="segmented"` (a row of buttons on a track) on `checkbox.group` and `radio.group` replace hand-made option tiles; `tk:avatar status="online"` (`away`, `busy`, `offline` or a color) adds the presence dot; `tk:button variant="soft"` is the tinted button.
- Text props (`label`, `placeholder`, `tooltip`, `aria-label`, options) are passed through `__()`: write `label="Save"`, not `:label="__('Save')"`, which translates twice; use `__()` only for a text with replacements, wrapped in `TALLKit::translated()` so the component doesn't look the result up again (`:label="TALLKit::translated(__('Page :page', ['page' => $page]))"`). Data (a user's or a file's name, a number from the database) goes in `TALLKit::untranslated()`, so it is never looked up as a key; unlike `TALLKit::translated()`, which throws on `null`, it gives back a missing value as is. Slot content is printed as is, so translate it yourself or use the prop.
- Feedback from PHP: `toast()`, `alert()` and `TALLKit::modal($name)->show()`; in a Livewire component `$this->toast()` and `$this->modal($name)->show()`. Their `message` and `title` are translation keys too: `toast('Saved')`, and `TALLKit::translated()` for a text with replacements.
- `tk:table` doesn't query: a `tk:table.toolbar searchable` binds `$search` (or `?search=`) and the app filters its rows (`:active="['status' => $status]"` counts the filters and shows a closable badge per filter that resets it; a filter with many values takes a value => label map, one badge per value; outside Livewire each badge is a link without its query parameter); bulk buttons read `selectedIds` and `selectionAll` (`x-on:click="$wire.archive(selectedIds, selectionAll)"`); in Livewire, `public ?string $sortBy` and `public string $sortDirection` make the sortable headers set them in place (with `WithPagination`, `resetPage()` too) instead of linking to `?sortBy=`.
- `tk:pagination` uses `WithPagination` in Livewire; for a page kept in the component's own state, `action="goToPage(:page)"` replaces its calls, `per-page-name` binds the page size and `jump` adds a field to type the page.
- To ask before a button, link or menu item acts, give it `confirm="The message."` (a `danger` variant asks with a red Confirm); from JavaScript, use `$tallkit.confirm({ message, danger }).then((confirmed) => ...)`. For a destructive action, `phrase` (`:confirm="['message' => ..., 'phrase' => $user->email]"`, `{ phrase }`, or `phrase` on `tk:modal.confirm`) keeps Confirm off until the user types that text. Not a modal of your own: `tk:html` renders the shared dialog.
- Numbers and file sizes written by hand go through `TALLKit::formatNumber($n, $decimals)` and `TALLKit::formatFileSize($bytes)`, so they follow the locale and `tallkit.number`; amounts of money through `TALLKit::formatMoney($amount, $currency)` (`$tallkit.formatMoney(amount, 'USD')` in Alpine), written as `tk:money` writes them, with the separators of the currency.
- Texts built in Alpine go through `$tallkit.format(text, { name })` and plural ones through `$tallkit.choice(text, count)`, with the text translated in PHP (`$tallkit.format(@@js(__('Remove :name')), { name: file.name })`); never `.replace(':name', ...)`.
- Override a view by copying it to `resources/views/tallkit/` with the same path, and compare it with the package's after each update.

@verbatim
<code-snippet name="A field and a submit button" lang="blade">
<tk:input wire:model="email" type="email" />
<tk:button type="submit" variant="primary" icon="mdi:check">Save</tk:button>
</code-snippet>
@endverbatim
