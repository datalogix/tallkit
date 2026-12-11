# Spacer

An empty element that takes space in a flex row or column: without a size it grows to fill what is left, pushing the next items to the other end; with a size it is a fixed gap.

## Usage

```blade
<tk:header>
    <tk:brand />
    <tk:spacer />
    <tk:appearance.menu />
</tk:header>
```

The brand at the start of the header and the light/dark toggle pushed to the end: the spacer grows (`flex-1`) to fill the space between them.

### A fixed gap

```blade
<div class="flex items-center">
    <tk:button label="Save" />
    <tk:spacer size="lg" />
    <tk:button
        variant="ghost"
        label="Cancel"
    />
</div>
```

A square gap, 1.5rem on each side at `lg`, between the two buttons, in a row that has no `gap` of its own.

### Fixed sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <div class="flex items-center">
        <tk:badge color="blue">{{ $size }}</tk:badge>
        <tk:spacer :$size />
        <tk:badge color="blue">next</tk:badge>
    </div>
@endforeach
```

Each size is a fixed square gap, from 0.5rem at `xs` to 3rem at `3xl`.

### In a column

```blade
@foreach (['Starter' => 'For small teams.', 'Business' => 'For growing teams with more members and projects.'] as $plan => $description)
    <div
        class="flex h-48 w-56 flex-col gap-2 rounded-lg border border-zinc-200 p-4 dark:border-white/10"
        wire:key="plan-{{ $loop->index }}"
    >
        <tk:heading
            level="3"
            size="sm"
            :label="$plan"
        />
        <tk:text
            size="sm"
            variant="subtle"
            :label="$description"
        />
        <tk:spacer />
        <tk:button
            size="sm"
            label="Choose"
        />
    </div>
@endforeach
```

In a flex column the spacer grows vertically: the Choose button stays at the bottom of each card, however long its description.

### Size from state

```blade
<tk:switch
    wire:model.live="compact"
    label="Compact"
/>

<div class="flex items-center">
    <tk:button
        variant="primary"
        label="Save"
    />
    <tk:spacer :size="$compact ? 'xs' : 'xl'" />
    <tk:button
        variant="ghost"
        label="Cancel"
    />
</div>
```

```php live
public bool $compact = false;
```

`size` is a plain prop, so it can follow the component's state: turning Compact on shrinks the gap from `xl` to `xs`.

## Props

### `tk:spacer`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `size` | string | grows | A fixed square gap: `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Without it the spacer fills the remaining space. |

## Customization

Classes and attributes go to the `<div>`.

```blade
<tk:spacer class="max-sm:hidden" />
```

## Accessibility

Hidden from screen readers (`aria-hidden="true"`).

## Related

- [Separator](separator.md): a visible line between items.
- [Layout](layout.md): uses a spacer in its header.
