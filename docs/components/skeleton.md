# Skeleton

Gray placeholders in the shape of content that is still loading: lines of text, boxes, avatars. They hold the layout while data arrives, so the page does not jump, and screen readers read them as a single "Loading...".

```
tk:skeleton.group
├── tk:skeleton.line
├── tk:skeleton.circle
├── tk:skeleton.box
└── tk:skeleton
```

## Usage

```blade
<tk:skeleton.group animate="shimmer">
    <div class="flex items-center gap-3">
        <tk:skeleton.circle />
        <div class="flex-1">
            <tk:skeleton.line class="w-1/3" />
            <tk:skeleton.line class="w-2/3" />
        </div>
    </div>
    <tk:skeleton.box class="h-32 w-full" />
</tk:skeleton.group>
```

A round placeholder next to two lines of different widths, and a large box under them, all light gray with a light band sweeping across. Screen readers read a single "Loading..." for the whole group instead of the shapes.

### While Livewire loads

```blade
<form wire:submit="search">
    <tk:input
        wire:model="query"
        placeholder="Search customers"
        icon="mdi:magnify"
    />
</form>

<div
    wire:loading.remove
    wire:target="search"
>
    @foreach ($results as $result)
        <p wire:key="result-{{ $result }}">{{ $result }}</p>
    @endforeach
</div>

<tk:skeleton.group
    wire:loading.flex
    wire:target="search"
    animate="pulse"
>
    @foreach (range(1, 3) as $i)
        <tk:skeleton.line />
    @endforeach
</tk:skeleton.group>
```

```php live
public string $query = '';

public array $results = ['Ana Souza', 'Bruno Reis', 'Caio Lima', 'Davi Luz'];

public function search(): void
{
    usleep(800000); // A slow search on a remote index.

    $this->results = array_values(array_filter(
        ['Ana Souza', 'Bruno Reis', 'Caio Lima', 'Davi Luz'],
        fn (string $name) => str_contains(strtolower($name), strtolower($this->query)),
    ));
}
```

Pressing Enter in the field runs `search`, which fills `$results`. Three pulsing lines take the place of the results while it runs.

### Lazy components

```php
public function placeholder()
{
    return <<<'HTML'
        <tk:skeleton.group animate="shimmer">
            <tk:skeleton.box class="h-48" />
        </tk:skeleton.group>
    HTML;
}
```

The placeholder a lazy Livewire component shows until it loads: a block as wide as the component and 12rem tall.

### Shapes

```blade
<tk:skeleton.circle size="sm" />
<tk:skeleton.circle />
<tk:skeleton.circle size="lg" />
<tk:skeleton.box size="sm" />
<tk:skeleton.box size="md" />
<tk:skeleton.box size="lg" />
<tk:skeleton.box />
<tk:skeleton class="h-4 w-24" />
```

`line`, `circle` and `box` take a `size`; a `box` without one is a full-width block as tall as the `md` square, which a height class (`class="h-48"`) resizes. The bare `tk:skeleton` is sized with classes.

### Animations

```blade
<div class="grid gap-6 sm:grid-cols-2">
    <tk:skeleton.group animate="shimmer">
        <tk:skeleton.line class="w-1/3" />
        <tk:skeleton.line />
        <tk:skeleton.line class="w-2/3" />
    </tk:skeleton.group>

    <tk:skeleton.group animate="pulse">
        <tk:skeleton.line class="w-1/3" />
        <tk:skeleton.line />
        <tk:skeleton.line class="w-2/3" />
    </tk:skeleton.group>
</div>
```

`shimmer` sweeps a light band across the shapes and `pulse` fades them in and out. The shapes inside the group inherit it.

### Group size

```blade
<div class="grid gap-6 sm:grid-cols-3">
    @foreach (['sm', 'md', 'lg'] as $size)
        <tk:skeleton.group :$size>
            <tk:skeleton.line />
            <tk:skeleton.line />
            <tk:skeleton.line />
        </tk:skeleton.group>
    @endforeach
</div>
```

`size` on the group sets the gap between the placeholders.

## Props

### `tk:skeleton.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `animate` | string | `null` | `shimmer` (a light band sweeping across) or `pulse` (fading in and out). Inherited by the placeholders inside. Without it they are still. |
| `size` | string | `md` | Sets the gap between the placeholders. |

### `tk:skeleton.line`, `tk:skeleton.circle` and `tk:skeleton.box`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `size` | string | `md` | A line is a thin bar standing for a line of text of that size (0.75rem tall at `md`); a circle, the width and height of an avatar of that size. A box with a `size` is a square of that avatar size; without one it fills the width of its container, 2.25rem tall. |

### `tk:skeleton`

The bare placeholder they are built on: full width, rounded, gray. Takes `animate`, inherited from the group; set its size with classes.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:skeleton.group` | default | The placeholders, laid out as you need. |
| `tk:skeleton*` | default | Content inside the placeholder, rarely needed. |

## Customization

Classes and attributes go to the placeholder element; width, height and rounding classes on the tag replace the defaults.

```blade
<tk:skeleton.box class="h-40 w-full rounded-xl" />
<tk:skeleton class="h-4 w-24" />
```

## Accessibility

The group is a `role="status"` region with a visually hidden "Loading..." (translated), and every placeholder is `aria-hidden`, so screen readers hear one message instead of empty shapes. The animations stop when the user prefers reduced motion.

## Related

- [Loading](loading.md): a spinner, for a short wait or a small area.
- [Loadable](loadable.md): shows a loading state while content loads in the browser; its `loading` slot can hold a skeleton.
- [Progress](progress.md): for a wait whose progress is known.
