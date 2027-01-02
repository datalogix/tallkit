# Preview

A rendered example with its code under it, for a docs site, a style guide or a design system: what you write inside the tag is shown live, and the same Blade, as written, is shown under it in a [`tk:code`](code.md) with a copy button and a switch to see the example right to left.

## Usage

```blade
<tk:preview>
    <tk:badge color="green">Paid</tk:badge>
    <tk:badge color="red">Overdue</tk:badge>
</tk:preview>
```

A white box with the two badges in a row, and under it the two lines of Blade, colored, with a button to see the badges right to left and a copy button. In dark mode the box is dark gray.

### Parts only for the example

```blade
<tk:preview>
    <tk:switch
        wire:model.live="notify"
        label="Email notifications"
    />

    {{-- demo --}}
    <p>notify: {{ $notify ? 'true' : 'false' }}</p>
    {{-- /demo --}}
</tk:preview>
```

```php live
public bool $notify = true;
```

What sits between `{{-- demo --}}` and `{{-- /demo --}}` renders in the box but stays out of the code, so a value shown to make the example clear is not copied with it.

### Code of your own

```blade
<tk:preview
    :code="$checkout"
    language="php-template"
    title="checkout.blade.php"
    max-lines="30"
>
    <tk:button
        variant="primary"
        icon="mdi:cart-check"
    >
        Place order
    </tk:button>
</tk:preview>
```

```php live
public function with(): array
{
    return [
        'checkout' => <<<'BLADE'
            <?php

            use App\Models\Order;
            use Livewire\Component;

            new class extends Component {
                public Order $order;

                public bool $placed = false;

                public function placeOrder(): void
                {
                    $this->authorize('update', $this->order);

                    $this->order->update([
                        'status' => 'placed',
                        'placed_at' => now(),
                    ]);

                    $this->placed = true;
                }
            };

            ?>

            <div class="grid gap-4">
                <tk:heading>Order {{ $order->number }}</tk:heading>

                <tk:text>{{ $order->items_count }} items, {{ $order->total }}</tk:text>

                @if ($placed)
                    <tk:alert color="green">Your order was placed.</tk:alert>
                @else
                    <tk:button
                        variant="primary"
                        icon="mdi:cart-check"
                        wire:click="placeOrder"
                    >
                        Place order
                    </tk:button>
                @endif
            </div>
            BLADE,
    ];
}
```

`code` replaces the captured Blade: here `$checkout` holds the file of the Livewire component behind the button (in an app, read with `file_get_contents()`), shown under a header with its file name and cut to 30 lines with an "Expand" button.

### Layout of the box

```blade
<tk:preview
    center
    canvas:class="min-h-64 bg-zinc-50 dark:bg-zinc-800"
>
    <tk:avatar
        name="Ada Lovelace"
        size="xl"
    />
</tk:preview>

<tk:preview canvas:class="grid gap-4 max-w-md">
    <tk:input name="email" />
    <tk:password />
</tk:preview>
```

By default the box lays its content out in a wrapping row. `center` puts a single item in the middle, and `canvas:` classes change the layout, the height or the background.

## Props

### `tk:preview`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `code` | string | the Blade written inside | The code shown under the example. |
| `language` | string | `html` | The language for Highlight.js. |
| `title` | string \| slot | `null` | The text at the start of the code header: a file name, a language. |
| `copyable` | bool \| string | `true` | The copy button in the code header. A string is its text. |
| `maxLines` | int | `null` | Cuts longer code to this many lines, with an "Expand" button. |
| `rtl` | bool | `true` | The button that switches the example to right to left. |
| `center` | bool | `false` | Centers the content of the box. |
| `source` | string | the Blade written inside, base64 | Filled in when the view is compiled; not meant to be passed. `code` wins over it. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:preview` | default | The example, rendered in the box; its Blade, as written, is the code shown under it. |

## Customization

Classes and attributes on the tag go to the outer box; its border and rounding give way to classes passed on the tag. To reach an inner element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `canvas:` | `tk:preview` | The box the example renders in. |
| `code:` | `tk:preview` | The [`tk:code`](code.md) under it, and its own prefixes (`code:copy:tooltip`...). |
| `rtl:` | `tk:preview` | The right-to-left button. |

```blade
<tk:preview
    class="rounded-none"
    canvas:class="bg-[radial-gradient(var(--color-zinc-300)_1px,transparent_1px)] bg-size-[16px_16px]"
    code:class="bg-white dark:bg-zinc-900"
>
    <tk:button label="Save" />
</tk:preview>
```

## Accessibility

The example is plain content in the page. The right-to-left button is named "Preview right to left" (translated), with a tooltip, and reports its state with `aria-pressed`. The code under it is a [`tk:code`](code.md).

## Behavior notes

- The Blade is captured when the view is compiled, before Blade reads it, so it is the text as written in the file, with its common indentation removed. `@php` blocks and `{{ }}` show as written; nothing in it is evaluated twice.
- A `tk:preview` written inside another one in the same file is not supported, and a tag with `code` or `source` (or `:code`, `:source`) is left as it is.
- A `<tk:preview>` written inside a Blade comment or an `@verbatim` block is text, not a preview: nothing is captured there, and it does not take the closing tag of the next one.
- The right-to-left button sets `dir="rtl"` on the box only, not on the page, and turns back with a second click. The box has `wire:ignore.self`, so a Livewire update keeps it right to left while the example inside it still updates.
- No `x-data` wraps the example: components inside it keep their own state.
- The box has `data-toc-skip`, so headings in an example stay out of a [`tk:toc`](toc.md) of the page.

## Related

- [Code](code.md): the code block under the example, on its own.
- [Highlight.js](highlightjs.md): the highlighting.
- [Copyable](copyable.md): the copy button.
