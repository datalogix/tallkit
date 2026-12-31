# JavaScript

The package script exposes one object, `tallkit`, with the helpers the components use: toasts, modals, announcements, the appearance, the consent signal, tooltips and asset loading. Your own scripts and Alpine expressions can call the same helpers.

## The `tallkit` object

The script defines it as `window.tallkit`, also reachable as `window.TALLKit`, and dispatches [`tallkit:init`](#document-events) on the document right after. In Alpine expressions it is the `$tallkit` magic, or the shorter `$tk`, and the `tallkit` store (`$store.tallkit`); the three are the same object.

```blade
<tk:button
    x-on:click="$tallkit.toast().success('Saved.')"
    label="Save"
/>
```

```js
document.addEventListener('tallkit:init', () => {
  window.tallkit.tooltip.configure({ position: 'bottom' })
})
```

With the [ESM plugin](../getting-started/scripts.md#esm-plugin), the object is also the named export `tallkit` of `tallkit.esm.js`, and `window.tallkit` is set when the plugin is registered. If the injected script tag loaded too (`inject_assets` left on), the plugin hands over to it and the imported object is a second, unused copy: changes made on it, like `tallkit.tooltip.configure()` or `tallkit.appearance`, don't reach the page. Set `inject_assets` to `false`, or use `window.tallkit`.

| Member | What it does |
|--------|--------------|
| `toast(...)` | Shows a toast and returns its id. See [Toasts](#toasts). |
| `confirm(options)` | Asks a question in a dialog and resolves to `true` when the user confirms. See [Confirmations](#confirmations). |
| `modal(name)` | `.show()` and `.close()` open and close every modal with that name. |
| `modals()` | `.close()` closes every open modal. |
| `announce(text, priority = 'polite')` | Reads `text` through a shared, visually hidden live region; `'assertive'` for something urgent. Texts sent together are read as one message. |
| `copy(text)` | Copies `text` to the clipboard and resolves to `true` when it was copied. Works on plain HTTP too, where `navigator.clipboard` does not exist. `tk:copyable` uses it. |
| `format(text, values)` | The text with each `:name` replaced by `values.name` (`:Name` and `:NAME` give it capitalized and uppercased), as Laravel's translator does; a placeholder not in `values` is left as is. For a text already translated in PHP: `x-text="$tallkit.format(@js(__('Show :count more')), { count: hidden })"`. |
| `choice(text, count, values, locale)` | The form of a Laravel plural text (`trans_choice`) for `count`, with its placeholders replaced: `:count` is `count` unless `values` has one. An exact count or a range (`{0} None\|[1,19] Some\|[20,*] Many`) wins; otherwise the form comes from the CLDR plural rules of `locale` (`Intl.PluralRules`, the page's locale when left out: the script tag's `data-tallkit-locale`, else `<html lang>`), which may differ from Laravel's `MessageSelector` in a few locales and cases: Portuguese takes the singular for 0 there and the plural in Laravel, Turkish, a text with fewer forms than the locale's categories and an unknown locale may also pick another form; write an exact count (`{0}`) or a range to pin the form. For a text translated in PHP: `x-text="$tallkit.choice(@js(__(':count file\|:count files')), files.length)"`. |
| `formatMoney(amount, { currency, cents })` | An amount of money as text, as `TALLKit::formatMoney()` writes it in PHP and in the layout of [`tk:money`](../components/money.md) (`R$ 1.234,56`, `$ 1,234.50`), not the one of `Intl.NumberFormat`'s currency style. The second argument may be just the currency: `formatMoney(total, 'USD')`. Without `currency`, the currency of the page's `lang`. Empty for a value that is not a number. For totals computed in the browser: `x-text="$tallkit.formatMoney(price * quantity)"`. |
| `appearance` | Light and dark mode. See [Appearance](../components/appearance.md#a-control-of-your-own). |
| `consent(state = 'granted')` | Records the user's consent for Google's tags: anything but `'granted'` counts as `'denied'`. An object (`{ analytics: 'granted', ads: 'denied' }`) updates only the categories it names. Also pushes `{ event: 'tallkit_consent', consent_state }` to the `dataLayer`. `consent.state()` returns the stored choice (`'granted'`, `'denied'` or `'partial'`), or `null`; `consent.state('analytics')` the choice of one category; `consent.open()` asks the banner to show again, keeping the stored choice until a new one. See [Google](../components/google.md#recording-the-users-consent). |
| `tooltip` | `configure()`, `show()`, `hide()` and `refresh()`. See [Tooltips](#tooltips). |
| `loadScript(src, { integrity, crossorigin })` | Adds a `<script>` once and returns a promise that resolves when it loads. An array loads the scripts in order. |
| `loadStyle(href, { integrity, crossorigin })` | The same for a stylesheet. |
| `plugin(Alpine)` | Registers the package on an Alpine instance, as the default export of `tallkit.esm.js` does. |

`loadScript()` and `loadStyle()` give the tags the page's CSP nonce, and a URL already on the page, or already requested, is not added again.

## Toasts

`tallkit.toast()` takes the same arguments as the PHP `toast()`: an object of [options](../components/toast.md#options), or the message, title, type, duration, position, progress, size, invert, actions and id in that order. Called with no arguments, it returns one method per type:

```js
tallkit.toast({ title: 'Saved', type: 'success' })
tallkit.toast().error('The file is too large.')
const id = tallkit.toast().loading('Exporting...')
tallkit.toast().close(id)
tallkit.toast().promise(fetch('/export'), { loading: 'Exporting...', success: 'Export ready', error: 'Export failed' })
```

`success()`, `error()`, `info()`, `warning()` and `loading()` take the same arguments as `toast()`. `toast()` and these shortcuts return the toast's id: the one given in the options object (`loading({ message: 'Exporting...', id: 'export' })`), or a generated one. `promise()` returns the promise. A loading toast stays until it is closed by its id. Toasts sent before the toast area is on the page wait for it. See [Toast](../components/toast.md).

## Modals

```blade
<tk:button
    x-on:click="$tallkit.modal('edit-user').show()"
    label="Edit"
/>
```

`tallkit.modal(name).show()` and `.close()` reach every modal with that name on the page; `tallkit.modals().close()` closes all of them. From PHP, `$this->modal($name)` in a Livewire component reaches only the modals that component renders, and `TALLKit::modal($name)` outside Livewire opens the modal on the next page. See [Modal](../components/modal.md).

## Confirmations

```blade
<tk:button
    x-on:click="$tallkit.confirm({ message: 'The order will be cancelled.', danger: true }).then((confirmed) => confirmed && $wire.cancel())"
    label="Cancel order"
/>
```

For a button, link or menu item, the `confirm` prop does the same without a script ([Button](../components/button.md#livewire-actions-and-forms)). `tallkit.confirm()` opens the confirmation dialog [`tk:html`](html.md) renders and resolves to `true` on Confirm, `false` on Cancel, Escape or a click outside. The options are `title`, `message`, `confirm` and `cancel` (the texts, already translated), `danger`, which makes Confirm red, and `phrase`, a text the user must type ("Type ana@example.com to confirm") before Confirm is enabled: `tallkit.confirm({ message: 'Ana will lose access.', phrase: 'ana@example.com', danger: true })`. The typed text is compared exactly, case included, ignoring spaces around it. A string is the message. Left out, the texts are the defaults: "Are you sure?" and "Do you really want to proceed with this action?". A question asked while another is open answers the first one `false`.

Without the dialog on the page (a layout without `tk:html`, or `confirm` set to `false` on it), the browser's own `confirm()` asks instead (`prompt()` for a question with a `phrase`, showing the phrase under the message). To have the dialog in another layout, render `<tk:confirm />` once.

## Tooltips

Elements get a tooltip from the `tooltip` prop of the components (see [Element](../components/element.md#props)), or from the `x-tooltip` directive on any element:

```blade
<button
    type="button"
    x-data="{ copied: false }"
    x-on:click="copied = true"
    x-tooltip.bottom.no-arrow="copied ? 'Copied' : 'Copy'"
>
    Copy
</button>
```

The expression is the text and is reactive: `null`, `false` or `''` removes the tooltip. The modifiers set the position (`.top`, `.bottom`, `.left`, `.right`), the alignment (`.start`, `.center`, `.end`), `.arrow` or `.no-arrow`, `.manual`, which opens the tooltip only through `tallkit.tooltip.show()`, and `.click`, which opens and closes it on a click or tap instead of on hover (it closes on a click elsewhere or Escape), for a hint the user asks for. On a component, `tooltip:open="click"` does the same. While a tooltip is open, the pointer can move onto it and it stays open, so its content can be selected. A tooltip opens on keyboard focus too, but not when a script moves the focus after a click or tap (a drawer focusing its close button). Escape closes the open tooltip; inside an open modal, sidebar drawer, dropdown or popover the same Escape also closes that container.

| Method | What it does |
|--------|--------------|
| `configure(options)` | Changes the defaults: `delay` (milliseconds, or a string such as `'1s'`), `position`, `align`, `arrow`, `variant` (`null`, `'accent'`, `'inverse'`) and `size` (`null`, `'xs'`, `'sm'`, `'lg'`, `'xl'`). The script tag passes the ones from `config('tallkit.tooltip')`. |
| `show(el, text = null)` | Opens the tooltip of `el`, as with `.manual`. With `text`, that text replaces the tooltip's while it is open. |
| `hide(el = null)` | Closes the open tooltip, or only the one of `el`. |
| `refresh()` | Links every tooltip to its element again (`aria-describedby`), for markup added without Alpine or Livewire. |

Two CSS variables, read from the trigger when its tooltip opens, change the panel: `--tallkit-tooltip-max-width` (default `20rem`) and `--tallkit-tooltip-duration`, the fade (default `100ms`). Set them on the trigger, on a parent or on `:root`:

```blade
<tk:button
    class="[--tallkit-tooltip-max-width:32rem]"
    tooltip="A longer explanation that needs a wider panel."
    label="Help"
/>
```

## Document events

The package names its events with the `tallkit:` prefix (`TALLKit::eventName()` in PHP). These are dispatched on, and listened for on, the document:

| Event | Detail | When |
|-------|--------|------|
| `tallkit:init` | | The `tallkit` object is defined, before Alpine starts. |
| `tallkit:modal-show` | `{ name }` | Opens the modals with that name. `tallkit.modal(name).show()` and `$this->modal($name)->show()` dispatch it. |
| `tallkit:modal-close` | `{ name }`, or `{}` | Closes the modals with that name, or every open modal without one. |
| `tallkit:toast` | the toast options | Shows a toast. Prefer `tallkit.toast()`, which also waits for the toast area. |
| `tallkit:toast-close` | `{ id }` | Closes the toast with that `id`. |

From a Livewire component, `$this->dispatch('tallkit:modal-show', name: 'edit-user')` reaches every modal with that name on the page, while `$this->modal('edit-user')->show()` reaches only the ones that component renders.

Components that take commands or report what happened through events document them on their own page:

- `tallkit:open` and `tallkit:close` on the trigger of a [Dropdown](../components/dropdown.md) or a [Context](../components/context.md) menu.
- `tallkit:dismiss` on an [Alert](../components/alert.md), a [Badge](../components/badge.md) or a [Notification](../components/notification.md) item; `tallkit:pause` and `tallkit:resume` on an [Alert](../components/alert.md).
- `tallkit:sidebar-toggle`, `tallkit:sidebar-close`, `tallkit:sidebar-state`, `tallkit:sidebar-collapse` and `tallkit:sidebar-collapsed` for the [Sidebar](../components/sidebar.md).
- `tallkit:table-reset` for the [Table](../components/table.md).
- `tallkit:consent` after [`consent()`](../components/google.md#recording-the-users-consent), and `tallkit:consent-open` after [`consent.open()`](../components/google.md#changing-the-choice-later).
- The events without a prefix (`picked`, `changed`, `loaded`...) in the Events section of each component.

Some components' Alpine data is public API too, read and called from the elements inside them: the [Table](../components/table.md#alpine-api)'s selection and column members (`selectedIds`, `selectionAll`, `columnVisibility`, `isColumnHidden()`, `columnColspan()`, `columnReset()`...).
