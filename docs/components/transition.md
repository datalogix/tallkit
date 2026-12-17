# Transition

A `<div>` with ready-made Alpine enter and leave transitions, for content shown with `x-show`: fade, zoom, slide in any direction. The popovers, menus, dropdowns and toasts use it for their animation.

## Usage

```blade
<div x-data="{ open: false }">
    <tk:button
        x-on:click="open = !open"
        label="Details"
    />

    <tk:transition
        animation="fade"
        x-show="open"
    >
        <p>More information.</p>
    </tk:transition>
</div>
```

The paragraph fades in over half a second when the button is clicked, and fades out faster when it is clicked again.

### Default animation

```blade
<div
    x-data="{ open: true }"
    class="grid h-28 content-start justify-items-start gap-4"
>
    <tk:button
        x-on:click="open = !open"
        label="Toggle"
    />

    <tk:transition
        x-show="open"
        class="rounded-lg border border-zinc-200 px-4 py-3 dark:border-white/10"
    >
        <tk:text label="More information." />
    </tk:transition>
</div>
```

Without `animation`, the content fades in while growing from 95% of its size (150ms, `ease-out`), and fades out the same way, faster (100ms), when hidden. Only `opacity` and `scale` are animated, so a change of size or position while it runs is not.

### Animations

```blade
<div
    x-data="{ open: true }"
    class="grid gap-4"
>
    <div>
        <tk:button
            x-on:click="open = !open"
            icon="mdi:play"
            label="Play all"
        />
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (['fade', 'zoom', 'slide-up', 'slide-down', 'slide-left', 'slide-right', 'slide-up-full', 'none'] as $animation)
            <div class="h-14">
                <tk:transition
                    :$animation
                    x-show="open"
                    class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-white/10"
                >
                    {{ $animation }}
                </tk:transition>
            </div>
        @endforeach
    </div>
</div>
```

`animation` picks the effect: `fade`, `zoom`, `slide-up`, `slide-down`, `slide-left`, `slide-right`, the same with `-full` for the whole height or width, or `none`.

### Slide from the position

```blade
<div
    x-data="{ open: true }"
    class="grid gap-4"
>
    <div>
        <tk:button
            x-on:click="open = !open"
            icon="mdi:play"
            label="Play"
        />
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (['top', 'bottom', 'left', 'right'] as $position)
            <div
                class="group h-14"
                data-position="{{ $position }}"
            >
                <tk:transition
                    animation="slide"
                    x-show="open"
                    class="rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-white/10"
                >
                    {{ $position }}
                </tk:transition>
            </div>
        @endforeach
    </div>
</div>
```

`slide` comes from the side given by the `data-position` of an ancestor with the `group` class, as the popovers and toasts use it.

### Bound to Livewire

```blade
<tk:switch
    wire:model.live="showDetails"
    label="Show order details"
/>

<div class="h-24">
    <tk:transition
        animation="fade"
        x-show="$wire.showDetails"
        class="rounded-lg border border-zinc-200 p-4 dark:border-white/10"
    >
        <tk:text
            size="sm"
            label="Order #1042 · 3 items · $ 164.40"
        />
    </tk:transition>
</div>
```

```php live
public bool $showDetails = false;
```

`x-show` can read a Livewire property through `$wire`, so the server state drives the transition: turning the switch on fades the order details in.

### Sliding

```blade
<div x-data="{ open: false }">
    <tk:button
        x-on:click="open = !open"
        label="Toggle the warning"
    />

    <tk:transition
        animation="slide-down"
        x-show="open"
        class="fixed inset-x-0 top-0 z-50 bg-white dark:bg-zinc-900"
    >
        <tk:alert
            message="Connection lost."
            type="warning"
        />
    </tk:transition>
</div>
```

The alert slides down a short distance, half its height, as it fades in, and back up when it leaves; `slide-down-full` brings it from fully above its place. Fixed to the top of the window, with `z-50` and a background, it covers a sticky header while shown.

## Props

### `tk:transition`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `animation` | string | scale | `fade`; `zoom`; `slide`, which comes from the side given by the `data-position` of an ancestor `group`; `slide-up`, `slide-down`, `slide-left`, `slide-right` (a short distance) and the same with `-full` (the whole height or width); `none` for no transition. By default it fades in with a small scale (from 95%, 150ms, `ease-out`, on `opacity` and `scale` only). |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:transition` | default | The content. |

## Customization

Classes and attributes, `x-show` included, go to the `<div>`.

## Accessibility

Only the appearance changes; showing and hiding is up to `x-show`. Tailwind's `motion-reduce:` variants are not added, so for large movements consider `animation="fade"` for users who prefer reduced motion.

## Related

- [Popover](popover.md), [Menu](menu.md), [Dropdown](dropdown.md): take an `animation` passed to this tag.
