# Highlight.js

A block of source code with syntax highlighting by [highlight.js](https://highlightjs.org). It loads the library and a GitHub-style theme on demand, switches the theme with the light and dark color scheme, and detects the language when none is given.

## Usage

```blade
<tk:highlightjs
    language="php"
    :code="$snippet"
/>
```

```php live
public function with(): array
{
    return [
        'snippet' => <<<'PHP'
            class OrderController extends Controller
            {
                public function show(Order $order): View
                {
                    return view('orders.show', [
                        'order' => $order->load('customer', 'items'),
                    ]);
                }
            }
            PHP,
    ];
}
```

The code in a `<pre><code>` block, as plain text at once (rendered on the server, so it shows without JavaScript too), colored as PHP once the library loads. The code is shown as text: HTML inside it is never rendered.

### Code in the slot

```blade
<tk:highlightjs>&lt;button class="btn"&gt;Save&lt;/button&gt;</tk:highlightjs>
```

The slot is the code. Blade would render HTML written there as elements, so escape it (`&lt;`, `&gt;`, `&amp;`): the entities are decoded before highlighting, and the block shows `<button class="btn">Save</button>`. Without `language`, the language is detected from the code, here HTML.

### Rendering from data

```blade
@foreach ($snippets as $snippet)
    <tk:highlightjs
        :code="$snippet->body"
        :language="$snippet->language"
        wire:key="snippet-{{ $snippet->id }}"
    />
@endforeach
```

```php live
public array $snippetList = [
    ['id' => 1, 'language' => 'bash', 'body' => 'composer require datalogix/tallkit'],
    ['id' => 2, 'language' => 'json', 'body' => "{\n  \"theme\": \"zinc\",\n  \"accent\": \"blue\"\n}"],
    ['id' => 3, 'language' => 'css', 'body' => ".order-total {\n  font-weight: 600;\n  color: var(--color-accent);\n}"],
];

public function with(): array
{
    return ['snippets' => collect($this->snippetList)->map(fn (array $snippet) => (object) $snippet)];
}
```

One highlighted block per snippet, each in its own language.

## Props

### `tk:highlightjs`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `code` | string | `null` | The code to show. When not given, the slot is used. |
| `language` | string | auto | The language name or alias (`php`, `js`, `html`, `bash`...). Without it, the language is detected. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:highlightjs` | default | The code, with HTML entities decoded, when there is no `code`. |

## Events

`started`, `completed` and `failed` are dispatched on the wrapper around the block, do not bubble, and are listened to with the `loadable:` prefix.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:highlightjs` | `started` | | The library started loading. Not fired with `loadable:silent`. |
| `tk:highlightjs` | `completed` | | The library is loaded and the code is shown. |
| `tk:highlightjs` | `failed` | | The library could not be loaded; the code stays as plain text. |

With Alpine:

```blade
<tk:highlightjs
    :code="$snippet"
    loadable:x-on:completed="ready = true"
/>
```

Calling a Livewire action:

```blade
<tk:highlightjs
    :code="$snippet"
    loadable:x-on:failed="$wire.reportHighlightFailure()"
/>
```

## Customization

Classes and attributes on the tag go to the `<code>` element. To reach the elements around it, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `loadable:` | `tk:highlightjs` | The wrapper around the block. `loadable:silent` stops the `started` event. |

```blade
<tk:highlightjs
    :code="$snippet"
    language="js"
    class="rounded-lg p-4 text-sm"
/>
```

The theme gives the `<code>` its colors and background; classes on the tag add to them.

## Accessibility

The code is plain text inside `<pre><code>`, so screen readers read it as written; the colors are only visual.

## Behavior notes

- The library and its theme are loaded from jsDelivr (`highlightjs/cdn-release@11`) by the first block on the page. When `window.hljs` already exists, as when the app bundles it, the script is not requested again; the theme stylesheet still is.
- The CDN build includes the common languages. With a language it does not know, the code is shown without colors and highlight.js logs an error in the console.
- The theme is GitHub in light mode and GitHub Dark in dark mode, switched for every block on the page when the `dark` class of `<html>` changes.
- Until the library loads, and for good when it cannot be loaded (a blocked CDN), the code is shown as plain text.
- The code is highlighted when the block is first rendered; a Livewire update that changes `code` does not highlight it again.

## Related

- [Pretty Print JSON](pretty-print-json.md): formats and colors JSON data.
