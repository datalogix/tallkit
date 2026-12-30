# Kanban

A board of columns holding cards that can be dragged within a column and between columns, for the stages of a workflow: tasks, leads, orders.

```
tk:kanban
└── tk:kanban.column ...
    └── tk:kanban.card ...
```

## Usage

```blade
<tk:kanban x-on:moved="$wire.move($event.detail.card, $event.detail.column, $event.detail.position)">
    @foreach ($stages as $stage => $tasks)
        <tk:kanban.column
            :key="$stage"
            :heading="Str::headline($stage)"
            :count="count($tasks)"
            wire:key="column-{{ $stage }}"
        >
            @foreach ($tasks as $task)
                <tk:kanban.card
                    :key="$task->id"
                    wire:key="task-{{ $task->id }}"
                >
                    {{ $task->title }}
                </tk:kanban.card>
            @endforeach
        </tk:kanban.column>
    @endforeach
</tk:kanban>
```

```php live
public array $board = [
    'todo' => [['id' => 7, 'title' => 'Write the docs'], ['id' => 8, 'title' => 'Fix the login bug']],
    'doing' => [['id' => 9, 'title' => 'New dashboard']],
    'done' => [['id' => 10, 'title' => 'Release 1.0']],
];

public function with(): array
{
    return [
        'stages' => collect($this->board)->map(
            fn (array $tasks) => collect($tasks)->map(fn (array $task) => (object) $task)
        ),
    ];
}

public function move(string $task, string $stage, int $position): void
{
    $moved = null;

    foreach ($this->board as $key => $tasks) {
        foreach ($tasks as $index => $candidate) {
            if ((string) $candidate['id'] === $task) {
                $moved = $candidate;
                array_splice($this->board[$key], $index, 1);
            }
        }
    }

    if ($moved) {
        array_splice($this->board[$stage], $position, 0, [$moved]);
    }
}
```

Gray columns side by side, scrolling sideways when they don't fit, each with its title and a count. Dragging a card and dropping it on another column (or elsewhere in the same one) moves it there and fires `moved`: dropping the first "To do" card at the second place of "Done" calls `move('7', 'done', 1)`.

### Header and footer

```blade
<tk:kanban.column
    key="todo"
    heading="To do"
    subheading="Next sprint"
    badge="3 late"
    badge:color="red"
>
    <x-slot:actions>
        <tk:button
            size="xs"
            variant="ghost"
            icon="mdi:dots-horizontal"
            tooltip="Options"
        />
    </x-slot:actions>

    <tk:kanban.card
        key="1"
        as="button"
        wire:click="open(1)"
    >
        <x-slot:header>
            <tk:badge
                size="sm"
                color="blue"
            >
                Feature
            </tk:badge>
        </x-slot:header>

        Write the docs

        <x-slot:footer>
            <tk:avatar
                size="xs"
                name="Ana Souza"
            />
        </x-slot:footer>
    </tk:kanban.card>

    <x-slot:footer>
        <tk:button
            size="sm"
            variant="ghost"
            icon="mdi:plus"
        >
            Add card
        </tk:button>
    </x-slot:footer>
</tk:kanban.column>
```

```php live
public ?int $opened = null;

public function open(int $id): void
{
    $this->opened = $id;
}
```

A column with a subtitle, a red badge and a menu button, a card that is a button opening the task, with a badge above its text and an avatar under it, and an "Add card" button at the bottom of the column.

### Empty columns

```blade
<tk:kanban>
    <tk:kanban.column
        key="todo"
        heading="To do"
        empty
    >
        <tk:kanban.card key="1">Write the docs</tk:kanban.card>
    </tk:kanban.column>

    <tk:kanban.column
        key="doing"
        heading="Doing"
        empty
    />

    <tk:kanban.column
        key="done"
        heading="Done"
        empty="No tasks. Drag one here."
    />
</tk:kanban>
```

A column with a card and two empty ones, each showing a dashed box: "No cards" in "Doing" and "No tasks. Drag one here." in "Done". Dragging the card onto one of the boxes drops it there: the box gives way to the card as soon as it is over the column, and comes back in "To do", now empty.

## Props

### `tk:kanban`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the spacing, inherited by the columns and cards. |

### `tk:kanban.column`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `key` | string \| int | `null` | The column's key, sent in `moved`. |
| `heading` | string \| slot | `null` | The title, translated. |
| `subheading` | string \| slot | `null` | Muted text under the title. |
| `count` | int | `null` | A small round badge with the number next to the title. |
| `badge` | string \| slot | `null` | A badge next to the title. |
| `empty` | bool \| string \| slot | `null` | Shown in a dashed box while the column has no cards: `true` says "No cards", a string is translated. Without it, an empty column shows nothing. |

### `tk:kanban.card`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `key` | string \| int | `null` | The card's key, sent in `moved`. |
| `as` | string | `div` | `button` or `a` makes the card clickable. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:kanban` | default | The columns. |
| `tk:kanban.column` | default | The cards. |
| `tk:kanban.column` | `actions` | Controls at the end of the header. |
| `tk:kanban.column` | `empty` | Replaces the text of the dashed box shown with no cards (the `empty` prop). |
| `tk:kanban.column` | `footer` | Content under the cards. |
| `tk:kanban.card` | default | The card's content. |
| `tk:kanban.card` | `header`, `footer` | Content above and under it. |

## Events

`moved` is dispatched on `tk:kanban` and does not bubble.

| Event | Detail | When |
|-------|--------|------|
| `moved` | `{ card, column, position }`: the card's key, the key of the column it was dropped on and its index there, from 0 | A card was dropped in a new place. |

With Alpine:

```blade
<tk:kanban x-on:moved="console.log($event.detail)">
    <tk:kanban.column
        key="todo"
        heading="To do"
    >
        <tk:kanban.card key="1">Write the docs</tk:kanban.card>
        <tk:kanban.card key="2">Fix the login bug</tk:kanban.card>
    </tk:kanban.column>
    <tk:kanban.column
        key="done"
        heading="Done"
    />
</tk:kanban>
```

## Customization

Classes go to the board, the column's `<section>` and the card. The column takes prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `header:` | `tk:kanban.column` | The header. |
| `badge:` | `tk:kanban.column` | The badge (`badge:color="red"`). |
| `cards:` | `tk:kanban.column` | The list of cards. |
| `empty:` | `tk:kanban.column` | The dashed box of an empty column (`empty:class="py-8"`). |
| `footer:` | `tk:kanban.column`, `tk:kanban.card` | The footer. |
| `header:` | `tk:kanban.card` | The content above the card's. |

```blade
<tk:kanban.column
    key="done"
    heading="Done"
    class="w-80 bg-green-50 dark:bg-green-950"
/>
```

## Accessibility

Each column is a `<section>` whose title is an `<h3>`. The empty state is plain text in the column, read as its content, with no focusable element; it is removed from the page (and from what screen readers read) while the column has cards. Dragging works with a mouse, a pen or touch; there is no keyboard way to move a card, so give keyboard users another one, such as a menu on the card (`as="button"`) with the stages to move it to.

## Behavior notes

- A card dropped in a new place slides there in 150ms, unless the user asked for reduced motion (`prefers-reduced-motion: reduce`).
- Dropping a card moves it in the page right away. Save the move in `moved` and render the board in the new order: on the next Livewire update the board shows what the server sends.
- The columns don't change their counts by themselves; they show what you pass.
- The empty state lies under the list of cards, which stays the drop target over the whole box, and it never counts in the `position` of `moved`. It hides with CSS as soon as a card is in the column, while it is dragged over too, and shows again when the last card leaves, without waiting for Livewire.

## Related

- [Table](table.md): rows that can be reordered, with `draggable`.
- [Card](card.md): a box with a header, body and footer.
