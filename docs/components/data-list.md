# Data list

Label and value pairs, such as the details of a record on its page: a grid with the label above each value, or rows with the label at the start and the value at the end. Renders a `<dl>`.

```
tk:data-list
└── tk:data-list.item ...
```

## Usage

```blade
<tk:data-list
    columns="2"
    :items="[
        'Name' => $patient->name,
        'Tax id' => $patient->tax_id,
        'Phone' => $patient->phone,
        'City' => $patient->city,
    ]"
/>
```

```php live
public function with(): array
{
    return ['patient' => (object) [
        'name' => 'Ana Souza',
        'tax_id' => '123.456.789-00',
        'phone' => null,
        'city' => 'Campinas',
    ]];
}
```

Two columns from the `sm` breakpoint (one on phones), each pair with the label in muted text and the value under it. A pair whose value is empty shows "—" in place of the value.

### In rows

```blade
<tk:card>
    <tk:data-list
        inline
        divided
        size="sm"
        :items="[
            'Contract' => $project->contract_number,
            'Amount' => $project->amount_formatted,
            'Balance' => $project->balance_formatted,
        ]"
    />
</tk:card>
```

```php live
public function with(): array
{
    return ['project' => (object) [
        'contract_number' => '2024/0815',
        'amount_formatted' => '$120,000.00',
        'balance_formatted' => '$34,500.00',
    ]];
}
```

One pair per row, the label at the start and the value at the end, with a line between the rows.

### Values with markup

```blade
<tk:data-list inline>
    <tk:data-list.item label="Status">
        <tk:badge color="green">Up to date</tk:badge>
    </tk:data-list.item>

    <tk:data-list.item
        label="Owner"
        icon="mdi:account"
        :value="$project->owner->name"
    />
</tk:data-list>
```

```php live
public function with(): array
{
    return ['project' => (object) [
        'owner' => (object) ['name' => 'Bruno Reis'],
    ]];
}
```

Pairs written by hand: the slot of `tk:data-list.item` is its value, so it can hold any markup. They come before the pairs from `items`.

### From data, with options per pair

```blade
<tk:data-list
    :items="[
        'Email' => ['value' => $user->email, 'icon' => 'mdi:email-outline'],
        'Roles' => $user->roles->pluck('name')->all(),
        'Last login' => $user->last_login_at?->diffForHumans(),
    ]"
/>
```

```php live
public function with(): array
{
    return ['user' => (object) [
        'email' => 'ana@example.com',
        'roles' => collect([
            ['name' => 'Admin'],
            ['name' => 'Editor'],
        ])->map(fn (array $role) => (object) $role),
        'last_login_at' => now()->subHours(3),
    ]];
}
```

A value that is an array with keys is a set of `tk:data-list.item` props for that pair; the key is its `label`. A list of values (`['Admin', 'Editor']`) is joined with commas.

### When there is nothing to show

```blade
<tk:data-list
    :items="$patient->contacts->pluck('value', 'type')"
    empty="No contacts yet"
/>
```

```php live
public function with(): array
{
    return ['patient' => (object) [
        'contacts' => collect(),
    ]];
}
```

With no pairs, an [empty state](empty.md) takes the place of the list: an icon and "No contacts yet", centered. Without `empty` it says "No records found". Behind a search, `empty:search="term"` says "No results for “…”" with a button that clears it ([no search results](empty.md#no-search-results)).

### Hiding empty values

```blade
<tk:data-list
    :placeholder="false"
    :items="[
        'Name' => 'Ana Souza',
        'Phone' => null,
        'City' => 'Campinas',
    ]"
/>
```

With `:placeholder="false"` the pairs whose value is empty are left out instead of showing "—": only Name and City are listed.

## Props

### `tk:data-list`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array \| Collection | `null` | The pairs, as `label => value`. Labels are translated; values are printed as text (an `Htmlable` value as HTML). |
| `columns` | int | `1` | `2`, `3` or `4` columns in the grid, from the `sm` breakpoint (`3` and `4` show two columns until `lg`). Ignored with `inline`. |
| `inline` | bool | `false` | One pair per row, the label at the start and the value at the end. |
| `divided` | bool | `false` | A line between the pairs, in place of the gap. Meant for one column or `inline`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the text size and the spacing; inherited by the pairs. |
| `placeholder` | string \| false | `—` | Shown in place of an empty value. `false` leaves out the pairs with an empty value. Inherited by the pairs. |
| `empty` | string \| slot \| false | `No records found` | With no pairs: the title of the [empty state](empty.md) shown instead, or a slot that replaces it. `false` renders nothing. |

### `tk:data-list.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The label, translated. |
| `value` | string \| slot | `null` | The value. The default slot takes its place when it has content. |
| `icon` | string \| slot | `null` | An icon before the label. |

`size`, `inline`, `divided` and `placeholder` are inherited from the `tk:data-list` around it.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:data-list` | default | `tk:data-list.item` pairs, before those from `items`. |
| `tk:data-list` | `empty` | Replaces the empty state when there are no pairs. |
| `tk:data-list.item` | default | The value, in place of `value`. |

## Customization

Classes and attributes on `tk:data-list` go to the `<dl>`, and to the empty state's box when it shows instead. The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `item:` | `tk:data-list` | Each pair from `items` (the `<div>` around its `<dt>` and `<dd>`). |
| `label:` | `tk:data-list`, `tk:data-list.item` | The label, a `<dt>`. |
| `value:` | `tk:data-list`, `tk:data-list.item` | The value, a `<dd>`. |
| `empty:` | `tk:data-list` | The [`tk:empty`](empty.md) shown with no pairs (`empty:icon="mdi:account-off"`). |

On `tk:data-list`, `item:`, `label:` and `value:` reach the pairs from `items`; a pair written by hand takes them on its own tag.

```blade
<tk:data-list
    inline
    :items="$totals"
    label:class="font-medium"
    value:class="tabular-nums"
/>
```

## Accessibility

A `<dl>` with a `<dt>` and a `<dd>` for each pair, grouped in a `<div>`, which screen readers announce as a description list. The "—" of an empty value is hidden from screen readers, which read "Not provided" instead; the label icon is hidden too.

## Behavior notes

- A value is empty when it is `null`, `''`, `false` or an empty slot; `0` is shown.
- A key with an array of props can set `label` itself (`'tax' => ['label' => 'Tax id', 'value' => $taxId]`), which wins over the key. A list without string keys can be made of such arrays.
- The pairs from `items` have a `wire:key` from their position, so a Livewire update that adds or removes pairs patches the list in place.
- Placed straight in the body of a [`flush` card](card.md), the list lines its items up with the card's title (`--tallkit-card-padding`); with `divided`, its lines run edge to edge between them.

## Related

- [List](list.md): a bulleted or numbered list of texts.
- [Table](table.md): the same fields for many records.
- [Display](display.md): a read-only value styled as a form field, for a form in view mode.
- [Card](card.md): a box with a title for the list.
- [Status](status.md): a large number for a dashboard.
