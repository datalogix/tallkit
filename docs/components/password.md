# Password

A password field with the usual defaults filled in: named `password`, labelled "Password", `autocomplete="current-password"`, the label as placeholder, and a button that shows and hides what was typed. It is a [`tk:input`](input.md) of type `password`.

## Usage

```blade
<tk:password />
```

A "Password" label over a masked input with "Password" as placeholder and an eye button at the end. Inside a Livewire component with a `$password` property, the field is bound to it. Password managers offer the saved password.

### New password

```blade
<tk:password
    name="password"
    autocomplete="new-password"
    label="New password"
    help="At least 8 characters."
/>
<tk:password
    name="password_confirmation"
    autocomplete="new-password"
    label="Confirm password"
/>
```

`autocomplete="new-password"` makes password managers offer a generated password instead of a saved one. Every default except `type` can be replaced on the tag; with `wire:model` or `x-model` the default `name` is the bound property.

### Forgot password link

```blade
<tk:password
    name="current_password"
    label="Current password"
>
    <x-slot:labelAppend>
        <tk:link
            href="/forgot-password"
            label="Forgot your password?"
            class="ms-auto text-sm"
        />
    </x-slot:labelAppend>
</tk:password>
```

The `labelAppend` slot puts the "Forgot your password?" link on the label's row, pushed to its end by `ms-auto`.

### Without the eye button

```blade
<tk:password
    name="pin"
    label="PIN"
    :viewable="false"
/>
```

`viewable` set to `false` removes the show-password button: what is typed always stays masked.

### Icon and size

```blade
<tk:password
    name="vault_password"
    label="Vault password"
    icon="mdi:lock"
    size="lg"
    help="Used to unlock your saved cards."
/>
```

A larger field with a lock at the start of the box and the help text under it: the field props of `tk:input` (`icon`, `size`, `help`...) work here too.

### Viewed event

```blade
<tk:password
    wire:model="password"
    x-on:viewed="$wire.$set('shown', $event.detail.viewed)"
/>
```

```php live
public string $password = '';

public bool $shown = false;
```

Clicking the eye button dispatches `viewed` on the input, with `{ viewed }` in its detail: whether the password is now shown. Here it sets `$shown`. Submitting the form hides the password again without dispatching it.

## Props

### `tk:password`

Takes every prop of [`tk:input`](input.md#props) and the [field props](../guides/shared-props.md#field-props). Its defaults:

| Prop / attribute | Default |
|------------------|---------|
| `name` | `password` |
| `type` | `password` |
| `autocomplete` | `current-password` |
| `placeholder` | `true` (the label) |
| `viewable` | `true` |

## Slots

The named slots of [`tk:input`](input.md#slots) (the default slot is not used), such as `labelAppend` for a "Forgot your password?" link (see [Forgot password link](#forgot-password-link)).

## Customization

As [`tk:input`](input.md#customization), including `viewable:` for the show-password button.

```blade
<tk:password
    viewable:tooltip="Show password"
    input:class="font-mono"
/>
```

## Accessibility

A labelled `<input type="password">`. The show-password button has a name and `aria-pressed`, and switching it changes only the input's type, so the value and the focus stay.

## Behavior notes

- Old input from a failed submit never fills a password field.
- A shown password is hidden again when its form is submitted, so password managers can still save it.

## Related

- [Input](input.md): the input it is built on.
- [Layout](layout.md): `tk:layout.auth`, the centered layout for the sign-in and sign-up forms this field usually goes in.
