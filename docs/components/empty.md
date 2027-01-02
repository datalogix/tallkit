# Empty

An empty state: an icon, a title, a description and actions, centered, for a list, a grid of cards or a search with nothing to show.

## Usage

```blade
<tk:empty />
```

An inbox icon in muted gray and "No records found" in bold under it, at the size of body text, centered in the space with some padding.

### With a description and actions

```blade
<tk:empty
    border="dashed"
    icon="mdi:account-search-outline"
    title="No patients found"
    description="Change the filters or add a new patient."
>
    <x-slot:actions>
        <tk:button
            variant="primary"
            icon="mdi:plus"
            href="/patients/create"
        >
            New patient
        </tk:button>
    </x-slot:actions>
</tk:empty>
```

The search icon, the title, the description in muted text and the button under them, all centered in a box with a dashed border and rounded corners, which marks the area the list would fill.

### In place of a list

```blade
@forelse ($patients as $patient)
    <tk:card
        :title="$patient->name"
        wire:key="patient-{{ $patient->id }}"
    />
@empty
    <tk:empty title="No patients yet" />
@endforelse
```

```php live
public array $patientList = [
    ['id' => 1, 'name' => 'Ana Souza'],
    ['id' => 2, 'name' => 'Bruno Reis'],
];

public function with(): array
{
    return ['patients' => collect($this->patientList)->map(fn (array $patient) => (object) $patient)];
}
```

The cards when there are patients; the empty box when the collection is empty, also after a Livewire update empties it.

### No search results

```blade
<div class="space-y-4">
    <tk:input
        wire:model.live.debounce.300ms="term"
        type="search"
        icon="mdi:search"
        aria-label="Search"
        :label="false"
    />

    <tk:empty search="term" />
</div>
```

```php live
public string $term = 'zebra';
```

With `search`, the empty state reads the search the user typed and says that it found nothing: a search icon, "No results for “zebra”" and a "Clear search" button that empties `$term` (`$set('term', '')`), after which it goes back to "No records found". `search` names the Livewire property, or outside Livewire the query parameter, as `searchable` does on [`tk:table.toolbar`](table.md#toolbar-search-filters-and-a-columns-menu) (`search` alone is `search`); outside Livewire the button links to the page without that parameter and `page`. A `title`, an `icon` or `actions` given on the tag replace the defaults, and the button stays after the actions. `term` gives the text yourself, with no button unless `search` names where it comes from. A [`tk:table`](table.md) whose toolbar has a search box does this on its own; for a [`tk:data-list`](data-list.md), write `empty:search="term"`.

### Plain, inside another box

```blade
<tk:card>
    <tk:empty
        size="sm"
        :icon="false"
        title="No notes"
    />
</tk:card>
```

Only the title, smaller, centered in the card, with no icon.

### Border and size

```blade
<tk:empty
    size="sm"
    border="dotted"
    title="Dotted"
/>
<tk:empty
    size="sm"
    border="solid"
    title="Solid"
/>
<tk:empty
    size="sm"
    border="dashed"
    title="Dashed"
/>
```

`border` takes `dashed`, `dotted` or `solid` (none by default) and draws a rounded border around the box; `size` sets the icon, the text and the padding.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `No records found` | The title in bold, one size below `size` (body text at `md`), translated. An empty title shows the default. |
| `description` | string \| slot \| array | `null` | Muted text under the title, translated. An array renders as a list (`list:` prefix). |
| `icon` | string \| slot \| false | `mdi:inbox-outline` | An icon above the title (`mdi:search` while a `search` has found nothing), three sizes larger than `size`, in muted gray. `false` removes it. |
| `border` | bool \| string | `false` | `dashed`, `dotted`, `solid` or `true` (solid) draws a rounded border around it. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the icon, text, padding, corners and spacing. |
| `actions` | slot | `null` | Buttons or links under the texts. |
| `search` | bool \| string | `null` | The Livewire property or query parameter of a search (`true` is `search`): while it has text, the title says "No results for “:term”", the icon is a search, and a "Clear search" button empties it. |
| `term` | string | `null` | The text searched, when `search` does not read it; shows the same title without the button. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:empty` | default | Content under the description, in the text style. |
| `tk:empty` | `actions` | Content under the texts, in a row. |

## Customization

Classes and attributes on `tk:empty` go to the block holding the icon and texts; the box itself and each part take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:empty` | The box (`container:class="bg-white"`). |
| `icon:` | `tk:empty` | The icon (`icon:size="sm"`, `icon:class="text-red-500"`). |
| `title:` | `tk:empty` | The title, a `<p>`; `title:level="2"` makes it an `<h2>`, and `title:size` sets its size apart from `size`. |
| `description:` | `tk:empty` | The description (`description:variant="strong"`). |
| `list:` | `tk:empty` | The list a `description` array renders. |
| `actions:` | `tk:empty` | The element wrapping the actions. |
| `clear-search:` | `tk:empty` | The "Clear search" [`tk:button`](button.md) (`clear-search:variant="primary"`). |

```blade
<tk:empty
    title="Nothing here"
    container:class="bg-zinc-50 dark:bg-zinc-800"
    icon:class="text-sky-500"
/>
```

## Accessibility

The icon is hidden from screen readers, and the title and description are read as plain text. The title is not a heading: give it `title:level` when it should be one in the page outline. The box has no live region, so a screen reader does not announce it when a Livewire update shows it; add `role="status"` on the tag when it should. With `search`, "Clear search" moves the focus to the search box of that name (the one of a `tk:table.toolbar`, else an `input[type=search]` with that `name`) once the page updated, or reloaded for the link outside Livewire, so it does not fall back to the page body.

## Related

- [Loadable](loadable.md): loading, empty and error states for content that loads in the browser.
- [Table](table.md): its `noRecords` prop and slot for a table with no rows.
- [Alert](alert.md): a message about something that happened.
