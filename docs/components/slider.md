# Slider

A range input for picking a number by dragging: volume, a price limit, a rating. It has the field layout (label, help, error), a filled track up to the thumb, the current value next to the label, and optional tick marks that can be clicked.

```
tk:slider
└── tk:slider.tick ...
```

## Usage

```blade
<tk:slider
    wire:model.live="volume"
    label="Volume"
    min="0"
    max="100"
    step="10"
    show-value
/>
```

```php live
public int $volume = 30;
```

A "Volume" label with "30" at its end, over a track filled up to the thumb at 30%. Dragging the thumb, or the arrow keys, moves it in steps of 10; the number and the fill follow, and `$volume` receives the value.

### Tick marks

```blade
<tk:slider
    name="size"
    min="0"
    max="4"
    step="1"
    :ticks="[
        ['label' => 'XS', 'value' => 0],
        ['label' => 'S', 'value' => 1],
        ['label' => 'M', 'value' => 2],
        ['label' => 'L', 'value' => 3],
        ['label' => 'XL', 'value' => 4],
    ]"
/>
```

The five labels spread under the track; clicking one moves the thumb to its value. Each tick sits at its value along the track (`:ticks="[0, 10, 100]"` puts the 10 near the start); when any tick has no number (no `value` and a label that is not a number), all of them are spread evenly. `:ticks="[0, 50, 100]"` shows the numbers themselves, and a tick without a label is drawn as a small mark.

### Icons around the track

```blade
<tk:slider
    name="brightness"
    icon="mdi:brightness-5"
    icon-trailing="mdi:brightness-7"
/>
```

A dim sun before the track and a bright one after it.

### Colors, sizes and states

```blade
<tk:slider
    wire:model="levels.red"
    label="Red"
    color="red"
    size="sm"
/>
<tk:slider
    wire:model="levels.green"
    label="Green"
    color="green"
/>
<tk:slider
    wire:model="levels.blue"
    label="Blue"
    color="blue"
    size="lg"
/>
<tk:slider
    wire:model="levels.blue"
    label="Locked"
    readonly
    show-value
/>
<tk:slider
    name="disabled_level"
    label="Disabled"
    disabled
/>
```

```php live
public array $levels = ['red' => 80, 'green' => 50, 'blue' => 30];
```

`color` fills the track and `size` scales it. The "Locked" slider shows the blue level but its thumb doesn't move (`readonly`); the disabled one is dimmed and ignores the pointer and the keys.

### Price filter

```blade
<tk:slider
    wire:model.live="maxPrice"
    label="Max price"
    min="0"
    max="1000"
    step="50"
    show-value
    :ticks="[0, 250, 500, 750, 1000]"
    icon="mdi:currency-usd"
/>
<span class="text-sm text-zinc-500">
    Showing products up to <strong class="text-zinc-900 dark:text-white">${{ number_format($maxPrice) }}</strong>
</span>
```

```php live
public int $maxPrice = 250;
```

A slider driving a filter: the label shows the limit, the ticks mark every 250, and the line below follows `$maxPrice` as the thumb moves.

### Ticks written by hand

```blade
<tk:slider
    wire:model.live="rating"
    label="Rating"
    min="1"
    max="5"
    step="1"
    show-value
    color="amber"
>
    @foreach (range(1, 5) as $stars)
        <tk:slider.tick :value="$stars">
            <tk:icon
                name="mdi:star"
                class="size-4 text-amber-400"
            />
        </tk:slider.tick>
    @endforeach
</tk:slider>
```

```php live
public int $rating = 4;
```

`tk:slider.tick` tags in the slot take a `value` and any content: here a star under each step of the rating, which moves the thumb when clicked.

## Props

### `tk:slider`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `showValue` | bool | `false` | Shows the current value at the end of the label line. |
| `ticks` | array | `null` | Marks under the track: numbers, or arrays of `tk:slider.tick` props (`label`, `value`). |

`min`, `max` and `step` are the native attributes (`0`, `100` and `1` by default). Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `help`, `value`, `size`, `color`...) and the [field control props](../guides/shared-props.md#field-control-props) (`icon`, `iconTrailing`, `prepend`, `append`). `prefix` and `suffix` are not shown. `color` also fills the track (`accent`, `inverse` or a palette color). `wire:model` and `x-model` bind the number.

### `tk:slider.tick`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | number | from the label | The value the thumb moves to when the tick is clicked. Without it, the label is read as a number. |
| `label` | string \| slot | `null` | The text under the track. Without it, a small mark. |
| `size` | string | `md` | The text size. The slider passes its own to the ticks from `ticks`; a tick written by hand takes it here. |

Also accepts the [element props](../guides/shared-props.md#element-props).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:slider` | default | `tk:slider.tick` elements, after those from `ticks`. |
| `tk:slider.tick` | default | The tick content, in place of `label`. |

## Customization

Classes on the tag go to the box around the track and its icons (a class alone is enough to render that box), never to the `<input type="range">`; other attributes go to the input. Besides the prefixes of the field props:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `slider:` | `tk:slider` | The element around the track and the ticks. |
| `ticks:`, `tick:` | `tk:slider` | The row of ticks; each tick from `ticks`. |
| `value:` | `tk:slider` | The value shown with `showValue`. |

```blade
<tk:slider
    name="volume"
    color="blue"
    value:class="font-semibold"
    ticks:class="px-1"
/>
```

## Accessibility

A native `<input type="range">` with its label, so screen readers announce the value and keyboard users move it with the arrow keys, Home, End, Page Up and Page Down. The value shown next to the label is hidden from screen readers, which already announce it. `readonly` blocks the keys and the pointer and sets `aria-readonly`. When the value matches a tick with a label, that label is its `aria-valuetext` ("M" instead of "2").

## Behavior notes

- The fill and the shown value follow the input as it is dragged, when a Livewire update changes the bound property, and when the form is reset.
- Inside a Livewire component, `value` is ignored: the bound property is the value.

## Related

- [Input](input.md): `type="range"` renders this tag.
- [Money](money.md), [Input](input.md): typing an exact number.
- [Progress](progress.md): a bar showing a value, not changed by the user.
