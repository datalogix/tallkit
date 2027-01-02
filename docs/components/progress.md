# Progress

A progress bar with its percentage, and optionally a title and a value of your own, for a task whose progress is known: an upload, an import, the steps of a form. The value comes from the server or follows an Alpine expression as it changes.

## Usage

```blade
<tk:progress
    :value="40"
    label="Import"
/>
```

A thin rounded gray track with a dark bar filling 40% of it, and "40%" under it. Screen readers announce a progress bar named "Import" at 40.

### With a title and a value

```blade
<tk:progress
    :value="85"
    title="Hours worked this week"
    value-text="8.5 h of 10 h"
/>

<tk:progress
    :value="40"
    title="Import"
/>
```

`title` puts a row above the bar, the title at its start and the value at its end: `value-text` when given, else the percentage. A long title is cut with an ellipsis, so the value stays in the row. The title names the bar for screen readers (`aria-labelledby`), and `value-text` is announced as its value (`aria-valuetext`), here "Hours worked this week, 8.5 h of 10 h".

### Updated by Livewire

```blade
<tk:progress
    :value="$percent"
    label="Import"
    wire:poll.1s
/>
```

```php live
public int $percent = 0;

public function hydrate(): void
{
    // A real import would update it; here each poll adds 10.
    $this->percent = $this->percent >= 100 ? 0 : $this->percent + 10;
}
```

Each time `$percent` changes on the server, the bar slides to the new width and the percentage follows.

### Following an Alpine expression

```blade
<div x-data="{ done: 3, total: 8 }">
    <tk:progress
        variable="done / total * 100"
        position="right"
        color="blue"
    />
</div>
```

`variable` is a JavaScript expression evaluated in the surrounding Alpine scope, kept between 0 and 100. The bar and the percentage, here on the right of the bar, follow it as the data changes, without a server request.

### As an overlay

```blade
<div
    x-data="{ file: { progress: 40 } }"
    class="relative"
>
    <img
        src="https://picsum.photos/id/1043/600/300"
        alt=""
    />
    <tk:progress
        variable="file.progress"
        overlay="bottom"
    />
</div>
```

Here `file.progress` stands for the upload progress of the image, 0 to 100. A square-ended bar along the bottom edge of the positioned parent, over its content, with no percentage text. `top` puts it at the top edge, and `fill` fills the parent from left to right behind its content, as a light tint (the bar at 20% opacity) so the text over it stays readable.

### Colors by value

```blade
<tk:progress
    :value="$usage"
    :thresholds="[80 => 'amber', 100 => 'red']"
/>
```

```php live
public int $usage = 85;
```

A neutral bar below 80, amber from 80 and red from 100. The value is compared before it is cut to 100, so 120 is red with a full bar. With `variable`, the color follows the expression too.

### Colors

```blade
<tk:progress
    :value="30"
    color="blue"
    label="Uploads"
/>
<tk:progress
    :value="55"
    color="green"
    label="Storage"
/>
<tk:progress
    :value="80"
    color="amber"
    label="Quota"
/>
<tk:progress
    :value="95"
    color="red"
    label="Disk"
/>
<tk:progress
    :value="60"
    variant="accent"
    label="Accent"
/>
```

`color` paints the bar with a color name; `variant="accent"` uses the theme's accent color.

### Sizes and square

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl'] as $size)
    <tk:progress
        :$size
        :value="40"
        :label="'Size '.$size"
    />
@endforeach

<tk:progress
    square
    size="xl"
    color="green"
    :value="80"
    label="Square"
/>
```

`size` sets the bar height and the text size, from `xs` to `3xl`; `square` gives the bar square ends.

### Percentage position

```blade
@foreach (['top', 'bottom', 'left', 'right', 'none'] as $position)
    <tk:progress
        :$position
        :value="65"
        :label="'Position '.$position"
    />
@endforeach
```

`position` puts the percentage under the bar (the default), above it, on its left or right, or hides it with `none`.

### Overlay edges

```blade
<div class="relative flex h-24 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 text-sm dark:border-white/10">
    Top
    <tk:progress
        :value="40"
        overlay="top"
    />
</div>

<div class="relative flex h-24 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 text-sm dark:border-white/10">
    Bottom
    <tk:progress
        :value="70"
        overlay="bottom"
        color="green"
    />
</div>

<div class="relative flex h-24 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 text-sm dark:border-white/10">
    <tk:progress
        :value="55"
        overlay="fill"
        color="blue"
    />
    <span class="relative">Fill</span>
</div>
```

Three boxes, each with a positioned parent: a square bar along the top edge, one along the bottom edge, and one filling the box behind its text, which needs its own `relative` to stay above the bar.

### Indeterminate

```blade
<tk:progress
    indeterminate
    title="Preparing the export"
/>
```

A titled bar whose segment sweeps across the track over and over, with no percentage: for a task whose length isn't known yet. A `value-text` ("Waiting for the server") still shows and is announced.

## Props

### `tk:progress`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | int \| float | `0` | The percentage, from 0 to 100. |
| `variable` | string | `null` | An Alpine expression for the percentage, followed as it changes. Takes the place of `value`. |
| `label` | string \| false | `Progress` | The accessible name, translated. `false` hides the bar from screen readers, for a decorative bar. Not needed with `title`, which names the bar; a `label` given with it takes its place. |
| `title` | string \| slot | `null` | A visible title above the bar, translated, at the start of a row that also holds the value. Not shown in overlays. |
| `value-text` | string | `null` | A text shown in place of the percentage (`8.5 h of 10 h`) and announced as the value (`aria-valuetext`). It does not follow `variable`. |
| `position` | string | `bottom` | Where the percentage goes: `bottom`, `top`, `left`, `right`, or `none` to hide it. With `title` and no `position`, it goes at the end of the title row. |
| `color` | string | neutral | A palette for the bar: a color name (`blue`, `green`...), `accent` or `inverse`. |
| `variant` | string | `null` | `accent` paints the bar in the accent color, as `color="accent"`; kept as its alias. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the bar height and the text size. |
| `square` | bool | `false` | Square ends instead of rounded ones. |
| `thresholds` | array | `null` | `limit => color`: the bar takes the color of the highest limit the value reaches (`[80 => 'amber', 100 => 'red']`). Below the first limit it keeps `color` or `variant`. |
| `overlay` | string | `null` | `top`, `bottom` or `fill`: lays the bar over its positioned parent, square, without text, and decorative unless a `label` is given. |
| `indeterminate` | bool | `false` | The amount isn't known: a segment sweeps across the track, no percentage shows and `aria-valuenow` is left out. `value` and `variable` are ignored. |

## Customization

Classes and attributes on the tag go to the track. To reach the other parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:progress` | The element holding the track and the percentage. |
| `bar:` | `tk:progress` | The filled bar (`bar:class="bg-green-500"`). |
| `percent:` | `tk:progress` | The percentage text, or the `value-text`. |
| `row:` | `tk:progress` | The row above the bar holding the title and the value. |
| `title:` | `tk:progress` | The title (`title:id` sets the id the bar is labelled by). |

```blade
<tk:progress
    :value="72"
    size="lg"
    class="bg-zinc-100 dark:bg-zinc-700"
    bar:class="bg-linear-to-r from-blue-500 to-green-500"
    percent:class="font-semibold"
/>
```

## Accessibility

A `role="progressbar"` with `aria-valuemin="0"`, `aria-valuemax="100"`, `aria-valuenow` kept up to date and an `aria-label`, or an `aria-labelledby` pointing at the visible `title`. `value-text` becomes `aria-valuetext`, read in place of the percentage. An `indeterminate` bar has no `aria-valuenow`, which tells screen readers the amount isn't known. With `label` set to `false` (and in overlays without a label) it is hidden from screen readers, so describe the progress in text nearby when it matters.

## Behavior notes

- The bar animates when it grows. With `variable` it jumps when it goes back, so a restarted task does not slide backwards; a `value` updated by Livewire slides both ways. It does not animate at all when the user prefers reduced motion.
- The indeterminate segment runs from the start side, right to left in right-to-left pages. With reduced motion it fills the track and pulses in place instead; in forced colors mode it is painted in the system highlight color, as the regular bar.
- With `value` the bar is plain HTML rendered by the server, with no Alpine component.
- Values below 0 or above 100 are clamped, and the percentage is rounded: `:value="33.333"` shows "33%".
- `value-text` is static: with `variable` the bar and `aria-valuenow` follow the expression, but the text stays as rendered. Without `value-text`, the percentage follows it.
- `title` used to reach the track as the HTML `title` attribute (a tooltip); it is now the visible title. For a tooltip, write `container:title`, which puts it on the element around the bar.
- `variable` is evaluated on the bar, where TALLKit adds one name of its own, `paint`: an expression that uses a `paint` of yours reads TALLKit's instead.

## Related

- [Loading](loading.md): a spinner, for a wait whose progress is unknown.
- [Skeleton](skeleton.md): placeholders for content that is loading.
- [Alert](alert.md): shows a progress bar for its timer.
