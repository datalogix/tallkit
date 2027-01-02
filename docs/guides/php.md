# PHP

The global helpers, the `TALLKit` facade and the Artisan commands.

## Helpers

| Helper | What it does |
|--------|--------------|
| `toast()` | Shows a toast: in the same response inside a Livewire action; otherwise flashed and shown by the next page rendered (this request's view, or the page after a redirect). See [Toast](../components/toast.md). |
| `alert()` | Flashes an alert that `tk:alert.session` shows on the next page. See [Alert](../components/alert.md). |
| `route_detect($routes, $parameters = null, $default = '/')` | The URL of the first route in `$routes` that exists. Without one it returns `$default`; the default `'/'` returns `url('/')`, so it keeps the app's subdirectory. |

The `message` and `title` of `toast()` and `alert()` are translation keys, translated once, like the texts of the components: `toast('Saved')`, not `toast(__('Saved'))`. A text already translated with its replacements goes in `TALLKit::translated()`, which they show as is: `toast(TALLKit::translated(__('Saved :name', ['name' => $name])))`. Any other `Htmlable` (an `HtmlString`) is shown as HTML, untranslated.

## Facade

The `TALLKit` facade (`TALLKit\Facades\TALLKit`, aliased as `TALLKit`, so views can use it without an import) gives the same methods (`TALLKit::toast()`, `TALLKit::alert()`, `TALLKit::modal($name)->show()`, `TALLKit::routeDetect()`) and the others the component docs name. Inside a Livewire component, `$this->toast()`, `$this->alert()`, `$this->modal($name)` and `$this->modals()` do the same; `$this->modal($name)` reaches only the modals that component renders. `modal($name)` returns a `TALLKit\Support\ModalHandle` with `show()`, its alias `open()`, and `close()`; `modals()` a `TALLKit\Support\ModalsHandle` with `close()`. Livewire components also get `$this->notificationMarkAsRead()`, `notificationMarkAllAsRead()` and `notificationDelete()` ([Notification](../components/notification.md)), and `$this->uploadPrune()` and `uploadKept()` ([Upload](../components/upload.md)). A property typed as `TALLKit\Livewire\DateRange` holds a date range from the date picker and the calendar; see [DateRange properties](../components/date-picker.md#daterange-properties). The `TALLKit\Livewire\ConfirmsSimilar` trait and its `#[Similar]` attribute run the check for similar records before creating one; see [Similar](../components/similar.md).

Numbers and files, as the components write them:

| Method | What it does |
|--------|--------------|
| `TALLKit::formatNumber($number, $decimals = 0)` | The number in the app's locale with up to `$decimals` decimals: `1.234,5` in pt_BR. Takes the `tallkit.number` separators when set ([Configuration](../getting-started/configuration.md)). Without the intl extension, the separators are those, else `.` and `,`. |
| `TALLKit::numberFormatter($style, $fractionDigits, $maxFractionDigits, $currency)` | A new `NumberFormatter` for the app's locale with those separators, or `null` without intl. Changing it doesn't change TALLKit's own formatting. |
| `TALLKit::numberSeparators()` | `[$decimal, $thousands]` the two above use. |
| `TALLKit::formatMoney($amount, $currency = null, $cents = false)` | An amount of money as text, written as [`tk:money`](../components/money.md) writes it (`R$ 1.234,56` for BRL, `$ 1,234.50` for USD), not as `Number::currency()` does: the symbol joined to the number by a no-break space. Without `$currency`, the currency of the app's locale (BRL for `pt_BR`, USD for `en`); with `$cents`, the amount is in the smallest unit (`123456` is `R$ 1.234,56`). BRL, USD, GBP, JPY and EUR have their own format; another code is written before the number with the locale's separators and two decimals. Empty for a value that is not a number, a boolean included. |
| `TALLKit::formatFileSize($bytes, $decimals = 1)` | A readable size in units of 1024, as the upload writes it: `512 B`, `15,3 MB`. |
| `TALLKit::hasIntl()` | Whether the intl extension is loaded, which the number formats above and the country names use. |
| `TALLKit::fileIcon($filename)` | The icon of a file by its extension, as the upload shows it: `ph:file-pdf`, `ph:file-image`..., or `ph:file`. |
| `TALLKit::fileType($filename, $type = null)` | The kind of a file, as `tk:file` reads it: `pdf`, `image`, `xls`... or `unknown`. `$type` is a kind (returned as is) or a MIME type (`application/pdf`), read before the extension. |
| `TALLKit::fileTypeIcon($type)` | The icon of a kind of file: `ph:file-pdf`... or `ph:file`. |

Attributes and links, for views and classes that build what a component receives:

| Method | What it does |
|--------|--------------|
| `TALLKit::attributesMerge(...$sets)` | One `ComponentAttributeBag` from arrays and bags, in order: a later set's value wins, classes are joined, and `null` values are left out, so a key is sent only when it has a value: `:attributes="TALLKit::attributesMerge(['x-bind:colspan' => $resizable ? 'columnColspan()' : null], $bag)"`. Values are written as given, not escaped: a bag holds HTML. |
| `TALLKit::safeHref($href)` | `$href` when a link may point to it (a relative URL, or a scheme in `tallkit.url.allowed_schemes`: `http`, `https`, `mailto`, `tel`, `sms` and `whatsapp` by default), else `null`. `javascript:`, `vbscript:` and `data:` are always dropped, and anything but a string or a `Stringable` is `null`, as is an empty URL. Use it on a URL that comes from data before putting it in an `href`. |
| `TALLKit::hasContent(...$values)` | Whether any of the values has content: a slot by what it renders (a slot with only spaces or comments is empty, except the markers Livewire leaves for an `@island` or a slot it skipped; a Livewire slot, even passed as is, by what it holds), anything else by `filled()`, with `false` empty and `0` content. Use it in a view or an override to test a prop that takes a string or a slot (`@if (TALLKit::hasContent($title, $header))`). |
| `TALLKit::rendersSlot($slot)` | Whether a view that shows a slot in a wrapper only when it has content should still show the wrapper: also for an empty `@island` or Livewire slot, whose markers must be printed where the slot goes for Livewire to fill it later (`@if (TALLKit::rendersSlot($slot)) <div>{{ $slot }}</div> @endif`). |
| `TALLKit::slotOr($slot, $default)` | The slot when it has content, else `$default` (a string is translated and escaped); for an empty `@island` or Livewire slot, a slot with `$default` between its markers, so Livewire replaces the default when it fills the slot and keeps it when a render skips it (`:label="TALLKit::slotOr($slot, $label)"`). |
| `TALLKit::plainText(...$values)` | The text of the first value that has some, for an accessible name or a `title`: a string is translated once, a slot or other HTML loses its tags and entities (a slot with `<b>Tom</b> &amp; co` gives `Tom & co`), and a `TALLKit::translated()` text is not translated again. An empty string when none has text. |

Texts that must not be translated again, for the text props of the components, `toast()` and `alert()` (see [Translations](../getting-started/configuration.md#translations)):

| Method | What it does |
|--------|--------------|
| `TALLKit::translated(string $text)` | Marks a text already translated, so the components show it as is instead of looking it up as a key. Takes a string (a number is cast to one, a `null` throws a `TypeError`): use it on the result of `__()` with replacements, `:aria-label="TALLKit::translated(__('Download :name', ['name' => $file]))"`. |
| `TALLKit::untranslated(mixed $value)` | The same mark for data: a non-empty string or a number (`int`, `float`) comes back as a `TALLKit::translated()` text, anything else (`null`, `''`, an `Htmlable`, an array) as given, so it takes a value that may be missing or already HTML: `:label="TALLKit::untranslated($user->name)"`, `:tooltip="TALLKit::untranslated($order->total)"`. A user's or a file's name that happens to match a key is shown as written. |

Only the methods these guides and the component docs name are stable API. The facade's other public methods exist for the package views and may change in a minor release.

## Commands

| Command | Options | What it does |
|---------|---------|--------------|
| `php artisan tallkit:icons` | `icons*`, `--path=*`, `--missing` | Fetches the icons the views use ahead of time, so they render on the first page load. Names given as arguments are fetched too; `--path` adds folders of views to scan. `--missing` only lists the icons that can't be found and fails when there are any or when Iconify does not answer. Also runs with `php artisan optimize`. |
| `php artisan tallkit:prune-uploads` | `--days=1`, `--disk=`, `--dry-run` | Deletes the files sent to the upload route that nothing uses anymore, only inside `tallkit.upload.directory`. `--days` keeps files newer than that many days; `--dry-run` only lists them. |

### Icons in CI

`php artisan optimize` ignores the exit code of `tallkit:icons`, so run `php artisan tallkit:icons --missing` in CI to catch icon names that don't exist.

### Pruning uploads

`tallkit:prune-uploads` refuses to run until your app tells it which uploads are in use, in a service provider (see [Upload](../components/upload.md#storing-and-pruning-uploads)):

```php
TALLKit::resolveUploadsInUseUsing(fn (array $paths, string $disk) => /* the paths your content still uses */);
```

Then schedule it, in `routes/console.php`:

```php
Schedule::command('tallkit:prune-uploads')->daily();
```
