# Timeline

A vertical list of events in order, each with a marker on a line that joins them: an order's history, an activity feed, the steps a request went through. Renders an `<ol>`.

```
tk:timeline
└── tk:timeline.item ...
```

## Usage

```blade
<tk:timeline
    :items="[
        ['title' => 'Order placed', 'time' => $order->created_at, 'icon' => 'mdi:check', 'color' => 'green'],
        ['title' => 'Payment approved', 'description' => 'Pix', 'time' => $order->paid_at],
        ['title' => 'Shipped', 'color' => 'blue'],
    ]"
/>
```

```php live
public function with(): array
{
    return [
        'order' => (object) [
            'created_at' => now()->subDays(2),
            'paid_at' => now()->subDay(),
        ],
    ];
}
```

Three events from top to bottom. The first has a check in a light green circle, the others a small dot, gray and blue. Each shows its title, the time as "2 days ago" (the full date in its tooltip) and the description in muted text, and a thin line joins the markers down to the last one.

### From a collection

```blade
<tk:timeline>
    @foreach ($activities as $activity)
        <tk:timeline.item
            :title="$activity->description"
            :time="$activity->created_at"
            :icon="$activity->icon"
            wire:key="activity-{{ $activity->id }}"
        >
            <tk:text size="sm">{{ $activity->causer?->name }}</tk:text>
        </tk:timeline.item>
    @endforeach
</tk:timeline>
```

```php live
public function with(): array
{
    return [
        'activities' => collect([
            ['id' => 1, 'description' => 'Created the project', 'created_at' => now()->subDays(3), 'icon' => 'mdi:folder-plus-outline', 'causer' => (object) ['name' => 'Ana Souza']],
            ['id' => 2, 'description' => 'Invited Bruno Reis', 'created_at' => now()->subDay(), 'icon' => 'mdi:account-plus-outline', 'causer' => (object) ['name' => 'Ana Souza']],
            ['id' => 3, 'description' => 'Archived old tasks', 'created_at' => now()->subHours(2), 'icon' => 'mdi:archive-outline', 'causer' => null],
        ])->map(fn (array $activity) => (object) $activity),
    ];
}
```

Items written by hand; the slot of each goes under its texts, here the name of who did it.

### Icon slot

```blade
<tk:timeline>
    <tk:timeline.item
        title="Comment added"
        :time="now()->subHours(3)"
        icon="mdi:comment-outline"
    >
        <tk:text
            size="sm"
            variant="subtle"
        >
            "Looks good, approved."
        </tk:text>
    </tk:timeline.item>
    <tk:timeline.item
        title="Milestone reached"
        :time="now()->subHour()"
    >
        <x-slot:icon><span>🎉</span></x-slot:icon>
    </tk:timeline.item>
</tk:timeline>
```

An `icon` slot takes any content in place of the icon in the marker, here an emoji.

### Sizes

```blade
<tk:timeline
    size="sm"
    :items="[
        ['title' => 'Created', 'icon' => 'mdi:plus'],
        ['title' => 'Updated'],
    ]"
/>
<tk:timeline
    size="lg"
    :items="[
        ['title' => 'Created', 'icon' => 'mdi:plus'],
        ['title' => 'Updated'],
    ]"
/>
```

`size` sets the text, the markers and the spacing: the first timeline is smaller and tighter, the second larger.

## Props

### `tk:timeline`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array \| Collection | `null` | The events, each an array of `tk:timeline.item` props, or a string used as its title. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the text, the markers and the spacing; inherited by the items. |

### `tk:timeline.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `null` | The title, translated. |
| `description` | string \| slot | `null` | Muted text under the title and time, translated. |
| `time` | string \| DateTimeInterface \| int | `null` | When it happened, shown as a relative time with the full date in a tooltip ([Time](time.md)). |
| `icon` | string \| slot | `null` | An icon in a round marker. Without one, the marker is a small dot. |
| `color` | string | gray | A color name for the marker (`green`, `red`, `blue`...). |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:timeline` | default | `tk:timeline.item` elements, before those from `items`. |
| `tk:timeline.item` | default | Content under the texts. |

## Customization

Classes and attributes on `tk:timeline` go to the `<ol>`, and on `tk:timeline.item` to its `<li>`. The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `item:` | `tk:timeline` | Each item from `items`. |
| `marker:` | `tk:timeline.item` | The dot or the icon circle. |
| `title:` | `tk:timeline.item` | The title. |
| `time:` | `tk:timeline.item` | The line holding the time. |
| `description:` | `tk:timeline.item` | The description. |

```blade
<tk:timeline
    size="sm"
    :items="$events"
    item:title:class="uppercase tracking-wide"
/>
```

## Accessibility

An ordered list, so screen readers announce the number of events and read them in order. The markers and the line are hidden from them; the time is a `<time>` element with its machine-readable date.

## Behavior notes

- The line under the last item is left out, and so is the space after it.
- The items from `items` have a `wire:key` from their position.

## Related

- [Stepper](stepper.md): steps the user goes through, with the current one marked.
- [List](list.md): a plain bulleted or numbered list.
- [Notification](notification.md): a list of notifications the user can read and dismiss.
