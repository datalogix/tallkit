# Submit

A form's submit button: a [`tk:button`](button.md) with `type="submit"` and a "Send" label, translated. While the form is being sent it shows a spinner and blocks further clicks.

## Usage

```blade
<form wire:submit="save">
    <tk:input wire:model="name" />

    <tk:submit
        label="Save"
        variant="primary"
    />
</form>
```

```php live
public string $name = 'Ana Souza';

public ?string $savedName = null;

public function save(): void
{
    $this->savedName = $this->name;
}
```

A primary "Save" button. Clicking it, or pressing Enter in the field, submits the form; until the request ends, the label gives place to a spinner, the button keeps its width and is disabled, so the form is not sent twice.

### Default label

```blade
<tk:submit />
```

A "Send" button (translated). [`tk:form`](form.md) adds one like it, full width, when the form has no submit button of its own.

### Content in the slot

```blade
<tk:submit>
    Send <strong>now</strong>
</tk:submit>
```

The slot takes the place of `label` and can hold markup.

### Variants, sizes and icons

```blade
<tk:submit
    label="Create account"
    variant="primary"
    icon-trailing="mdi:arrow-right"
/>
<tk:submit
    label="Approve"
    variant="filled"
    color="green"
    icon="mdi:check"
/>
<tk:submit
    label="Delete"
    variant="danger"
    size="sm"
    icon="mdi:trash-can-outline"
/>
<tk:submit
    label="Send"
    size="lg"
    icon="mdi:send"
/>
```

Every [`tk:button`](button.md#props) prop passes through: `variant`, `color`, `size`, `icon` and `icon-trailing`.

### Loading and disabled

```blade
<form
    wire:submit="send"
    class="flex gap-2"
>
    <tk:submit
        label="Dots spinner"
        loading="dots"
    />
    <tk:submit
        label="No spinner"
        :loading="false"
    />
    <tk:submit
        label="Disabled"
        disabled
    />
</form>
```

```php live
public ?string $sentAt = null;

public function send(): void
{
    usleep(800_000);

    $this->sentAt = now()->format('H:i:s');
}
```

While the form is sent, "Dots spinner" shows the `dots` spinner in place of its label and "No spinner" keeps its label; both are disabled until the request ends. "Disabled" was rendered `disabled`, so it can't be clicked and shows no spinner.

## Props

### `tk:submit`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `Send` | The button text, translated. The default slot takes its place. |

Also accepts every prop of [`tk:button`](button.md#props) (`variant`, `size`, `icon`, `loading`...) and the [element props](../guides/shared-props.md#element-props).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:submit` | default | The button content, in place of `label`. |

## Customization

As [`tk:button`](button.md#customization): classes and attributes go to the `<button>`.

```blade
<tk:submit
    label="Create account"
    class="w-full"
    icon-trailing="mdi:arrow-right"
/>
```

## Accessibility

A native `<button type="submit">`, named by its slot or its label: the default "Send" applies only without a slot, so it never replaces the slot's text as the name. The spinner is hidden from screen readers.

## Behavior notes

- Outside Livewire, a submitted form disables its submit buttons until the page changes, so a double click does not send it twice; they come back after 10 seconds, or when the user returns to the page with the browser's back button. `data-tallkit-allow-resubmit` on the form, or on the clicked button, turns this off, and a form with a `target` other than `_self` is left alone.
- A button disabled when the page renders (`disabled`, `:disabled`, `x-bind:disabled`) shows no spinner.
- `:loading="false"` turns the spinner off.

## Related

- [Button](button.md): the button it is built on.
- [Form](form.md): adds a submit button by itself.
