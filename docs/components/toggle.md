# Toggle

A button that stays pressed: bold in a text toolbar, a favorite star, a "wrap lines" option. It is a checkbox underneath, styled as a button, so it binds a bool and is sent with forms.

## Usage

```blade
<tk:toggle wire:model.live="wrap">Wrap lines</tk:toggle>
```

```php live
public bool $wrap = true;
```

A button reading "Wrap lines", with a darker background while on. Clicking it, or Space while it has focus, flips `$wrap`. While that request runs, a spinner takes the place of the icon and the toggle cannot be flipped again.

### Icon only

```blade
<tk:toggle
    name="bold"
    icon="mdi:format-bold"
    tooltip="Bold"
/>
```

A square button with the bold icon. The tooltip is also its accessible name.

### Different icon and text per state

```blade
<tk:toggle
    name="favorite"
    icon-on="mdi:star"
    icon-off="mdi:star-outline"
    label-on="Favorited"
    label-off="Favorite"
    variant="filled"
/>
```

An outlined star and "Favorite" while off; a filled star and "Favorited" while on.

### Variants and colors

```blade
<div class="flex flex-wrap items-center gap-3">
    @foreach (['outline', 'filled', 'ghost', 'subtle'] as $variant)
        <tk:toggle
            :variant="$variant === 'outline' ? null : $variant"
            icon="mdi:star"
            checked
        >
            {{ ucfirst($variant) }}
        </tk:toggle>
    @endforeach
</div>

<div class="flex flex-wrap items-center gap-3">
    @foreach (['blue', 'green', 'amber', 'red'] as $color)
        <tk:toggle
            :$color
            icon="mdi:heart"
            checked
        >
            {{ ucfirst($color) }}
        </tk:toggle>
    @endforeach
</div>
```

`variant` is `filled`, `ghost`, `subtle` or the default outline; `color` tints the pressed state.

### Sizes and disabled

```blade
@foreach (['xs', 'sm', 'md', 'lg'] as $size)
    <tk:toggle
        :$size
        icon="mdi:pin"
    >
        {{ strtoupper($size) }}
    </tk:toggle>
@endforeach

<tk:toggle
    icon="mdi:lock"
    disabled
>
    Disabled
</tk:toggle>
```

`size` scales the button from `xs` to `3xl`; `disabled` blocks it.

### With description

```blade
<div class="grid max-w-md gap-4">
    <tk:toggle
        name="compact"
        icon="mdi:view-compact"
        description="Shows more rows on the screen."
        help="Applies to every table."
    >
        Compact mode
    </tk:toggle>

    <tk:toggle
        name="notify_team"
        icon="mdi:bell"
        description="Tell the team about this change."
        align="justify-right"
    >
        Notify team
    </tk:toggle>
</div>
```

With `description` or `help`, the button sits next to the texts; `align` places it on either side.

### Toolbar from data

```blade
<div class="flex gap-1">
    @foreach (['bold' => 'mdi:format-bold', 'italic' => 'mdi:format-italic', 'underline' => 'mdi:format-underline', 'strikethrough' => 'mdi:format-strikethrough'] as $format => $icon)
        <div wire:key="format-{{ $format }}">
            <tk:toggle
                wire:model.live="formats"
                :value="$format"
                :$icon
                :tooltip="ucfirst($format)"
                variant="ghost"
            />
        </div>
    @endforeach
</div>
```

```php live
public array $formats = ['bold'];
```

Toggles bound to the same array property each add or remove their own `value`: Bold starts pressed, and pressing Italic sets `$formats` to `['bold', 'italic']`.

## Props

### `tk:toggle`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `checked` | bool | `false` | Starts on. |
| `icon` | string | `null` | An icon for both states. |
| `iconOn`, `iconOff` | string | `icon` | The icon while on, and while off. |
| `labelOn`, `labelOff` | string | `null` | The text while on, and while off. |
| `variant` | string | outline | `filled`, `ghost`, `subtle`, or the default outlined button. Named as in the [variant vocabulary](../guides/colors.md#variants). |
| `color` | string | `null` | A color name for the pressed state (`blue`...). |
| `tooltip` | string | `null` | A tooltip; with no text in the button, it is the accessible name. |
| `loading` | bool | auto | Shows a spinner and blocks the toggle while its request runs. On with `wire:model.live` or `wire:change`. |
| `loadingDelay`, `loadingMinDuration` | int \| string | `150`, `700` | As on [`tk:switch`](switch.md#props). |
| `align` | string | `left` | With `help` or `description`, where the button sits next to them, as on [`tk:checkbox`](checkbox.md#props). |

Also accepts the [field props](../guides/shared-props.md#field-props) (`name`, `value`, `size`, `help`...); `label` is the button text, not a label above it. `wire:model` and `x-model` bind a bool, or an array of `value`s when several toggles share the property.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:toggle` | default | The button content, in place of `label`. |

## Customization

Classes go to the button; other attributes to the hidden checkbox. The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `control:` | `tk:toggle` | The button. |
| `label:` | `tk:toggle` | The button text, when there is no `labelOn`/`labelOff`. |
| `icon-on:`, `icon-off:` | `tk:toggle` | The icons. |
| `label-checked:`, `label-unchecked:` | `tk:toggle` | The `labelOn` and `labelOff` texts. |
| `loading:` | `tk:toggle` | The spinner. |

```blade
<tk:toggle
    name="pin"
    icon="mdi:pin"
    tooltip="Pin"
    class="rounded-full"
    icon-on:class="text-amber-500"
/>
```

## Accessibility

A native checkbox inside the button, so screen readers announce it as checked or not checked, named by its text or tooltip ("Toggle" when it has neither); an `aria-label` given to it is translated. With `label-on`/`label-off` the state text is hidden from screen readers and the name stays its `label`, so it does not change with the state. Space flips it; it is reached with Tab. While blocked by a request it has `aria-busy` and `aria-disabled`.

## Behavior notes

- Old input from a failed submit restores the state.

## Related

- [Switch](switch.md): an on/off setting with a label beside it.
- [Checkbox](checkbox.md): a choice confirmed later with a form.
- [Button](button.md): a button that runs an action.
