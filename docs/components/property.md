# Property

A compact field that shows a property of a record and lets it be changed in place, such as the assignee, the priority or the due date on a detail page. When filled it shows its icon and its value; when empty, a muted "+ Due date" that invites to fill it. A click opens what is written inside it (a list of options, a calendar, any content) or runs its own action, such as opening a modal.

```
tk:property.group
└── tk:property ...
    └── tk:menu or tk:popover (optional, opened by the property)
```

## Usage

```blade
<tk:property.group label="Task details">
    <tk:property
        label="Priority"
        icon="mdi:flag-outline"
        wire:model="priority"
    >
        <tk:menu>
            <tk:menu.radio.group
                wire:model.live="priority"
                :items="['Low' => 'Low', 'Medium' => 'Medium', 'High' => 'High']"
            />
        </tk:menu>
    </tk:property>

    <tk:property
        label="Due date"
        icon="mdi:calendar-outline"
        wire:model="dueDate"
    >
        <tk:popover keep-open>
            <tk:calendar wire:model.live="dueDate" />
        </tk:popover>
    </tk:property>

    <tk:property
        label="Estimate"
        icon="mdi:timer-outline"
        value="3 days"
        readonly
    />
</tk:property.group>
```

```php live
public ?string $priority = 'High';

public ?string $dueDate = null;
```

A row of three small borderless items: a flag and "High", a muted "+ Due date", and a clock with "3 days" that does not look clickable. Clicking "High" opens a menu with the three priorities, High checked; choosing Low sets `$priority` to `'Low'` and the property shows "Low". Clicking "+ Due date" opens a calendar, which stays open (`keep-open`) while the user moves between months; picking the 18th sets `$dueDate` to `'2026-12-18'`, and the property shows a calendar icon and `2026-12-18`. The row wraps on small screens.

### The value, formatted

```blade
<tk:property.group>
    <tk:property
        label="Assignee"
        icon="mdi:account-outline"
        value="Ana Lima"
    />
    <tk:property
        label="Due date"
        icon="mdi:calendar-alert"
        value="12/18/2026"
        color="red"
    />
    <tk:property
        label="Labels"
        icon="mdi:tag-outline"
    />
</tk:property.group>
```

`value` is the text shown, so a date or an option is formatted by the page: `:value="$task->due_at?->isoFormat('L')"` or `:value="$priorities[$task->priority] ?? null"`. `wire:model` shows the bound property as it is, and only when `value` is not given. `color` paints the value, here red for a late date; an empty property stays muted.

### Opening a modal

```blade
<tk:modal
    name="assignee"
    title="Assign to"
>
    <x-slot:trigger>
        <tk:property
            label="Assignee"
            icon="mdi:account-outline"
            :value="$assignee"
        />
    </x-slot:trigger>

    <tk:menu>
        <tk:menu.item wire:click="assign('Ana Lima')">Ana Lima</tk:menu.item>
        <tk:menu.item wire:click="assign('Bruno Costa')">Bruno Costa</tk:menu.item>
    </tk:menu>
</tk:modal>
```

```php
public ?string $assignee = null;

public function assign(string $name): void
{
    $this->assignee = $name;

    $this->modal('assignee')->close();
}
```

Without content inside, the property is a button: it opens the modal of the trigger slot, or runs its `wire:click`, `x-on:click` or `action`, as [`tk:button`](button.md).

## Props

### `tk:property`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string | `null` | The name of the property, translated: shown when empty and read before the value by screen readers. |
| `value` | string \| array \| slot | `null` | The value shown. A list shows its items joined by commas (`Bug, UI`). Empty (`null`, `''`, `false`, `[]`) shows the empty state. Without it, the value of the `wire:model` property is shown. |
| `icon` | string \| slot | `null` | The icon shown before the value. The empty state shows a plus instead. |
| `color` | string | `null` | A color for the filled value, such as `red` for a late date. |
| `placeholder` | string | `label` | The text of the empty state, translated. |
| `readonly` | bool | `false` | Shows the value as plain text, not as a button, and without the plus when empty. The content inside is not rendered. |
| `size` | string | `sm` | The size, as on [`tk:button`](button.md#sizes). |
| `position` | string | `bottom` | Where the content opens, as on [`tk:dropdown`](dropdown.md#props). |
| `align` | string | `start` | How the content lines up with the property, as on [`tk:dropdown`](dropdown.md#props). |

Other attributes (`wire:click`, `action`, `disabled`, `tooltip`, `variant`...) go to the [`tk:button`](button.md) it renders. `wire:model` is only read: the control inside (a menu group, a calendar) binds the value.

### `tk:property.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string | `null` | Names the row for screen readers (`role="group"`), translated. |

## Slots

| Slot | Description |
|------|-------------|
| `slot` | The panel opened by the property: a [`tk:menu`](menu.md) or a [`tk:popover`](popover.md). With it, the property becomes the trigger of a [`tk:dropdown`](dropdown.md). |

## Customization

Classes and attributes go to the button (or the text, with `readonly`). Attributes prefixed with `dropdown:` go to the dropdown that wraps it when it has content.

| Prefix | Element |
|--------|---------|
| `dropdown:` | The `tk:dropdown` around the property and its panel. |
| `icon:` | The icon. |

The property has `data-tallkit-property`, and `data-tallkit-property-empty` when empty, to style a row from outside.

```blade
<tk:property
    label="Status"
    icon="mdi:circle-outline"
    value="In progress"
    class="font-semibold"
    icon:class="text-amber-500"
/>
```

## Accessibility

The property is a real `<button>` whose name is the label and the value, such as "Due date: 12/18/2026": the label is in the button as screen-reader-only text, so the name holds the visible value (WCAG 2.5.3). Empty, its name is the visible text, "Due date". The icons are hidden from assistive technology. With content inside, the dropdown gives the button `aria-haspopup`, `aria-expanded` and `aria-controls`. With `readonly` it is plain text, out of the tab order, read as "Priority: High". `tk:property.group` with a `label` is a `role="group"` with that name.

| Key | Action |
|-----|--------|
| Tab | Moves to the next property. |
| Enter, Space | Opens the content, or runs the action. |
| Arrow Down / Arrow Up | Opens the content; a menu on its first / last item. |
| Escape | Closes the content and returns the focus to the property. |

The keys inside the content are those of [`tk:menu`](menu.md#accessibility) or of what the popover holds, such as [`tk:calendar`](calendar.md#accessibility).

## Behavior notes

- The shown value comes from the server: with `wire:model.live` on the control inside, Livewire renders the page again and the property shows the new value. With a deferred `wire:model`, it shows it on the next request.
- `value` is printed as text; HTML in it is escaped. Pass a slot (`<x-slot:value>`) for rich content, such as an avatar and a name.
- Several properties in a `tk:property.group` sit in a row with a small gap and wrap onto new lines when the row is narrower than them.
- A click inside the content closes it, as in [`tk:dropdown`](dropdown.md#behavior-notes). `keep-open` on the `tk:popover` of a calendar keeps it open while the user moves between months; Escape or a click outside closes it.

## Related

- [Display](display.md): a read-only value with a field label above it.
- [Dropdown](dropdown.md): the panel the property opens.
- [Data list](data-list.md): label and value pairs in a list.
