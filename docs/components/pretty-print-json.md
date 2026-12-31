# Pretty Print JSON

Formatted, colored JSON, for showing data such as an API response, a payload or a settings object. It loads [pretty-print-json](https://pretty-print-json.js.org) on demand and follows the color scheme around it, light or dark.

## Usage

```blade
<tk:pretty-print-json :data="$order->toArray()" />
```

```php live
use Illuminate\Support\Fluent;

public function with(): array
{
    return [
        'order' => new Fluent([
            'id' => 1042,
            'status' => 'paid',
            'total' => 129.9,
            'gift' => false,
            'customer' => ['name' => 'Anna Becker', 'email' => 'anna@example.com'],
            'items' => [
                ['sku' => 'TSH-001', 'name' => 'T-shirt', 'quantity' => 2],
                ['sku' => 'MUG-014', 'name' => 'Coffee mug', 'quantity' => 1],
            ],
            'coupon' => null,
        ]),
    ];
}
```

The data indented in a `<pre>`, as plain text at once (rendered on the server, so it shows without JavaScript too) and then with keys, strings, numbers and booleans in different colors once the library loads. Strings are shown as text: HTML inside them is never rendered.

### JSON text

```blade
<tk:pretty-print-json>{"status": "paid", "items": 3}</tk:pretty-print-json>
```

The slot is parsed as JSON and formatted the same way; HTML entities in it are decoded first, so `{{ $json }}` works. Text that is not valid JSON is shown as it is, escaped.

### Library options

```blade
<tk:pretty-print-json
    :data="$payload"
    :options="['quoteKeys' => true, 'trailingCommas' => false]"
/>
```

```php live
public array $payload = [
    'event' => 'invoice.paid',
    'url' => 'https://example.com/invoices/3310',
    'attempts' => 1,
    'delivered' => true,
];
```

`options` are passed to the library's `toHtml()`: `indent`, `lineNumbers`, `linkUrls`, `quoteKeys`, `trailingCommas`...

### Line numbers and links

```blade
<tk:pretty-print-json
    :data="$payload"
    :options="['lineNumbers' => true, 'linkUrls' => true]"
/>
```

```php live
public array $payload = [
    'event' => 'invoice.paid',
    'url' => 'https://example.com/invoices/3310',
    'attempts' => 1,
    'delivered' => true,
];
```

`lineNumbers` numbers the lines and `linkUrls` turns the URLs in strings into links.

## Props

### `tk:pretty-print-json`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `data` | mixed | `null` | The data to show: an array, an object or a JSON string. When not given, the slot is used. |
| `options` | array | `null` | Options for pretty-print-json's `toHtml()`. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:pretty-print-json` | default | JSON text, when there is no `data`. |

## Events

`started`, `completed` and `failed` are dispatched on the wrapper, do not bubble, and are listened to with the `loadable:` prefix: `loadable:x-on:completed`.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:pretty-print-json` | `started` | | The library started loading. Not fired with `loadable:silent`. |
| `tk:pretty-print-json` | `completed` | | The library is loaded and the data is shown. |
| `tk:pretty-print-json` | `failed` | | The library could not be loaded; the data stays as plain text. |

## Customization

Classes and attributes on the tag go to the `<pre>`. Attributes prefixed with `loadable:` go to the wrapper around it; `loadable:silent` stops the `started` event. `loadable:loading:` and `loadable:error:` bring back the [`tk:loadable`](loadable.md#customization) spinner and error box, and only when an attribute with that prefix is given: the spinner then replaces the data while the library loads, and the error box shows above the plain data when it cannot load.

```blade
<tk:pretty-print-json
    :data="$payload"
    class="max-h-96 overflow-auto rounded-lg p-4 text-xs"
/>
```

## Accessibility

Plain text in a `<pre>`, read as written; the colors are only visual.

## Behavior notes

- The library and its stylesheet are loaded from jsDelivr (`pretty-print-json@3`) by the first block on the page. When `window.prettyPrintJson` already exists, nothing is requested, not even the stylesheet: import `pretty-print-json/dist/css/pretty-print-json.css` with the library, or the data is shown without colors.
- The block uses the library's dark colors when the scheme around it is dark: dark mode of the page, a `scheme="dark"` panel, an inverse surface such as `<tk:card color="inverse">`. It switches when the `dark` class of `<html>` changes.
- Until the library loads, and for good when it cannot be loaded (a blocked CDN), the data is shown as indented plain text.
- The data is formatted when the block is first rendered; a Livewire update that changes it does not format it again.

## Related

- [Fetchable](fetchable.md): requests a URL and shows the JSON response with this tag.
- [Highlight.js](highlightjs.md): highlighted source code in other languages.
