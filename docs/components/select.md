# Select

A native `<select>` with its label, description, help text and validation error, filled from an array, a collection, an enum or a query. Use it for picking from a list the browser can show natively; for search or custom option content, use [`tk:combobox`](combobox.md).

```
tk:select
└── tk:select.option ...
```

## Usage

```blade
<tk:select
    wire:model="country"
    label="Country"
    :options="['us' => 'United States', 'br' => 'Brazil']"
/>
```

```php live
public string $country = 'br';
```

A "Country" label over a select showing "Brazil", with an empty "---" option first. Choosing United States sets `$country` to `'us'`.

### From models or an enum

```blade
<tk:select
    name="category_id"
    :options="App\Models\Category::query()->orderBy('name')"
    option-value="id"
    option-label="name"
/>
<tk:select
    name="status"
    :options="App\Enums\Status::class"
/>
```

A query (or a collection, or a model class) gives one option per row, reading `option-value` and `option-label`. A single model instance gives one option, for that record. An enum class gives one option per case, and a single case (`Status::Active`) one option: the backed value (or the case name) as the option value, and the `label()` method, when the enum has one, or else the case name as the text.

### Groups and placeholder

```blade
<tk:select
    name="region"
    placeholder="Choose a region"
    :options="[
        'Americas' => ['us' => 'United States', 'br' => 'Brazil'],
        'Europe' => ['pt' => 'Portugal'],
    ]"
/>
```

Nested arrays become `<optgroup>`s labelled by their key. The first option reads "Choose a region" and is selected while no value matches; `:placeholder="false"` removes it.

### Several values

```blade
<tk:select
    wire:model="tags"
    multiple
    rows="4"
    :options="['php' => 'PHP', 'laravel' => 'Laravel', 'livewire' => 'Livewire', 'alpine' => 'Alpine.js', 'tailwind' => 'Tailwind CSS']"
/>
```

```php live
public array $tags = ['php', 'laravel'];
```

A list box four rows tall where Ctrl/Cmd+click picks several options; `$tags` receives an array of values. The name gets `[]` appended, so a form sends an array too.

### Label, description and help

```blade
<tk:select
    name="timezone"
    label="Timezone"
    badge="Required"
    info="Used for reports and notifications."
    description="All dates are shown in this timezone."
    help="You can change it later in your profile."
    :options="['UTC' => 'UTC', 'America/Sao_Paulo' => 'São Paulo', 'Europe/Lisbon' => 'Lisbon', 'Asia/Tokyo' => 'Tokyo']"
/>
```

"Timezone" with a "Required" badge and a help icon showing the `info` text, the description between the label and the select, and the help text under it.

### Without placeholder

```blade
<tk:select
    name="currency"
    label="Currency"
    :placeholder="false"
    :options="['usd' => 'USD', 'eur' => 'EUR', 'brl' => 'BRL']"
/>
```

No empty first option, so "USD", the first real option, is selected.

### Sizes

```blade
@foreach (['sm', 'md', 'lg'] as $size)
    <tk:select
        :$size
        name="size_{{ $size }}"
        :label="strtoupper($size)"
        :options="['s' => 'Small', 'm' => 'Medium', 'l' => 'Large']"
    />
@endforeach
```

`size` scales the label, the text and the padding together, from `xs` to `3xl`.

### Icon and prefix

```blade
<tk:select
    name="priority"
    label="Priority"
    icon="mdi:flag"
    :options="['low' => 'Low', 'normal' => 'Normal', 'high' => 'High']"
/>
<tk:select
    name="protocol"
    label="Website"
    prefix="Protocol"
    :placeholder="false"
    :options="['https' => 'https://', 'http' => 'http://']"
/>
```

A flag inside the first box, before the text; a "Protocol" block attached before the second one. `prefix` and `suffix` attach blocks around the select, the field control props (`icon`, `icon-trailing`) put content inside it.

### Options by hand

```blade
<tk:select
    name="shipping"
    label="Shipping"
>
    <tk:select.option
        value="standard"
        label="Standard (5-7 days)"
    />
    <tk:select.option
        value="express"
        selected
    >
        Express (1-2 days)
    </tk:select.option>
    <tk:select.option
        value="pickup"
        label="Store pickup"
    />
</tk:select>
```

Without `options`, the slot takes `tk:select.option` tags (or plain `<option>` and `<optgroup>` elements). "Express (1-2 days)" starts selected.

### Loading state

```blade
<tk:select
    wire:model.live="status"
    label="Status"
    :options="$statuses"
    :placeholder="false"
    loading
/>
```

```php live
public string $status = 'draft';

public array $statuses = [
    'draft' => 'Draft',
    'review' => 'In review',
    'published' => 'Published',
    'archived' => 'Archived',
];

public function updatedStatus(): void
{
    usleep(600_000); // a slow save
}
```

Picking another status sends a request, and a spinner shows inside the box until it answers. With `wire:model.live`, the spinner targets the bound property.

## Props

### `tk:select`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `options` | array \| Collection \| LazyCollection \| enum class \| enum case \| model class \| model \| query | `null` | The options: value as the key and text as the value; in a list, each item is both. Keyed nested arrays become groups. |
| `multiple` | bool | `false` | Lets several options be picked. |
| `rows` | int | `5` | With `multiple`, the height in rows. |
| `placeholder` | string \| false | `---` | The text of the empty first option, translated. `false` removes it. Not shown with `multiple`. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `description`, `help`, `value`, `size`...) and the [field control props](../guides/shared-props.md#field-control-props) (`icon`, `prepend`, `loading`...). The attributes `option-value`, `option-label`, `option-group-label`, `option-group-children`, `option-group-children-value` and `option-group-children-label` tell how to read options that are arrays or models. Without them, the value is read from `id` or `value` and the text from `name`, `label`, `title` or `text`. A keyed array of arrays without `option-value`, `option-label` or `option-group-children` is read as groups, so records indexed by id need `option-label`. `wire:model` and `x-model` bind the value: a string, or an array with `multiple`.

### `tk:select.option`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | string | `null` | The option value. |
| `label` | string | `null` | The text, translated. The slot takes its place. |
| `selected` | bool | `false` | Selects the option. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:select` | default | `<option>` and `<optgroup>` elements written by hand, in place of `options`. |

## Customization

Classes on the tag go to the box around the select (a class alone is enough to render that box), never to the `<select>`; use `select:class` for the select itself. Other attributes go to the `<select>`. Besides the prefixes of the field props and field control props:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `select:` | `tk:select` | Classes for the `<select>` itself (`select:class`). |
| `placeholder:` | `tk:select` | The placeholder option. |
| `option:` | `tk:select` | Each option. |
| `optgroup:` | `tk:select` | Each group. |

```blade
<tk:select
    name="status"
    :options="$statuses"
    icon="mdi:flag"
    class="max-w-xs"
    option:class="capitalize"
/>
```

## Accessibility

A native `<select>`, with the label linked by `for` and `aria-describedby` listing the description, help and error. Keyboard and screen reader support are the browser's own. An `aria-label` given to the select is translated: pass the key, `aria-label="Country"`, not `:aria-label="__('Country')"`.

## Behavior notes

- Old input from a failed submit selects the options that were chosen.
- The placeholder is selected whenever the value matches no option, so a stale value shows as empty instead of picking the first option.
- Option texts from `options` are translated.

## Related

- [Combobox](combobox.md): a select with search, chips for multiple values and custom option content.
- [Radio](radio.md): a few options shown at once.
- [Autocomplete](autocomplete.md): free text with suggestions.
