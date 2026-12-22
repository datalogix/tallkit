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

### People and older events

```blade
<tk:timeline max="2">
    @foreach ($events as $event)
        <tk:timeline.item
            wire:key="event-{{ $event['id'] }}"
            :author="$event['author']"
            :meta="$event['role']"
            :title="$event['action']"
            :time="$event['time']"
            :avatar="$event['avatar']"
        />
    @endforeach
</tk:timeline>
```

```php live
public function with(): array
{
    return [
        'events' => [
            ['id' => 4, 'author' => 'Ana Souza', 'role' => 'team', 'action' => 'moved it to Review', 'time' => now()->subHour(), 'avatar' => 'https://i.pravatar.cc/80?img=5'],
            ['id' => 3, 'author' => 'Bruno Reis', 'role' => 'client', 'action' => 'commented', 'time' => now()->subHours(5), 'avatar' => 'https://i.pravatar.cc/80?img=12'],
            ['id' => 2, 'author' => 'Ana Souza', 'role' => 'team', 'action' => 'took the task', 'time' => now()->subDay(), 'avatar' => 'https://i.pravatar.cc/80?img=5'],
            ['id' => 1, 'author' => 'Bruno Reis', 'role' => 'client', 'action' => 'opened the request', 'time' => now()->subDays(2), 'avatar' => 'https://i.pravatar.cc/80?img=12'],
        ],
    ];
}
```

Each event shows the person's photo in place of the marker, then "**Ana Souza** · team moved it to Review", with the name in bold and the rest muted, and the time under it. `max="2"` shows the two newest events and a "Show 2 more" button under the list. A click reveals the other two, moves the focus to the first of them and removes the button.

### Cards

```blade
<tk:timeline variant="card">
    <tk:timeline.item
        title="Deploy finished"
        time="2026-01-12 14:30"
        icon="mdi:rocket-launch"
        color="green"
        description="Version 2.4.0 is live on production."
    />
    <tk:timeline.item
        title="Tests passed"
        time="2026-01-12 14:10"
        icon="mdi:check"
    >
        <tk:status
            variant="outline"
            value="1284"
            title="Tests"
        />
    </tk:timeline.item>
</tk:timeline>
```

`variant="card"` puts the texts and the content of each event in a bordered box, with the marker level with its first line. The [status](status.md) tile inside the second event takes its own `variant`, since it would otherwise inherit the card from the timeline.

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
| `max` | int | `null` | Shows the first items only, with a "Show :count more" button under the list that reveals the rest. |
| `variant` | string | plain | `card` puts each item's texts and content in a bordered box; inherited by the items. |

### `tk:timeline.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `null` | The title, translated. |
| `description` | string \| slot | `null` | Muted text under the title and time, translated. |
| `time` | string \| DateTimeInterface \| int | `null` | When it happened, shown as a relative time with the full date in a tooltip ([Time](time.md)). |
| `icon` | string \| slot | `null` | An icon in a round marker. Without one, the marker is a small dot. |
| `color` | string | gray | A color name for the marker (`green`, `red`, `blue`...). |
| `author` | string \| slot | `null` | Who did it, in bold before the title, which then turns muted: "**Ana** · team commented". Not translated. |
| `meta` | string \| slot | `null` | A note after the author, such as their role, as "· team". Only with `author`. |
| `avatar` | string \| object | `null` | An [avatar](avatar.md) in place of the marker: a string is its image URL, anything else (a user model) is passed as its `user`. The author's name gives its initials when there is no image. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:timeline` | default | `tk:timeline.item` elements, before those from `items`. |
| `tk:timeline.item` | default | Content under the texts. |

## Customization

Classes and attributes on `tk:timeline` go to the `<ol>` (with `max`, the button sits after it, in a `<div>` around both), and on `tk:timeline.item` to its `<li>`. The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `item:` | `tk:timeline` | Each item from `items`. |
| `more:` | `tk:timeline` | The "Show :count more" [button](button.md) (`more:variant="outline"`). |
| `marker:` | `tk:timeline.item` | The dot or the icon circle. |
| `title:` | `tk:timeline.item` | The title. |
| `time:` | `tk:timeline.item` | The line holding the time. |
| `description:` | `tk:timeline.item` | The description. |
| `author:` | `tk:timeline.item` | The author's name. |
| `avatar:` | `tk:timeline.item` | The [avatar](avatar.md) (`avatar:square`). |

```blade
<tk:timeline
    size="sm"
    :items="$events"
    item:title:class="uppercase tracking-wide"
/>
```

## Accessibility

An ordered list, so screen readers announce the number of events and read them in order. The markers and the line are hidden from them; the time is a `<time>` element with its machine-readable date.

With `max`, the hidden items carry the `hidden` attribute, so screen readers skip them too, and the list announces only the visible ones. The button is a native `<button>`; after it reveals the rest, the focus moves to the first item revealed, since the button goes away.

## Behavior notes

- The line under the last item is left out, and so is the space after it; with `max`, also under the last visible one.
- With `max`, the items written by hand count before those from `items`. The hidden ones are worked out again when a Livewire update changes the list; once revealed, the list stays open, new items included.
- The items past `max` are hidden from the first paint, those written by hand too: until Alpine starts, CSS hides the list's items past `max` (for a `max` up to 10; above it, items written by hand are hidden when Alpine starts).
- With `max`, the `<div>` and the button are there whatever the count (the button hidden while nothing is left to show), so a Livewire update that adds or removes items keeps the list open or closed.
- The items from `items` have a `wire:key` from their position.
- The items read `variant` from the timeline through `@aware`, and so do components inside them that have a `variant` of their own: a [status](status.md) or a [comment](comment.md) in an item of a card timeline turns into a card too. Pass `variant` to them to keep theirs.

## Related

- [Stepper](stepper.md): steps the user goes through, with the current one marked.
- [List](list.md): a plain bulleted or numbered list.
- [Notification](notification.md): a list of notifications the user can read and dismiss.
