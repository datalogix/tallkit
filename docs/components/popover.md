# Popover

A floating panel with any content, opened from a trigger by a [`tk:dropdown`](dropdown.md) or a [`tk:context`](context.md): a filter form, a color palette, a short preview. It is the panel behind [`tk:menu`](menu.md); use `tk:menu` for a list of actions and `tk:popover` for everything else.

## Usage

```blade
<tk:dropdown align="end">
    <tk:button
        icon="mdi:filter"
        label="Filters"
    />

    <tk:popover
        keep-open
        class="w-72 space-y-4 p-4"
    >
        <tk:checkbox
            wire:model.live="onlyActive"
            label="Only active"
        />
        <tk:select
            wire:model.live="sort"
            label="Sort by"
            :options="['name' => 'Name', 'date' => 'Date']"
        />
    </tk:popover>
</tk:dropdown>
```

```php live
public bool $onlyActive = false;

public string $sort = 'name';
```

A white panel with a border, rounded corners and a shadow, opened under the button and aligned to its end. It grows from the corner nearest the button. With `keep-open` it stays open while the user works inside it; a click outside or Escape closes it.

### Without `keep-open`

```blade
<tk:dropdown>
    <tk:button label="Share" />

    <tk:popover class="flex gap-1 p-2">
        <tk:button
            icon="mdi:email"
            tooltip="Email"
            wire:click="share('email')"
        />
        <tk:button
            icon="mdi:link"
            tooltip="Copy link"
            wire:click="share('link')"
        />
    </tk:popover>
</tk:dropdown>
```

```php live
public ?string $sharedVia = null;

public function share(string $channel): void
{
    $this->sharedVia = $channel;
}
```

A row of buttons; any click inside, as on one of them, runs it and closes the panel, as a menu would.

### A color palette

```blade
<tk:dropdown>
    <tk:button
        variant="outline"
        icon="mdi:palette"
        :label="ucfirst($label)"
    />

    <tk:popover class="grid grid-cols-4 gap-2 p-3">
        @foreach (['red' => 'bg-red-500', 'orange' => 'bg-orange-500', 'amber' => 'bg-amber-500', 'green' => 'bg-green-500', 'teal' => 'bg-teal-500', 'sky' => 'bg-sky-500', 'blue' => 'bg-blue-500', 'violet' => 'bg-violet-500'] as $color => $swatch)
            <button
                type="button"
                wire:key="swatch-{{ $color }}"
                wire:click="$set('label', '{{ $color }}')"
                aria-label="{{ ucfirst($color) }}"
                @class(['size-8 rounded-full ring-offset-2 dark:ring-offset-zinc-800', $swatch, 'ring-2 ring-zinc-900 dark:ring-white' => $label === $color])
            ></button>
        @endforeach
    </tk:popover>
</tk:dropdown>
```

```php live
public string $label = 'blue';
```

A panel built from data: a grid of round swatches, the current color ringed. Each swatch sets `$label`, and the click closes the panel.

### Position

```blade
@foreach (['top', 'bottom', 'left', 'right'] as $position)
    <tk:dropdown :$position>
        <tk:button
            variant="outline"
            :label="ucfirst($position)"
        />

        <tk:popover class="p-3 text-sm">Opens to the {{ $position }}.</tk:popover>
    </tk:dropdown>
@endforeach
```

Four buttons, each opening its panel on the side it names. `position` and `align` are set on the `tk:dropdown` around the popover.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl'] as $size)
    <tk:dropdown>
        <tk:button
            variant="outline"
            :label="'Size '.$size"
        />

        <tk:popover :$size>The weekly report is ready.</tk:popover>
    </tk:dropdown>
@endforeach
```

`size` sets the font size, padding, minimum width and maximum height of the panel, from `xs` to `3xl`.

## Props

### `tk:popover`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `keepOpen` | bool | `false` | Keeps the panel open on clicks inside it. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font size, padding, minimum width and maximum height. |
| `animation` | string | scale | How the panel appears. See [Dropdown](dropdown.md#props), which passes it down. |

`position` and `align` are set on the `tk:dropdown` around it.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:popover` | default | The panel content. |

## Customization

Classes and attributes on the tag go to the visible panel. The outer element, in the browser's top layer, takes the `container:` prefix.

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:popover` | The `popover` element that holds the panel. |

```blade
<tk:popover
    class="max-h-none w-96 p-0"
    container:id="filters-panel"
>
    <tk:checkbox
        name="in_stock"
        label="In stock"
    />
</tk:popover>
```

The panel scrolls when its content is taller than the maximum height for its `size`; `max-h-*` on the tag changes it.

## Accessibility

A native `popover` element: the trigger gets `aria-controls` and `aria-expanded` from the dropdown, plus `aria-haspopup` when the panel holds a menu, listbox or dialog. Opened by a click or the keyboard, the focus moves into the panel, to the first option, item or tab it finds, or to the panel itself; a menu opened by a mouse click, or a text field used as the trigger, keeps the focus on the trigger. Escape closes it and returns the focus to the trigger, and Tab out of it closes it too. An `aria-label` given to the panel is translated: pass the key, `aria-label="Colors"`, not `:aria-label="__('Colors')"`.

## Behavior notes

- The panel is in the browser's top layer, so `overflow: hidden` and `z-index` of its parents do not clip or cover it, and it follows the trigger on scroll and resize, flipping to the other side when there is no room.
- On opening, the panel stays hidden until it is placed next to the trigger, so it never shows at the corner of the page first.
- `data-keep-open` on one element inside the panel keeps it open for clicks on that element only.
- The panel has `wire:ignore.self`: a Livewire update keeps it open.
- A panel inside a `tk:modal` closes when the modal closes, also when the modal is closed by code.

## Related

- [Dropdown](dropdown.md): opens the panel from a trigger.
- [Menu](menu.md): a list of actions in the same panel.
- [Context](context.md): opens it with a right-click.
- [Modal](modal.md): a dialog that covers the page, for longer tasks.
