# Loading

An animated spinner in the current text color, for a wait the user should see: a request running, content being loaded. Buttons, inputs and loadable content show it on their own; use the tag directly anywhere else.

## Usage

```blade
<tk:loading />
```

A 24px spinning arc in the color of the surrounding text, announced to screen readers as "Loading..." (translated).

### Variants

```blade
<tk:loading variant="dots" />
<tk:loading
    variant="bar"
    size="lg"
/>
<tk:loading
    variant="ring"
    class="text-blue-500"
/>
```

Three bouncing dots, three pulsing bars in a larger size, and an expanding blue ring. The other variants are `infinity` and `ball`.

### While Livewire works

```blade
<div class="flex items-center gap-2">
    <tk:button
        wire:click="sync"
        label="Sync now"
        :loading="false"
    />
    <tk:loading
        wire:loading
        wire:target="sync"
        label="Syncing"
        size="sm"
    />
</div>
```

```php live
public ?string $syncedAt = null;

public function sync(): void
{
    usleep(1500000); // A slow request to an outside service.

    $this->syncedAt = now()->format('H:i:s');
}
```

The spinner shows next to the button only while `sync` runs, and is announced as "Syncing".

### All variants

```blade
<tk:loading />
@foreach (['dots', 'bar', 'ring', 'ball', 'infinity'] as $variant)
    <tk:loading :$variant />
@endforeach
```

`variant` picks the animation: the default arc, `dots`, `bar`, `ring`, `ball` or `infinity`.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <tk:loading :$size />
@endforeach
```

`size` sets the width and height, from `xs` to `3xl`.

### Colors

```blade
<tk:loading
    variant="dots"
    class="text-green-600"
/>
<tk:loading
    variant="bar"
    class="text-amber-500"
/>
<span class="text-red-500">
    <tk:loading />
</span>
```

The spinner is drawn with the text color, so a text color class on the tag, or on a parent, changes it.

### Next to text

```blade
<div class="flex items-center gap-2">
    <tk:loading
        size="sm"
        :announce="false"
    />
    <span>Importing 1,240 customers…</span>
</div>
```

A small spinner beside a text that already says what is happening. `:announce="false"` makes it a plain image instead of a live region, so screen readers read the text once rather than also announcing "Loading...".

## Props

### `tk:loading`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | string | spinner | The animation: `dots`, `bar`, `ring`, `ball`, `infinity`, or the default spinning arc. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the width and height. |
| `label` | string | `Loading...` | The accessible name, translated. |
| `announce` | bool | `true` | Makes the spinner a polite live region (`role="status"`), so its appearance is announced. `false` makes it a plain image (`role="img"`), for spinners next to text that already says what is happening. |

## Customization

Classes and attributes go to the `<span>`. The spinner is drawn with the text color, so a text color class changes its color; a size class changes its size.

```blade
<tk:loading class="size-10 text-zinc-400" />
```

## Accessibility

The spinner has an `aria-label`. By default it is a polite live region, so screen readers announce it when it appears; with `:announce="false"` it is an image that is read only when reached.

## Behavior notes

- The animations are SVG masks over the text color: they need no JavaScript and follow dark mode with the text. The masks live in the package CSS (`resources/css/loading.css`, one rule per variant on `data-tallkit-loading`), so each spinner only carries the attribute; an app that doesn't import the package CSS shows a plain square.
- With reduced motion (`prefers-reduced-motion: reduce`) the spinner stands still on one frame of its variant and slowly fades in and out instead.

## Related

- [Button](button.md): shows this spinner by itself while its action runs.
- [Loadable](loadable.md): shows it while content loads, and an error if loading fails.
- [Skeleton](skeleton.md): gray placeholders in the shape of the content, for longer waits.
- [Progress](progress.md): a bar for a wait whose progress is known.
