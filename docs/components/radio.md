# Radio

A radio button with its label, for picking one value from a small set that is shown all at once. `tk:radio.group` renders the whole set from data, under a legend.

```
tk:radio
tk:radio.group
└── tk:radio ...
```

## Usage

```blade
<tk:radio.group
    wire:model="plan"
    label="Plan"
    :options="['free' => 'Free', 'pro' => 'Pro', 'team' => 'Team']"
/>
```

```php live
public string $plan = 'pro';
```

A fieldset with "Plan" as its legend and three radio buttons, Pro selected. Choosing Team sets `$plan` to `'team'`. Arrow keys move the choice within the group.

### Written one by one

```blade
<tk:radio
    name="shipping"
    value="standard"
    label="Standard"
    description="5 to 7 days"
    checked
/>
<tk:radio
    name="shipping"
    value="express"
    label="Express"
    description="Next business day"
/>
```

Two radios sharing the `shipping` name, Standard selected, each with a description under its label. The form sends the value of the selected one.

### From data, with headings

```blade
<tk:radio.group
    name="region"
    label="Region"
    :options="['Americas' => ['us' => 'United States', 'br' => 'Brazil'], 'Europe' => ['de' => 'Germany', 'pt' => 'Portugal']]"
    required
/>
```

A heading per nested array, with its radios under it. `required` is passed to every radio, so the form cannot be sent without a choice.

### Radios in the group slot

```blade
<tk:radio.group
    label="Payment method"
    description="You can change it before each order."
>
    @foreach ($paymentMethods as $method)
        <div wire:key="payment-{{ $method['id'] }}">
            <tk:radio
                wire:model.live="payment"
                :value="$method['id']"
                :label="$method['name']"
                :description="$method['description']"
            />
        </div>
    @endforeach
</tk:radio.group>
```

```php live
public string $payment = 'card';

public array $paymentMethods = [
    ['id' => 'card', 'name' => 'Credit card', 'description' => 'Visa, Mastercard and American Express.'],
    ['id' => 'pix', 'name' => 'Pix', 'description' => 'Instant transfer, confirmed in seconds.'],
    ['id' => 'invoice', 'name' => 'Invoice', 'description' => 'Pay within 30 days. Business accounts only.'],
];
```

Radios written in a `@foreach` inside the group slot, each with its own `description`, all bound to one property: choosing Pix sets `$payment` to `'pix'`. The group's `description` goes under the legend.

### Colors and sizes

```blade
<div class="grid gap-6 sm:grid-cols-3">
    <tk:radio.group
        name="billing_sm"
        label="Small"
        size="sm"
        value="monthly"
        radio:color="blue"
        :options="['monthly' => 'Monthly', 'yearly' => 'Yearly']"
    />
    <tk:radio.group
        name="billing_md"
        label="Medium"
        value="monthly"
        radio:color="green"
        :options="['monthly' => 'Monthly', 'yearly' => 'Yearly']"
    />
    <tk:radio.group
        name="billing_lg"
        label="Large"
        size="lg"
        value="monthly"
        radio:color="violet"
        :options="['monthly' => 'Monthly', 'yearly' => 'Yearly']"
    />
</div>
```

`color` fills the selected radio and `size` scales the radios, the legend and the headings. On a group, props for the radios go through `radio:`.

### Alignment and disabled

```blade
@foreach (['left', 'right', 'justify-left', 'justify-right'] as $align)
    <tk:radio
        name="alignment"
        :value="$align"
        :$align
        :label="'Align '.$align"
        :checked="$align === 'left'"
    />
@endforeach
<tk:radio
    name="alignment"
    value="none"
    label="Unavailable"
    disabled
/>
```

`align` places the radio before the label, right after it or at the ends of the row; `disabled` blocks a single option.

### Cards

```blade
<tk:radio.group
    label="Plan"
    variant="cards"
    options:class="sm:grid-cols-3"
>
    <tk:radio
        name="plan"
        value="free"
        label="Free"
        description="Up to 3 projects."
    />
    <tk:radio
        name="plan"
        value="pro"
        label="Pro"
        description="Unlimited projects."
        checked
    />
    <tk:radio
        name="plan"
        value="team"
        label="Team"
        description="Shared workspaces."
    />
</tk:radio.group>
```

`variant="cards"` puts each option in a bordered tile; the checked one gets a dark border and a light background. The whole tile is the click target. The tiles stack in a grid: `options:class` gives it columns.

### Segmented

```blade
<tk:radio.group
    name="period"
    label="Period"
    variant="segmented"
    value="month"
    :options="['week' => 'Week', 'month' => 'Month', 'year' => 'Year']"
/>
```

`variant="segmented"` shows the options as one row of buttons on a gray track, as [`tk:tab.group`](tab.md) does with `segmented`: the radio circles are hidden and the checked option is the raised white one.

## Props

### `tk:radio`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `checked` | bool \| array | `false` | Selects the radio on the first render. An array selects it when it contains the radio's `value`. |
| `align` | string | `left` | Where the button sits next to the label: `left`, `right`, `justify-left` or `justify-right`, as on [`tk:checkbox`](checkbox.md#props). |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `description`, `help`, `value`, `size`, `color`...). `value` is what the form sends when the radio is selected. `wire:model` and `x-model` bind the selected `value`.

### `tk:radio.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `options` | array \| Collection \| LazyCollection \| enum class \| enum case \| model class \| model \| query | `null` | One radio per option: value as the key and label as the value; in a list, each item is both. Keyed nested arrays render a heading followed by their options. |
| `value` | string \| enum case | `null` | The value selected on the first render. |
| `label` | string \| slot | from the name | The legend of the group. |
| `description` | string \| slot | `null` | Text under the legend. |
| `size` | string | `md` | Passed to every radio, the legend and the headings. |
| `align` | string | `left` | Passed to every radio. |
| `variant` | string | `null` | `cards` (each option a bordered tile) or `segmented` (a row of buttons on a track, the circles hidden). Left out, a plain list. |

The attributes `option-value`, `option-label`, `option-group-label`, `option-group-children`, `option-group-children-value` and `option-group-children-label` tell how to read options that are arrays or models, as on [`tk:select`](select.md#props). A keyed array of arrays without `option-value`, `option-label` or `option-group-children` is read as groups, so records indexed by id need `option-label`.

`name`, `wire:model`, `x-model` and `required` are given to every radio. Without a `name`, the radios share a generated one, so they still form one group. Other props for the radios go through the `radio:` prefix (`radio:color="blue"`).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:radio` | default | The label, in place of `label`. |
| `tk:radio.group` | default | Radios written by hand, before those from `options`. |

## Customization

Classes and attributes on `tk:radio` go to the `<input>`; the parts take the prefixes of the [field props](../guides/shared-props.md#field-props), and:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `control:` | `tk:radio` | The box around the input. |
| `icon-area:` | `tk:radio` | The layer over the input that holds the dot. |
| `icon:` | `tk:radio` | The dot shown when it is checked. |
| `radio:` | `tk:radio.group` | Every radio of the group. |
| `heading:` | `tk:radio.group` | The headings of nested options. |
| `error:` | `tk:radio.group` | The validation message under the group. |
| `options:` | `tk:radio.group` | With a `variant`, the element around the options (`options:class="sm:grid-cols-3"`); with grouped options, the one around each group, under its heading. |

```blade
<tk:radio.group
    name="plan"
    :options="$plans"
    radio:color="blue"
    radio:align="justify-right"
    class="max-w-sm"
/>
```

## Accessibility

Native `<input type="radio">` elements with labels, grouped in a `<fieldset>` named by its legend. The validation message of the group is linked to the fieldset with `aria-describedby`, once, not under each radio. Arrow keys move the selection inside the group and Tab leaves it, as browsers do for radios with one name. Each radio gets `aria-invalid` while the group has an error. An `aria-label` given to a radio is translated.

## Behavior notes

- `cards` and `segmented` only restyle the options: they stay native radios, with the same keyboard (arrow keys, Tab) and the same names for screen readers. In `segmented` the circle is visually hidden, not removed, and the focus shows as an outline around the option.
- With grouped options, a variant gives each group its own grid or track under its heading, so a heading always takes a whole row; the slot's options go with the first options that have no group.
- The variants style the options from the group, so radios written in the slot get them too, even inside a wrapper (a `<div wire:key>` of a loop).

- Old input from a failed submit selects the radio that was chosen.
- A group with no options and no slot content renders nothing.

## Related

- [Checkbox](checkbox.md): picking any number of values.
- [Select](select.md), [Combobox](combobox.md): picking one value from a longer list.
- [Toggle](toggle.md): a button that stays pressed, for one on/off choice.
