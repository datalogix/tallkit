# Configuration

The config file, the translations and how to replace a component's view with your own.

## Config file

Publish the config file to change the defaults:

```bash
php artisan vendor:publish --tag=tallkit-config
```

| Key | Default | What it controls |
|-----|---------|------------------|
| `inject_assets` | `'auto'` | Where the script tag is injected: `'auto'` on pages that render a component or a Livewire component, `true` on every HTML page, `false` never (use `@tallkitScripts`). See [Scripts](scripts.md). |
| `load_alpine` | `true` | Whether the script loads Alpine.js when the page has none. |
| `cache_classes` | `true` | Caches merged Tailwind class lists between requests. |
| `blaze` | `true` | With [Blaze](#blaze) installed, compiles the package's components with it. `false` keeps them on plain Blade. |
| `appearance` | `'system'` | The appearance a browser opens in while the user has not chosen one: `'system'` follows the operating system, `'light'` or `'dark'` force it. It is never stored as the user's choice, so their own (System included) wins ([Appearance](../components/appearance.md#initial-appearance)). |
| `colors` | `[]` | Your own color names, each a `.tallkit-color-{name}` class you define ([Colors](../guides/colors.md)). Read once per request. |
| `defaults` | `[]` | Attributes every use of a component gets, as if written on its tag, keyed by the tag without `tk:` (`'section' => ['icon:class' => 'text-blue-400']`, `'table.column' => [...]`). What the tag writes wins; for `class`, both are kept and the tag's wins a conflict. Components the package renders inside others get them too. Read once per request. |
| `avatar.unavatar` | `false` | Looks avatars up on unavatar.io, sending the email or username to that service. `false` shows only URLs as images. |
| `address.lookup` | `true` | Zipcode lookup from the browser through viacep.com.br and brasilapi.com.br. A URL of your own with `{zipcode}` replaces them; an array sets the lookup options ([Address](../components/address.md)); `false` turns it off. |
| `phone.country` | `null` | The country [tk:phone](../components/phone.md) starts on when it has no `country`, as its two-letter code (`'br'`). `null` uses the app locale's region, else the United States. |
| `masks` | a `pt_BR` set | Input masks applied by field name, per app locale. | [tk:phone](../components/phone.md) leaves out the `tel` mask. |
| `url.allowed_schemes` | `http`, `https`, `mailto`, `tel`, `sms`, `whatsapp` | The schemes a link (`href`) may have besides a relative URL; any other is dropped. Add `skype` or another to allow those links. `javascript`, `vbscript` and `data` are dropped even when listed. |
| `number` | `null` separators | `decimal_separator` and `thousands_separator` of the numbers the components write (pagination counts, file sizes, `TALLKit::formatNumber()`), whatever the locale. `null` keeps the locale's own. The script tag passes them to the browser (`data-tallkit-decimal-separator`, `data-tallkit-thousands-separator`), so the numbers the script writes match. |
| `tooltip` | | Default delay, position, alignment, arrow, variant and size of tooltips. |
| `icon` | | Whether icons missing locally are fetched from Iconify after the response (`fetch`), the collections tried for a name without one, and how long a missing icon is remembered. |
| `upload` | | Uploads: the disk, allowed extensions and sizes of [tk:upload](../components/upload.md) and `TALLKit::uploadRules()`, the extra disks a field may name (`allowed_disks`), extensions added to a kind or kinds of your own (`file_types`), and the editors' uploads (`enabled`, `route`, `middleware`, `guard`, `directory`, the link lifetimes `url_ttl` and `guest_url_ttl`, and what a guest link takes, `guest_types` and `guest_max_size`); also Livewire's upload limit ([Upload](../components/upload.md#storing-and-pruning-uploads)). |

Never add `svg`, `html` or `js` to `upload.allowed_extensions` or `upload.file_types`: served from your domain, those files run scripts (stored XSS).

## Privacy

`address.lookup` sends the zipcode to third parties by default, and `avatar.unavatar`, when turned on, sends the email or username; leave them off if that does not fit your privacy policy.

## Editor uploads

The editors' uploads go to the `public` disk by default: run `php artisan storage:link` so their URLs work, or set `upload.disk` to a disk with a public URL.

`upload.enabled` (`true`) turns the upload route off when `false`, and the editors keep files inline. `upload.middleware` defaults to `['web', 'throttle:tallkit.uploads']`, 60 uploads per minute per user (or IP); without the throttle there is no limit. `upload.guard` (`null`: the default guard) is the guard a signed link is checked against. `upload.livewire_max_size` (`true`) raises Livewire's temporary upload limit to the largest `upload.max_size`, at least Livewire's own 12 MB, unless the app sets `livewire.temporary_file_upload.rules`.

## Blaze

[livewire/blaze](https://github.com/livewire/blaze) compiles Blade components into plain PHP functions, which render faster. It is not a dependency of the package: install it in your app and the package's components use it, keeping the `<tk:...>` tags and the same HTML.

```bash
composer require livewire/blaze
```

Measured with Blaze 1.0 on the usage example of each component, with warm caches: 1.6 times faster at the median, from 1.1 to 2.3 times (`tk:button` renders in 0.112 ms instead of 0.161 ms). Every component uses Blaze, and so do the views you override in [`resources/views/tallkit/`](#customizing-the-views), so a parent and its children always share the data `@aware` reads. The views compiled before are cleared once when Blaze is installed, removed or turned off with `blaze => false`.

## Long-running processes

PHP's CLI runs without OPcache by default (`opcache.enable_cli=0`). The package's compiled views define closures, and without OPcache each render compiles them again: in a queue worker, an [Octane](https://laravel.com/docs/octane) worker on Swoole or RoadRunner or a long Artisan command, every render keeps about 262 bytes per closure and runs about 6 times slower (1,000 renders of a component: +15.5 MB and 21.7 ms, against no growth and 3.7 ms with OPcache). Turn it on for the CLI in the `php.ini` those processes read:

```ini
opcache.enable_cli=1
```

## Translations

The texts are English JSON translation keys, and the package ships a `pt_BR` translation. Add a locale, or change any text, in your app's `lang/{locale}.json`: its keys take precedence over the package's.

Numbers and dates follow `app.locale` through the `intl` extension and Carbon. A locale they don't know (`jp`, `cn`, `C`; Japanese is `ja`, Chinese `zh`) is formatted with `app.fallback_locale`, else `en`.

The locale is written with an underscore, as the translation file's name: `pt_BR`. `pt-BR` and `pt` format numbers and dates in Portuguese but find no texts in `pt_BR.json`, so the components show them in English. The case doesn't matter for numbers, masks and currencies (`en-gb` is `en_GB`), but it does for the file name. The first day of the week comes from the CLDR week data, the same table in PHP and in the script: `en` (as `en-US`) and `pt_BR` start on Sunday, `en_GB` and `de` on Monday.

The labels, placeholders and other texts you pass to the components are translated the same way, through `TALLKit::translate()`, so pass the key and not its translation: `label="Save"`, not `:label="__('Save')"`, which translates the text twice. The `aria-label` of the components that print it is translated too. Keep `__()` only for a text with replacements, which the component can't fill in, and wrap its result in `TALLKit::translated()` so the component shows it as is instead of looking it up again: `:label="TALLKit::translated(__('Page :page', ['page' => $page]))"`. `TALLKit::translated()` works on every text prop (`label`, `placeholder`, `aria-label`, `tooltip`, `confirm`, the select options...) and in `toast()` and `alert()`. Data, such as a user's or a file's name, is not a key: wrap it in `TALLKit::untranslated()` when it goes to a text prop, so a name that happens to match a key is shown as written (the components already do it for the names they read themselves, such as the avatar's). Unlike `translated()`, which throws on `null`, it gives back as is a value it can't mark: `null`, an empty string, HTML (see [PHP](../guides/php.md#facade)). A text that is also the name of one of your translation files (`Pagination`, `Validation`) is shown as written, instead of that file's array.

## Customizing the views

A view placed in `resources/views/tallkit/`, mirroring the path it has in the package's `resources/views/`, replaces the package's version of that component. The folder is looked for when the app boots, so restart long-running processes (Octane, queue workers) after creating it. A copied view no longer gets the fixes of package updates; compare it with the package's version when you update. With [Blaze](#blaze) installed, the folder is compiled with it too, as the package's views are.

### Upgrading overrides

After updating the package, compare each view in `resources/views/tallkit/` with the package's version at the same path (`diff -r resources/views/tallkit vendor/datalogix/tallkit/resources/views`) and carry your changes over to the new one. The `TALLKit` methods a view calls are internal and may change in a minor release; the names the views of v1.3 and earlier called (`adjustSize`, `generateId`, `stringValue`, `inLivewire`, `unlessLivewire`, `generateClassBySize`, `resetStepperPosition`, the `dataKey` bag macro...) still work but are deprecated, and a copied view keeps missing the fixes and props added since it was copied.
