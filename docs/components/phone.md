# Phone

An international phone number field: a country picker with the flag and the calling code, and the number typed after it. The value is the full number in E.164 (`+5511987654321`).

## Usage

```blade
<tk:phone
    wire:model="phone"
    label="Phone"
/>
```

```php live
public ?string $phone = null;
```

A field with "🇧🇷 +55" and a small chevron at its start, then the number. The country starts as the one of the app's locale (`pt_BR` gives Brazil, `en` the United States), unless `tallkit.phone.country` sets another. Clicking the code opens the list of countries, in the app's language, with their flags and codes. Typing `11 98765-4321` sets `$phone` to `'+5511987654321'`; a number that starts with `+` selects its country.

### Fewer countries

```blade
<tk:phone
    wire:model="phone"
    country="pt"
    :countries="['pt', 'br', 'ao', 'mz']"
/>
```

```php live
public ?string $phone = null;
```

Only Portugal, Brazil, Angola and Mozambique in the list, starting on Portugal.

### In a classic form

```blade
<tk:phone
    name="phone"
    value="+351912345678"
/>
```

Outside Livewire the form sends the full number under `phone`, and `value` (or the old input after a failed submit) fills the field and picks its country.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `country` | string | the locale's | The country selected first, as its two-letter code. Without it, `tallkit.phone.country` from the [config](../getting-started/configuration.md#config-file) applies, else the app locale's region, else the United States. |
| `countries` | array | all | The codes of the countries in the list. |
| `value` | string | `null` | The full number, without `wire:model` or `x-model`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |

Also accepts the props of [Input](input.md) (`label`, `description`, `help`, `placeholder`, `disabled`, `readonly`...). `wire:model` and `x-model` bind the full number, or `null` when the field is empty. `wire:model` takes the modifiers of a text input (`.blur`, `.change`, `.live`, `.live.blur`, `.live.debounce.500ms`); blur is when the focus leaves both the country and the number.

## Customization

Classes and attributes go to the field as on [Input](input.md). `country:` reaches the country `<select>`.

```blade
<tk:phone
    wire:model="phone"
    country:aria-label="Calling code"
/>
```

## Accessibility

The country picker is a native `<select>` named "Country", over the flag and code it shows, so the keyboard and screen readers use it as any select. The number is an `<input type="tel">` with its label. With `disabled` or `readonly` the country select is disabled too.

## Behavior notes

- The number is not validated: check it on the server (`regex:/^\+[1-9]\d{6,14}$/`, or a package such as `propaganistas/laravel-phone`).
- A leading 0 typed in the number (the trunk prefix) is dropped, except for Italy, San Marino and Vatican City, where it is part of the number.
- Countries that share a code (+1, +44, +7) keep the one selected when the number arrives from the server; when another is selected, the number goes to the code's main country (the United States for +1, the United Kingdom for +44, Russia for +7).
- A full number pasted or autofilled in the box (`+351 912 345 678`) selects its country and keeps only the local digits. The box has `autocomplete="tel"` (the full number: `tel-national` is not valid on a `type="tel"` input).
- The country and local number of `value` (or of the old input) are rendered by the server, so a form reset brings them back.
- The number has no mask: the locale's `tel` mask in `tallkit.masks` (`(99) 999999999` in `pt_BR`) fits one country and would cut longer numbers of others. Pass `mask` to set one yourself.
- The flags are emoji: on Windows they show as the two letters of the country.

## Related

- [Flag](flag.md): a country's flag as an image.
- [Input](input.md): a plain text or `tel` field.
