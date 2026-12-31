# Separator

A thin line between blocks of content, horizontal or vertical, optionally with a label in the middle such as "or".

## Usage

```blade
<tk:separator />
```

A 1px gray line across the full width, announced to screen readers as a separator.

### With a label

```blade
<tk:button label="Sign in with Google" />
<tk:separator label="or" />
<tk:button label="Sign in with email" />
```

Two lines with "or" between them, centered, in muted semibold text. The label is translated; the slot can be used instead for any markup.

### Label at the start

```blade
<tk:separator
    label="Personal details"
    align="start"
/>
```

`align="start"` puts the label at the start with the line after it, as a section title; `align="end"` puts it at the end. In a vertical separator they mean the top and the bottom.

### Vertical

```blade
<div class="flex h-6 items-center gap-4">
    <tk:link
        href="/docs"
        label="Docs"
    />
    <tk:separator vertical />
    <tk:link
        href="/blog"
        label="Blog"
    />
</div>
```

A 1px line as tall as the row, between the two links, with `aria-orientation="vertical"`.

### Slot content

```blade
<tk:separator>
    <tk:icon
        name="mdi:star-four-points"
        class="size-4 text-zinc-400"
    />
</tk:separator>
<tk:separator>
    Continue with <strong class="ms-1">Acme ID</strong>
</tk:separator>
```

The slot takes the place of `label`, for an icon or any markup in the middle of the line.

### Vertical with a label

```blade
<div class="flex h-24 items-center gap-4">
    <tk:text label="Monthly" />
    <tk:separator
        vertical
        label="or"
    />
    <tk:text label="Yearly" />
</div>
```

A label works on a vertical line too: two lines with the text between them, one above the other.

### Rendering from data

```blade
@foreach ($groups as $day => $events)
    <tk:separator
        :label="$day"
        wire:key="separator-{{ $loop->index }}"
    />

    @foreach ($events as $event)
        <tk:text
            size="sm"
            icon="mdi:circle-small"
            :label="$event"
        />
    @endforeach
@endforeach
```

```php live
public array $groups = [
    'Today' => ['Invoice INV-1042 paid', 'New customer: Ana Souza'],
    'Yesterday' => ['Order #981 shipped'],
    'Last week' => ['Plan changed to Business', 'Two-factor authentication enabled'],
];
```

A labelled separator between each day of an activity feed.

## Props

### `tk:separator`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | Text on the line, in the middle unless `align` says otherwise, translated. The default slot takes its place. |
| `vertical` | bool | `false` | A vertical line, as tall as its container. |
| `align` | string | `center` | Where the label sits: `start` drops the line before it and `end` the line after it, as a section title. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:separator` | default | The content in the middle of the line, in place of `label`. |

## Customization

Classes and attributes go to the line. With a label, classes go to both halves and the other attributes (`id`, `wire:key`, `aria-*`...) to the separator around them. The label takes a prefix:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `content:` | `tk:separator` | The label in the middle (`content:class="mx-2 text-xs uppercase"`). |

```blade
<tk:separator
    label="or"
    class="bg-zinc-300"
    content:class="mx-3 text-xs uppercase"
/>
```

## Accessibility

`role="separator"`, with `aria-orientation="vertical"` when vertical. The label is text inside the separator: Chrome exposes it, but ARIA treats a separator's children as presentational, so some screen readers announce only "separator". Don't put information only in the label. In forced colors mode (Windows high contrast) the line is drawn in the system text color, since a background alone would vanish.

## Related

- [Menu](menu.md): `tk:menu.separator`, the line between menu items.
- [Section](section.md): draws a separator under its header.
