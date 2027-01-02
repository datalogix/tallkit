# Code

A framed block of code: the code highlighted by [Highlight.js](highlightjs.md), with an optional header that holds a title (a file name, a language) and a copy button, and a long block cut to a few lines behind an "Expand" button. Without highlighting it is a plain `<pre>`, for text that is not code in a language: a tree, a command's output.

```
tk:code
└── tk:highlightjs
```

`tk:highlightjs` is the bare `<pre><code>`; `tk:code` is the box around it.

## Usage

```blade
<tk:code
    :code="$snippet"
    language="php"
/>
```

```php live
public function with(): array
{
    return [
        'snippet' => <<<'PHP'
            <?php

            namespace App\Models;

            use Illuminate\Database\Eloquent\Model;

            class Order extends Model
            {
                protected $fillable = ['number', 'customer_id', 'total'];
            }
            PHP,
    ];
}
```

The code, colored as PHP, in a light gray box with rounded corners and a thin border, darker in dark mode. Lines longer than the box scroll sideways.

### Title and copy button

```blade
<tk:code
    :code="$snippet"
    language="php"
    title="app/Models/Order.php"
    copyable
/>
```

```php live
public function with(): array
{
    return [
        'snippet' => <<<'PHP'
            <?php

            namespace App\Models;

            use Illuminate\Database\Eloquent\Model;

            class Order extends Model
            {
                protected $fillable = ['number', 'customer_id', 'total'];
            }
            PHP,
    ];
}
```

A header over the code shows the file name, in small monospace text, and a clipboard button at its end. Clicking it copies the code, swaps the icon for a check and shows "Copied". A string in `copyable` is the button's text.

### Code in the slot

```blade
<tk:code
    language="html"
    copyable
>
    &lt;tk:badge color="green"&gt;Paid&lt;/tk:badge&gt;
</tk:code>
```

The slot is the code, with its HTML entities decoded, as in `tk:highlightjs`: write `&lt;` and `&gt;` for the tags you want to show.

### A long block

```blade
<tk:code
    :code="$migration"
    language="php"
    max-lines="12"
/>
```

```php live
public function with(): array
{
    return [
        'migration' => <<<'PHP'
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('customer_id')->constrained();
                $table->string('status')->default('pending');
                $table->string('currency', 3);
                $table->decimal('subtotal', 10, 2);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('shipping', 10, 2)->default(0);
                $table->decimal('total', 10, 2);
                $table->string('coupon')->nullable();
                $table->string('shipping_method');
                $table->string('tracking_code')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamps();
            });
            PHP,
    ];
}
```

A block longer than 12 lines shows its first 12 and fades out over an "Expand" button; clicking it shows the whole code, hides the button and moves the focus to the code box.

### Without highlighting

```blade
<tk:code :highlight="false">tk:badge
└── tk:badge.close</tk:code>
```

A plain `<pre>`: no library is loaded, and the text keeps its spacing.

### Your own buttons in the header

```blade
<tk:code
    :code="$snippet"
    language="bash"
    title="Terminal"
    copyable
>
    <x-slot:actions>
        <tk:button
            size="xs"
            variant="ghost"
            icon="mdi:play"
            tooltip="Run"
            wire:click="run"
        />
    </x-slot:actions>
</tk:code>
```

```php live
public string $snippet = 'php artisan migrate';

public int $runs = 0;

public function run(): void
{
    $this->runs++;
}
```

The `actions` slot goes at the end of the header, before the copy button. Here the play button calls the component's `run` action.

## Props

### `tk:code`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `code` | string | `null` | The code. When not given, the slot is used. |
| `language` | string | auto | The language for Highlight.js (`php`, `js`, `html`, `bash`...). Without it, the language is detected. |
| `title` | string \| slot | `null` | The text at the start of the header, translated: a file name, a language. |
| `copyable` | bool \| string | `false` | Adds a copy button to the header. A string is its text. |
| `maxLines` | int | `null` | Cuts a longer block to this many lines, with an "Expand" button that shows the rest. |
| `highlight` | bool | `true` | `false` renders a plain `<pre>`, without loading Highlight.js. |

The header shows when there is a `title`, a copy button or `actions`.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:code` | default | The code, with HTML entities decoded, when there is no `code`. |
| `tk:code` | `actions` | Buttons at the end of the header, before the copy button. |

## Events

Events come from the copy button and bubble, so `@copied` on `tk:code` hears them.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:code` | `copied` | | The code was written to the clipboard. |
| `tk:code` | `failed` | | The browser refused to write to the clipboard. |

With Alpine:

```blade
<div x-data="{ copies: 0 }">
    <tk:code
        :code="$snippet"
        language="php"
        copyable
        @copied="copies++"
    />
</div>
```

Calling a Livewire action:

```blade
<tk:code
    :code="$snippet"
    language="php"
    copyable
    @copied="$wire.logCopy()"
/>
```

## Customization

Classes and attributes on the tag go to the `<figure>` around everything; its border, background, rounding and margin give way to classes passed on the tag. To reach an inner element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `header:` | `tk:code` | The header (`<figcaption>`). |
| `title:` | `tk:code` | The title. |
| `copy:` | `tk:code` | The copy button, a [`tk:copyable`](copyable.md) (`copy:tooltip`, `copy:class`...). |
| `body:` | `tk:code` | The box around the code. |
| `highlight:` | `tk:code` | The [`tk:highlightjs`](highlightjs.md) inside (its `loadable:` prefixes too), or the `<code>` of a plain block. |
| `expand:` | `tk:code` | The fade with the "Expand" button over a cut block. |

```blade
<tk:code
    :code="$snippet"
    language="js"
    class="rounded-none ring-0"
    header:class="bg-white dark:bg-zinc-900"
    copyable
/>
```

## Accessibility

While the code is wider than its box, the block is focusable (`tabindex="0"`, `role="region"`, named by the `title`, else "Code"), so keyboard users can scroll it with the arrow keys; the attributes go away when it fits again.

The block is a `<figure>`, and the header, when there is one, its `<figcaption>`, so the title names the code. The copy button is a [`tk:copyable`](copyable.md): named "Copy" when it has no text, announced as "Copied" after a click. The "Expand" button controls the code box (`aria-controls`) and reports `aria-expanded`. Once the code is shown the button is hidden, so the focus moves to the code box (`tabindex="-1"`): it stays inside the block instead of falling back to the page.

| Key | Action |
|-----|--------|
| Enter, Space | On the "Expand" button, shows the whole code and moves the focus to the code box. |

## Behavior notes

- The theme's background is left out, so the code sits on the box's own background, light or dark with the page.
- The code is set without ligatures, so `=>` and `!=` read as they are typed.
- The copy button copies the text as given, before highlighting, through [`tallkit.copy()`](../guides/javascript.md); it works on plain HTTP too.
- `maxLines` counts the lines of the code on the server: a block at or under the limit renders whole, with no button. Lines do not wrap (a long one scrolls sideways), so the cut falls after exactly that many lines.
- Expanding is one way: there is no button to cut the block again.

## Related

- [Highlight.js](highlightjs.md): the bare highlighted `<pre><code>`, without the box.
- [Preview](preview.md): a rendered example with its code under it, in a `tk:code`.
- [Copyable](copyable.md): the copy button, for anything else.
- [Pretty Print JSON](pretty-print-json.md): JSON, indented and colored.
