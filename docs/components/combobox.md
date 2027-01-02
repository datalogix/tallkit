# Combobox

A form field that opens a searchable list of options and stores the value of the one picked, or of several with `multiple`. Use it when the user must choose from a set too long for a plain select; when free text is allowed, use [Autocomplete](autocomplete.md).

```
tk:combobox
└── tk:combobox.option
```

The options usually come from `options`; `tk:combobox.option` is written when the list is built in the view, or to give an option a badge or other markup.

## Usage

```blade
<tk:combobox
    name="fruit"
    :options="['a' => 'Apple', 'b' => 'Banana', 'c' => 'Cherry']"
/>
```

A field labelled "Fruit" showing `---`. Clicking it opens a list with a search box on top; typing `che` leaves only Cherry, and Enter or a click picks it: the field shows "Cherry", the list closes and the form sends `c`.

### Bound to Livewire

```blade
<tk:combobox
    label="Fruit"
    wire:model="fruit"
    :options="['a' => 'Apple', 'b' => 'Banana', 'c' => 'Cherry']"
/>
```

```php live
public ?string $fruit = 'b';
```

The field starts on Banana. Picking Cherry sets `$fruit` to `'c'`; a value set on the server is shown as soon as the update arrives.

### Picking several

```blade
<tk:combobox
    label="Fruits"
    wire:model="fruits"
    multiple
    :options="['a' => 'Apple', 'b' => 'Banana', 'c' => 'Cherry']"
/>
```

```php live
public array $fruits = ['a', 'c'];
```

The chosen options show as badges inside the field, each with a remove button. The list stays open while the user picks: picking Banana sets `$fruits` to `['a', 'c', 'b']`, and picking a chosen option again removes it.

### Typing in the field

```blade
<tk:combobox
    label="Fruit"
    wire:model="fruit"
    trigger="input"
    :options="['a' => 'Apple', 'b' => 'Banana', 'c' => 'Cherry']"
/>
```

```php live
public ?string $fruit = 'b';
```

With `trigger="input"` the field itself is the search box and there is none inside the list. Focusing it opens the list, typing filters it, and picking an option writes its label in the input. Text that matches nothing is not kept: the input shows the chosen label again when it loses focus.

### Creating options

```blade
<tk:combobox
    wire:model.live="tags"
    :options="$allTags"
    multiple
    trigger="input"
    creatable
    label="Tags"
    x-on:created="$wire.addTag($event.detail.value)"
/>
```

```php live
public array $tags = [];

public array $allTags = ['php' => 'PHP', 'js' => 'JavaScript', 'go' => 'Go'];

public function addTag(string $tag): void
{
    $this->allTags[$tag] = $tag;
}
```

The picked tags show as removable badges inside the field, next to the text being typed. Typing "Rust", which no option has, shows "Create “Rust”" under the list: Enter or a click adds `'Rust'` to `$tags` and calls `addTag('Rust')`, where the component can save it and add it to `$allTags`. A tag with no option shows its value as its label.

### Rendering from data

```blade
<tk:combobox
    label="Country"
    wire:model="country"
>
    @foreach ($countries as $country)
        <tk:combobox.option
            :value="$country->code"
            :label="$country->name"
            wire:key="country-{{ $country->code }}"
        />
    @endforeach
</tk:combobox>
```

```php live
public ?string $country = null;

public function with(): array
{
    return ['countries' => collect([
        ['code' => 'br', 'name' => 'Brazil'],
        ['code' => 'de', 'name' => 'Germany'],
        ['code' => 'jp', 'name' => 'Japan'],
        ['code' => 'pt', 'name' => 'Portugal'],
        ['code' => 'us', 'name' => 'United States'],
    ])->map(fn (array $country) => (object) $country)];
}
```

Each `tk:combobox.option` is one option; its `value` is what is stored and its label is what is shown and searched. An option written in the slot can carry a badge or other markup (`badge="New"`) and be `disabled`, which keeps it in the list but stops it from being picked.

### Search without accents

```blade
<tk:combobox
    label="City"
    wire:model="city"
    trigger="input"
    placeholder="Start typing a city"
    :options="['sp' => 'São Paulo', 'rj' => 'Rio de Janeiro', 'lis' => 'Lisbon', 'nyc' => 'New York', 'tyo' => 'Tokyo', 'ber' => 'Berlin']"
/>
```

```php live
public ?string $city = null;
```

The search ignores case and accents: typing `sao` finds São Paulo, and picking it sets `$city` to `'sp'`.

### Groups and no search

```blade
<tk:combobox
    name="ingredient"
    label="Ingredient"
    :options="[
        'Fruits' => ['apple' => 'Apple', 'banana' => 'Banana'],
        'Vegetables' => ['carrot' => 'Carrot', 'spinach' => 'Spinach'],
    ]"
/>

<tk:combobox
    name="priority"
    label="Priority"
    :searchable="false"
    :options="['low' => 'Low', 'normal' => 'Normal', 'high' => 'High']"
/>
```

Keyed nested arrays render a heading before their options, and a group whose options the search hides all is hidden with them. `:searchable="false"` removes the search box, for short lists.

### States and sizes

```blade
<tk:combobox
    name="team"
    label="Team"
    icon="mdi:account-group"
    help="Who handles new tickets."
    size="sm"
    :options="['sales' => 'Sales', 'support' => 'Support', 'billing' => 'Billing']"
/>

<tk:combobox
    name="region"
    label="Region"
    disabled
    :options="['eu' => 'Europe', 'us' => 'United States']"
/>

<tk:combobox
    name="warehouse"
    label="Warehouse"
    readonly
    placeholder="Assigned automatically"
    :options="['north' => 'North', 'south' => 'South']"
/>
```

`size` scales the field, and `icon` and `help` work as on any field. `disabled` keeps the field out of the tab order and `readonly` stops it from opening.

### Badges and disabled options

```blade
<tk:combobox
    name="plan"
    label="Plan"
>
    <tk:combobox.option
        value="free"
        label="Free"
    />
    <tk:combobox.option
        value="pro"
        label="Pro"
        badge="New"
    />
    <tk:combobox.option
        value="legacy"
        label="Legacy"
        disabled
    />
</tk:combobox>
```

An option written in the slot can carry a `badge`, and `disabled` keeps it in the list but stops it from being picked.

## Props

### `tk:combobox`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `options` | array \| Collection \| LazyCollection \| enum class \| enum case \| model class \| model \| query | `null` | The options, value as the key and label as the value. A list of plain values uses each value as its own key. Keyed nested arrays render a heading followed by their options. Labels are translated. |
| `multiple` | bool | `false` | Lets the user pick several options. The value is then an array. |
| `creatable` | bool | `false` | When no option has exactly the text typed, shows "Create “text”" under the list, as its last option: clicking it, Enter on it (the arrow keys reach it after the last option), or Enter with no option highlighted picks that text as a new value and fires `created`. |
| `trigger` | string | `null` | `input` turns the field into a text input that filters the list as the user types. Any other value renders a button-like field with a search box inside the list. |
| `searchable` | bool | `true` | `false` removes the search box from the list. Ignored with `trigger="input"`. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `help`, `placeholder`, `size`...) and the [field control props](../guides/shared-props.md#field-control-props) (`icon`, `loading`...), and `disabled` and `readonly`. Without a `placeholder` the empty field shows `---`. The attributes `option-value`, `option-label`, `option-group-label`, `option-group-children`, `option-group-children-value` and `option-group-children-label` tell how to read options that are arrays or models. Without them, the value is read from `id` or `value` and the text from `name`, `label`, `title` or `text`. A keyed array of arrays without `option-value`, `option-label` or `option-group-children` is read as groups, so records indexed by id need `option-label`.

`wire:model` and `x-model` bind the value of the picked option, or `null` when none (`''` for a Livewire property typed without null; see [Behavior notes](#behavior-notes)); with `multiple`, an array of values. A comma-separated string is also accepted as the initial value of a `multiple` combobox.

### `tk:combobox.option`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The option text, translated. It is what the search matches and what the field shows once picked. |

`value` is the value stored when the option is picked; without it, the option's text is used. `disabled` keeps the option in the list but stops it from being picked. `size` is inherited from the combobox. Also accepts the [element props](../guides/shared-props.md#element-props) (`badge`, `iconTrailing`, `suffix`...); `icon` replaces the check mark of the chosen options (`mdi:check` by default), shown only while the option is chosen.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:combobox` | default | `tk:combobox.option` tags. They come before the ones from `options` when both are given. |
| `tk:combobox` | `search` | Replaces the search box at the top of the list. Ignored with `trigger="input"`. |
| `tk:combobox.option` | default | The option content, in place of `label`. |

## Events

`picked` and `created` are dispatched on the hidden input that holds the value, the element the tag's attributes go to, and does not bubble: listen on the tag itself.

| Event | Detail | When |
|-------|--------|------|
| `created` | `{ value }`, the text | The user created a value with `creatable`, right before it is picked. Save the new option there (`x-on:created="$wire.addTag($event.detail.value)"`). |
| `picked` | `{ value }`, the new value: the picked option's value, or with `multiple` the whole array | The user picked an option or, with `multiple`, removed one. Also fired with `null` when a single value is cleared with the clear button, Backspace or Delete. Not fired when the value changes through `wire:model` or `x-model`. |

The `change` event of the hidden input also reaches the tag whenever the value changes. The events of the list inside (`opened`, `selected`, `filtered`...) are dispatched on an inner element and cannot be heard from the tag.

With Alpine:

```blade
<div x-data="{ fruit: null }">
    <tk:combobox
        name="fruit"
        :options="['a' => 'Apple', 'b' => 'Banana']"
        x-on:picked="fruit = $event.detail.value"
    />

    <span x-text="fruit"></span>
</div>
```

Calling a Livewire action:

```blade
<tk:combobox
    name="fruit"
    :options="['a' => 'Apple', 'b' => 'Banana']"
    x-on:picked="$wire.loadVarieties($event.detail.value)"
/>
```

## Customization

`class` goes to the box around the field; `aria-label`, `aria-labelledby` and `aria-describedby` go to the `role="combobox"` element; the other attributes go to the hidden input that holds the value. `combobox:class` adds classes to the field itself. To reach another element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `trigger:` | `tk:combobox` | The field (`role="combobox"`), or with `trigger="input"` the box around the badges and the text input. `class` is not passed this way: use `combobox:class`. |
| `search:` | `tk:combobox` | The text input, with `trigger="input"`. |
| `selected:` | `tk:combobox` | The element around the chosen label or badges. Not with `trigger="input"`. |
| `selected-label:` | `tk:combobox` | The chosen label, or with `multiple` the placeholder. Not with `trigger="input"`. |
| `selected-option:` | `tk:combobox` | Each badge, with `multiple`. |
| `selected-clear:` | `tk:combobox` | The clear button, without `multiple`. |
| `toggle:` | `tk:combobox` | The arrow button at the end, with `trigger="input"`. |
| `create:` | `tk:combobox` | The "Create" button, with `creatable`. |
| `popover:` | `tk:combobox` | The panel that floats under the field. |
| `listbox:` | `tk:combobox` | The `tk:listbox` inside the panel; its own prefixes follow (`listbox:search:`, `listbox:items:`, `listbox:no-records:`). |
| `option:` | `tk:combobox` | Each option coming from `options`. |
| `heading:` | `tk:combobox` | Each group heading coming from `options`. |

The [field props](../guides/shared-props.md#field-props) prefixes (`label:`, `help:`...) also work.

```blade
<tk:combobox
    name="fruit"
    :options="['a' => 'Apple', 'b' => 'Banana']"
    combobox:class="font-medium"
    popover:class="shadow-lg"
    listbox:search:placeholder="Find a fruit"
    listbox:no-records:label="No fruit found"
    option:class="text-sm"
/>
```

## Accessibility

Follows the WAI-ARIA combobox pattern with a listbox popup. The field has `role="combobox"`, `aria-haspopup="listbox"`, `aria-expanded` and `aria-controls` pointing to the list, and is labelled by the field label; without one, give it an `aria-label` (translated), which goes to that element along with `aria-labelledby` and `aria-describedby` (added to the description and error ids). The list is a `role="listbox"`, with `aria-multiselectable` when `multiple`, of `role="option"` items carrying `aria-selected`; the options of a group sit in a `role="group"` named by its heading. While the list is open, focus is in the search box (or stays in the input with `trigger="input"`), and the active option is exposed through `aria-activedescendant`. After typing, the number of results is announced ("2 results available", "No records found"); with `searchable="false"` the active option is exposed on the field itself. Each badge's remove button is named "Remove" followed by the option label (the "Remove :name" text, translated).

| Key | Action |
|-----|--------|
| Enter, Space, Arrow Down, Arrow Up | On the closed field, opens the list and moves focus to the search box. |
| Arrow Down / Arrow Up | With the list open, moves to the next / previous option, wrapping around. |
| Enter | Picks the active option. Without `multiple` the list closes and focus returns to the field. |
| Tab, Shift+Tab | With the list open, closes it and moves to the next / previous field; without `multiple` it first picks the active option. |
| Escape | Closes the list and returns focus to the field. On a closed field it is left alone, so it can close a sidebar or modal around it. |
| Backspace, Delete | On the closed field, clears the value; with `multiple`, removes the last option. |

With `trigger="input"`, focusing the input, typing in it or pressing an arrow key opens the list, and Backspace in an empty input removes the last option of a `multiple` combobox. With `searchable="false"` focus stays on the field, and the arrows, Enter and Space act on the list from there.

## Behavior notes

- `required` blocks the submit while nothing is selected: the text box (`trigger="input"`) shows the browser's message; for the button-like combobox, the browser shows its message over it (even when a later field is invalid too), and the combobox is marked invalid and announces "Fill in this field." (the focus the browser puts under the message takes the combobox's name); a key pressed then goes to the combobox (Enter, Space or ArrowDown open it). The combobox has `aria-required="true"`. Inside Livewire, `:required` follows each update.
- The search ignores case and accents and matches anywhere in the label: `SAO` finds "São Paulo". The matches keep the order of the options, and the first one that is not disabled becomes the active option.
- The search text is kept when the list closes, so reopening shows the same filtered list. Without `multiple`, picking an option empties it.
- With `trigger="input"` the input holds the chosen label and follows the value when it changes on the server or with a form reset; focusing it again lists every option until the text is changed. After a pick or Escape, typing in the input or pressing Arrow Down / Arrow Up opens the list again, as do focusing it anew and the arrow button.
- Clearing a single value with the clear button, Backspace or Delete dispatches `picked` with `null` and sets a bound Livewire property to `null` when its type takes it (`?string`, `?int`, a union with `null`, or no type); a property typed without null (`string $status = ''`) gets `''`, since `null` would not fit it. A native form submit sends an empty string.
- A `disabled` field is out of the tab order and never opens. A `readonly` field does not open and cannot be cleared; with `trigger="input"` it still opens its list on focus, and a `multiple` one still takes a picked option.
- A disabled option cannot be picked, and the arrow keys and the pointer skip it.
- The options are rendered once (the combobox has `wire:ignore`, like the other pickers that keep their value in a hidden field): a Livewire update that changes `options` or the slot does not reach a combobox already on the page. The value still follows `wire:model` both ways, and so do `disabled`, `readonly`, `required` and the error. To change the options, give the combobox a `wire:key` that changes with them, so it is rendered again.
- Inside a Livewire component, bind the combobox with `wire:model`. Unbound (`:wire-model="false"`), the field shows `value` but the hidden input starts empty until the user picks something.
- Outside Livewire, a `multiple` combobox sends one `name[]` input per chosen value. A form reset brings back the value the combobox started with.
- Each option's value is compared as a string: `1` and `'1'` are the same option.

## Related

- [Autocomplete](autocomplete.md): a text input with suggestions, where the typed text is the value.
- [Select](select.md): the native select, for a short fixed list.
- [Listbox](listbox.md): the list alone, always visible, with an optional search box.
