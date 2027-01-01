# Highlight.js

A block of source code with syntax highlighting by [highlight.js](https://highlightjs.org). It loads the library on demand, colors the code with GitHub's light or dark theme depending on the color scheme around the block, and detects the language when none is given.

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
| `label` | string | `"Code"` | The name of the code block while it scrolls sideways, as a keyboard reachable region. |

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
| `loadable:loading:` | `tk:highlightjs` | A spinner shown in place of the code while the library loads. Only rendered when an attribute with this prefix is given (`loadable:loading:class="size-10"`); without one, the plain code shows at once. |
| `loadable:error:` | `tk:highlightjs` | An error box with the reason, shown above the plain code when the library cannot load. Only rendered when an attribute with this prefix is given. |

```blade
<tk:highlightjs
    :code="$snippet"
    language="js"
    class="rounded-lg p-4 text-sm"
/>
```

The theme gives the `<code>` its colors, background and padding; classes on the tag replace them.

## Accessibility

While the code is wider than its box, the block is focusable (`tabindex="0"`, `role="region"`, named by `label`, else "Code"), so keyboard users can scroll it with the arrow keys; the attributes go away when it fits again.

The code is plain text inside `<pre><code>`, so screen readers read it as written; the colors are only visual.

## Behavior notes

- The library and its theme are loaded from jsDelivr (`highlightjs/cdn-release@11`) by the first block on the page. When `window.hljs` already exists, as when the app bundles it, nothing is requested.
- The CDN build includes the common languages. With a language it does not know, the code is shown without colors and highlight.js logs an error in the console.
- The colors are GitHub's and GitHub Dark's, from TALLKit's stylesheet (`resources/css/code.css`, part of `tallkit.css`) rather than a CDN stylesheet. Each block takes the scheme around it: dark mode of the page, a `scheme="dark"` or `scheme="light"` panel, an inverse surface such as `<tk:card color="inverse">`. They switch with the `dark` class of `<html>`, and only apply to TALLKit blocks, so a highlight.js theme of the app's own is left alone.
- Until the library loads, and for good when it cannot be loaded (a blocked CDN), the code is shown as plain text.
- The code is highlighted when the block is first rendered; a Livewire update that changes `code` does not highlight it again.

## Related

- [Pretty Print JSON](pretty-print-json.md): formats and colors JSON data.
