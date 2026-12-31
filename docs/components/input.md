# Input

A text field with its label, description, help text and validation error. It guesses the input type and an input mask from the field name, binds itself to the Livewire property of the same name, and can carry icons, a clear button, a copy button or a show-password button inside the box.

## Usage

```blade
<tk:input name="email" />
```

An "Email" label over a `type="email"` input. Inside a Livewire component with a public `$email` property, the input is bound to it with `wire:model`; after a failed validation, the message shows under the field in red and the input gets a red border and `aria-invalid="true"`.

### Bound to Livewire

```blade
<tk:input
    wire:model.live.debounce.300ms="search"
    icon="mdi:magnify"
    placeholder="Search..."
    :label="false"
    aria-label="Search"
    loading
/>
```

```php live
public string $search = '';
```

A search box with a magnifier at the start and no visible label. `$search` receives the text 300 ms after the user stops typing, and a spinner shows at the end of the box while the request runs.

### Label and texts

```blade
<tk:input
    name="company"
    label="Company"
    description="The legal name, as shown on invoices."
    help="You can change it later in the settings."
    badge="Optional"
    info="Used on every document we send."
    placeholder
/>
```

"Company" with an "Optional" badge and a help icon, the description between the label and the box, and the help text under the box. `placeholder` set to `true` repeats the label inside the empty box.

### Masks and types from the name

```blade
<tk:input name="cpf" />
<tk:input name="phone" />
<tk:input name="birth_date" />
<tk:input name="password" />
```

With the `pt_BR` masks of the default config: the CPF field formats what is typed as `999.999.999-99`, the phone one as `(99) 999999999` with a `tel` keyboard, the birth date is a `type="date"` input, and the password field has an eye button that shows and hides the text. `type` and `mask` given on the tag take precedence.

The credit card `autocomplete` tokens bring their own limits, whatever the name and the locale: `cc-number` takes up to 19 digits in groups of four (`9999 9999 9999 9999 999`), `cc-exp` takes `MM/YY` (`99/99`), `cc-csc` up to 4 digits (`9999`), and `cc-name` gets `maxlength="26"`, the length printed on a card. A `mask` or `maxlength` on the tag replaces them.

### A mask of your own

```blade
<tk:input
    name="zip_code"
    mask="99999-999"
    placeholder="00000-000"
/>
```

What is typed is formatted as five digits, a dash and three digits, with a numeric keyboard on phones. A `mask` on the tag takes precedence over the one guessed from the name.

### Extras inside the box

```blade
<tk:input
    name="api_key"
    :value="$key"
    readonly
    copyable
/>
<tk:input
    name="price"
    prefix="R$"
    suffix=",00"
/>
<tk:input
    name="code"
    clearable
    kbd="/"
/>
```

```php live
public function with(): array
{
    return ['key' => 'sk_live_51HxQe2d8f7a9c0b1'];
}
```

The first has a copy button that writes the key to the clipboard; the second, attached "R$" and ",00" blocks before and after the box; the third, an "x" that empties it (shown only while there is text) and a `/` key hint.

### Number with steppers

```blade
<tk:input
    wire:model="guests"
    stepper
    min="1"
    max="12"
/>
<tk:input
    wire:model="weight"
    stepper
    step="0.25"
    min="0"
    suffix="kg"
/>
```

```php live
public int $guests = 2;

public float $weight = 1.5;
```

A number box with a minus and a plus button at its end. A click steps the value by `step`, holding a button keeps stepping, and the minus button is disabled at `min` (the plus at `max`). The first field gives `$guests` whole numbers from 1 to 12; the second steps `$weight` by a quarter (1.5, 1.75, 2...). A number typed past `min` or `max` is brought back to it when the field loses focus or Enter is pressed, before `wire:model` (with `.blur`, `.change` or `.live`), `x-model` or the form gets it.

### Trailing icon

```blade
<tk:input
    name="website"
    icon="mdi:web"
    icon-trailing="mdi:open-in-new"
    placeholder="https://example.com"
/>
```

A globe at the start of the box and an "open in new" icon at its end: `icon-trailing` places an icon after the input as `icon` does before it.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl'] as $size)
    <tk:input
        :$size
        name="customer_{{ $size }}"
        :label="false"
        aria-label="Customer ({{ $size }})"
        placeholder="Customer ({{ $size }})"
        icon="mdi:account"
    />
@endforeach
```

`size` scales the text, the padding and the icons together, from `xs` to `3xl`.

### Validation

```blade
<form
    wire:submit="save"
    class="grid gap-4"
>
    <tk:input
        name="customer_name"
        help="At least 3 characters."
    />

    <tk:button
        type="submit"
        icon="mdi:content-save"
        label="Save customer"
    />
</form>
```

```php live
public string $customer_name = '';

public function save(): void
{
    $this->validate(['customer_name' => 'required|min:3']);
}
```

Saving with fewer than 3 characters shows the message under the field in red, turns the box red and gives the input `aria-invalid="true"`. The message goes away on the next successful save.

### Other types

```blade
<tk:input
    type="file"
    name="avatar"
/>
<tk:input
    type="checkbox"
    name="terms"
    label="I accept the terms"
/>
<tk:input
    type="range"
    name="volume"
/>
```

`file`, `checkbox`, `radio`, `range`, `submit`, `reset` and `button` render [`tk:upload`](upload.md), [`tk:checkbox`](checkbox.md), [`tk:radio`](radio.md), [`tk:slider`](slider.md), [`tk:submit`](submit.md) or [`tk:button`](button.md) in its place, with the same name and attributes.

## Props

### `tk:input`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `type` | string | from the name | The input type. Guessed from the name when not given: `email`, `url` (website, social links), `tel` (phone, whatsapp), `password`, `date` (date, `_on`), `datetime-local` (datetime, `_at`), `time`, `color`, `file` (image, photo, file...). Otherwise `text`. |
| `mask` | string \| false | from the name | An Alpine `x-mask` pattern (`9` digit, `a` letter, `*` any), or the name of a configured mask (`cpf`). Guessed from the name, the type or a credit card `autocomplete` token for `text` and `tel` inputs. `false` turns it off. |
| `clearable` | bool | `false` | Adds a button that empties the field; `clearable:label` is its text. A string in `clearable` is still read as the text (deprecated). |
| `copyable` | bool \| string | `false` | Adds a button that copies the value. A string is its `label`. |
| `viewable` | bool \| string | `true` for passwords | Adds a button that shows and hides a password. A string is its `label`, shown in place of the tooltip. |
| `stepper` | bool | `false` | Adds a minus and a plus button at the end of the box that step the value by `step` (1 by default), between `min` and `max`, and makes the type `number` when none is given. |
| `old` | bool | `true` | Takes the old input of a failed submit as the value. `false` keeps `value`. Passwords never get it back. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `description`, `help`, `prefix`, `suffix`, `placeholder`, `value`, `size`...) and the [field control props](../guides/shared-props.md#field-control-props) (`icon`, `iconTrailing`, `kbd`, `prepend`, `append`, `loading`). `wire:model` and `x-model` bind the value as a string.

### `tk:input.stepper`

The pair of minus and plus buttons, for a number input of your own inside a field control. Takes `size`; `decrease:` and `increase:` attributes go to each button.

### `tk:input.viewable`

The show-password button, for an input of your own inside a field control. Takes the [element props](../guides/shared-props.md#element-props).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:input` | default | The initial value, in place of `value`. |

The field props that take a slot (`label`, `description`, `help`, `prefix`...) work as named slots.

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:input` | `viewed` | `{ viewed }`, whether the password is now shown | The show-password button was clicked. Dispatched on the input; bubbles. Submitting the form hides the password again without dispatching it. |
| `tk:input` | `cleared` | | The clear button emptied the field. Dispatched on the input; bubbles. |
| `tk:input` | `copied` / `failed` | | The copy button copied the value, or could not. Dispatched on the input; bubbles. |

With Alpine:

```blade
<div x-data="{ shown: false }">
    <tk:input
        type="password"
        name="password"
        viewable
        @viewed="shown = $event.detail.viewed"
    />
</div>
```

Calling a Livewire action:

```blade
<tk:input
    name="token"
    copyable
    @copied="$wire.logCopy()"
/>
```

## Customization

Classes on the tag go to the box (the field control) when there is anything inside it besides the input, otherwise to the input itself. Other attributes go to the `<input>`. Besides the prefixes of the [field props](../guides/shared-props.md#field-props) and the [field control props](../guides/shared-props.md#field-control-props):

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `input:` | `tk:input` | Classes for the `<input>` itself (`input:class`). |
| `clearable:` | `tk:input` | The clear button. |
| `copyable:` | `tk:input` | The copy button. |
| `viewable:` | `tk:input` | The show-password button. |
| `stepper:` | `tk:input` | The pair of stepper buttons; `stepper:decrease:` and `stepper:increase:` reach each button (`stepper:increase:class="text-green-600"`). |

```blade
<tk:input
    name="search"
    icon="mdi:magnify"
    class="max-w-xs"
    input:class="font-mono"
    clearable:tooltip="Clear search"
/>
```

## Accessibility

The label is a `<label for>` pointing to the input, and `aria-describedby` lists the description, the help text and the validation error. An invalid field has `aria-invalid="true"`. The buttons inside the box have accessible names (translated "Clear", "Copy", "Toggle password visibility"), and the show-password button has `aria-pressed`. An `aria-label` given to the input is translated: pass the key, `aria-label="Search"`, not `:aria-label="__('Search')"`.

With `stepper`, the input stays a native `<input type="number">`, which screen readers announce as a spin button with its value, `min` and `max`. The minus and plus buttons ("Decrease" and "Increase", translated) are out of the tab order, as on a native spin button: the keyboard steps the focused input instead.

| Key | Action |
|-----|--------|
| `ArrowUp` / `ArrowDown` | Steps the value up or down by `step`. |
| `Shift` + `ArrowUp` / `ArrowDown` | Steps by ten times `step`. |
| `PageUp` / `PageDown` | Steps by ten times `step`. |

## Behavior notes

- Inside Livewire, a field with a `name` and no `wire:model` is bound to the public property with the same name, when the component has it; `:wire-model="false"` turns that off. `value` and the slot are ignored there: the property is the value.
- `date`, `datetime-local`, `time` and `month` values outside Livewire are converted to the format the browser expects (`2026-10-14`, `2026-10-14T10:30`...), so a `Carbon` or a date string like `2026-10-14 10:30:00` works as `value`. Dates and date-time strings with an offset are shown in `app.timezone` (a `Carbon` in UTC is converted first); a string without an offset is kept as it is.
- A digit-only mask on a `text` input sets `inputmode="numeric"`, for a numeric keyboard on phones.
- The masks guessed from the name come from `config('tallkit.masks')`, per locale, and follow the app's locale.
- With `stepper`, a step goes from the nearest multiple of `step` counted from `min` (or 0), as the browser's own arrows do, and keeps the decimals of `step` (0.1 + 0.2 gives 0.3); an empty field starts from 0, brought into `min` and `max`. `step="any"` steps by 1. Each step dispatches `input` and `change` on the input, so `wire:model`, `wire:model.live`, `x-model` and a plain form submit all get the value; while a button is held, `change` waits until it is released. A disabled or read-only input dims the buttons and ignores them. The buttons follow a value set by `x-model`, a Livewire update, a form reset or a script (`value`, `valueAsNumber`, `stepUp()`, `stepDown()`) too.
- A number input shows and takes the decimal separator of the browser's language, not the app's locale, and always sends the value with a dot (`1.5`). For an amount in the app's format, use [`tk:money`](money.md).
- Showing a password survives Livewire updates: the type stays `text` until the button is clicked again or its form is submitted (it is sent as a password, so password managers still offer to save it).

## Related

- [Textarea](textarea.md): multi-line text.
- [Select](select.md), [Combobox](combobox.md), [Autocomplete](autocomplete.md): choosing from options.
- [Field](field.md): the label, help and error layout around it, for controls of your own.
- [Clearable](clearable.md), [Copyable](copyable.md): the buttons it places inside the box.
