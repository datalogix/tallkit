# Form

A `<form>` that takes care of the wiring around the fields: the Livewire action or the URL, the CSRF token and method spoofing, a submit button, the session flash message, the error summary, focus on the first invalid field and a toast after submitting. `tk:form.card` and `tk:form.section` are the same form laid out inside a card or a titled section, and `tk:form.actions` is the row of buttons that ends a page form, kept within reach at the bottom of long forms.

```
tk:form
tk:form.card
tk:form.section
tk:form.actions
```

## Usage

```blade
<tk:form wire:submit="save">
    <tk:input
        wire:model="name"
        label="Name"
    />
    <tk:input
        wire:model="email"
        label="Email"
    />
</tk:form>
```

```php live
public string $name = '';

public string $email = '';

public function save(): void
{
    $this->validate(['name' => 'required', 'email' => 'required|email']);

    // ...
}
```

Two fields and a full-width "Send" button under them. Submitting with empty fields shows the validation messages under each field, moves the focus to Name, and shows an error toast. Fields with errors are cleared of their red state as soon as the form is sent again.

### Success message

```blade
<tk:form
    wire:submit="saveProfile"
    success-message="Profile saved."
>
    <tk:input
        wire:model="name"
        label="Name"
    />

    <tk:submit label="Save" />
</tk:form>
```

```php live
public string $name = '';

public function saveProfile(): void
{
    $this->validate(['name' => 'required']);

    // ...
}
```

After a submit without validation errors a success toast says "Profile saved.". The form already has a submit button, so it does not add its own.

### Error summary

```blade
<tk:form
    wire:submit="findOrder"
    error-group
    :toast="false"
    submit:label="Find order"
>
    <tk:input
        wire:model="orderNumber"
        label="Order number"
    />
    <tk:input
        wire:model="email"
        label="Email"
    />
</tk:form>

<tk:form
    wire:submit="openTicket"
    error-group="only"
    :toast="false"
    submit:label="Open ticket"
>
    <tk:input
        wire:model="subject"
        label="Subject"
    />
    <tk:input
        wire:model="contactEmail"
        label="Email"
    />
</tk:form>
```

```php live
public string $orderNumber = '';

public string $email = '';

public string $subject = '';

public string $contactEmail = '';

public function findOrder(): void
{
    $this->validate(['orderNumber' => 'required', 'email' => 'required|email']);

    // ...
}

public function openTicket(): void
{
    $this->validate(['subject' => 'required', 'contactEmail' => 'required|email']);

    // ...
}
```

`error-group` lists every validation error in a summary at the top, and the messages still show under the fields. Set to `only`, as in the second form, it shows the summary alone. `:toast="false"` leaves out the error toast, since the summary already says what went wrong.

### Session alert

```blade
<tk:form
    wire:submit="sendInvoice"
    :toast="false"
    submit:label="Send invoice"
    submit:icon="mdi:email-fast-outline"
>
    <tk:input
        wire:model="invoiceEmail"
        label="Customer email"
        type="email"
    />
</tk:form>
```

```php live
public string $invoiceEmail = '';

public ?string $sentTo = null;

public function sendInvoice(): void
{
    $this->validate(['invoiceEmail' => 'required|email']);

    $this->sentTo = $this->invoiceEmail;

    session()->flash('status', 'Invoice sent to '.$this->invoiceEmail.'.');
}
```

A message flashed to the session under `status` shows as an alert at the top of the form: after sending, "Invoice sent to ..." appears above the field. `alert` set to `false` removes it, and `alert:name` reads another session key.

### A classic form, without Livewire

```blade
<tk:form
    route="profile.update"
    method="put"
>
    <tk:input
        name="name"
        label="Name"
    />
    <tk:upload name="avatar" />
</tk:form>
```

A `<form method="POST">` to the `profile.update` route, with the CSRF token and `_method=PUT`. A file input inside makes it `multipart/form-data`. After a redirect back with errors, the page loads with the focus on the first invalid field, and a flashed `status` message shows as an alert at the top.

### In a card or a section

```blade
<tk:form.section
    wire:submit="saveProfile"
    title="Profile"
    description="How others see you on the site."
>
    <tk:input
        wire:model="name"
        label="Name"
    />
</tk:form.section>

<tk:form.card
    wire:submit="updatePassword"
    title="Password"
>
    <tk:input
        type="password"
        wire:model="password"
        label="New password"
    />
</tk:form.card>
```

```php live
public string $name = '';

public string $password = '';

public function saveProfile(): void
{
    $this->validate(['name' => 'required']);

    // ...
}

public function updatePassword(): void
{
    $this->validate(['password' => 'required|min:8']);

    // ...

    $this->reset('password');
}
```

The first is a section with the title and description beside the fields (above them on small screens); the second, the fields inside a card with the title in its header. Both behave as `tk:form`.

### Card header

```blade
<tk:form.card
    wire:submit="saveBillingEmail"
    title="Billing"
    description="Where we send your invoices."
    icon="mdi:email-outline"
    submit:label="Update email"
    success-message="Email updated."
>
    <tk:input
        wire:model="billingEmail"
        label="Billing email"
        type="email"
    />
</tk:form.card>
```

```php live
public string $billingEmail = '';

public function saveBillingEmail(): void
{
    $this->validate(['billingEmail' => 'required|email']);

    // ...
}
```

`tk:form.card` passes `description` and `icon` to the card header, next to the title. After a valid email, a success toast says "Email updated.".

### A filter bar

```blade
<tk:form
    inline
    wire:submit="$refresh"
>
    <tk:input
        wire:model="search"
        label="Search"
    />
    <tk:select
        wire:model="status"
        label="Status"
        :options="$statuses"
    />
    <tk:submit label="Filter" />
</tk:form>
```

```php live
public string $search = '';

public string $status = 'active';

public array $statuses = ['active' => 'Active', 'inactive' => 'Inactive'];
```

The fields side by side, each at least 12rem wide and sharing the line, wrapping on narrow screens; the button keeps its own width and lines up with the bottom of the fields.

### View mode

```blade
<tk:form.section
    :readonly="! $editing"
    wire:submit="saveOrder"
    title="Order"
>
    <tk:input
        wire:model="number"
        label="Number"
    />
    <tk:select
        wire:model="status"
        label="Status"
        :options="$statuses"
    />
</tk:form.section>

<tk:switch
    wire:model.live="editing"
    label="Edit order"
/>
```

```php live
public bool $editing = false;

public string $number = '#1042';

public string $status = 'active';

public array $statuses = ['active' => 'Active', 'inactive' => 'Inactive'];

public function saveOrder(): void
{
    $this->validate(['number' => 'required', 'status' => 'required']);

    // ...

    $this->editing = false;
}
```

With `readonly` the same form shows the values without letting them change: every control is locked, at full opacity and with the normal cursor, and the submit buttons are hidden (the added one is not rendered). Turning on the "Edit order" switch sets `$editing` and gives back the editable form, with its "Send" button; saving locks it again.

### Actions bar

```blade
<tk:form wire:submit="publishPost">
    <tk:input
        wire:model="headline"
        label="Headline"
    />
    <tk:textarea
        wire:model="body"
        label="Body"
        rows="12"
    />
    <tk:input
        wire:model="slug"
        label="Slug"
    />
    <tk:form.actions
        label="Publish"
        icon="mdi:send"
        cancel="/"
    >
        <tk:button
            variant="ghost"
            wire:click="saveDraft"
            label="Save draft"
        />
    </tk:form.actions>
</tk:form>
```

```php live
public string $headline = '';

public string $body = '';

public string $slug = '';

public function publishPost(): void
{
    $this->validate(['headline' => 'required', 'body' => 'required', 'slug' => 'required']);

    // ...
}

public function saveDraft(): void
{
    // ...
}
```

`tk:form.actions` ends a page form with its row of buttons: the slot ("Save draft"), a "Cancel" link to `/` and the "Publish" submit button, at the end of the line. In a form taller than the screen, the row sticks to the bottom of the screen while its own place is below it, and gets a top border, a shadow and the page background only while stuck; scrolled to the end of the form, it sits in its place again. Its submit button counts as the form's, so `tk:form` adds no "Send" of its own.

### Actions in a modal

```blade
<tk:modal
    name="cancel-order"
    title="Cancel order"
>
    <x-slot:trigger>
        <tk:button label="Cancel order" />
    </x-slot:trigger>

    <tk:form wire:submit="cancelOrder">
        <tk:textarea
            wire:model="reason"
            label="Reason"
            rows="3"
        />
        <tk:form.actions
            label="Cancel order"
            submit:variant="danger"
            cancel
            cancel:label="Keep it"
        />
    </tk:form>
</tk:modal>
```

```php live
public string $reason = '';

public function cancelOrder(): void
{
    $this->validate(['reason' => 'required']);

    $this->reset('reason');
}
```

`cancel` written alone makes "Keep it" a button that closes the modal, without sending the form. On a small screen the buttons stack at full width, "Cancel order" on top. A bare `cancel` only works inside a [modal](modal.md): elsewhere the button has no modal to close and does nothing, so give a page form the URL to go back to (`cancel="/orders"`).

## Props

### `tk:form`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `action` | string | from `wire:submit` | Inside Livewire, the method called on submit (`wire:submit` is set for you, `submit` when there is neither). Outside it, the URL or route name the form posts to; the current URL by default. |
| `route` | string | `null` | A route name for the URL, outside Livewire. |
| `method` | string | `post` | `get`, `post`, `put`, `patch` or `delete`. Outside Livewire, the last three are sent as `POST` with a `_method` field; inside it the form is `GET` or `POST`. |
| `enctype` | string | auto | The encoding, outside Livewire. Set to `multipart/form-data` when the form holds a file input. |
| `readonly` | bool | `false` | Locks every control inside in a disabled `<fieldset>`, keeps them readable (full opacity, normal cursor), hides the submit buttons and adds none. Disabled controls are not sent with the form. |
| `inline` | bool | `false` | Lays the fields and buttons out in a row that wraps, for a filter bar. The session alert and the error summary keep a line of their own, and the added submit button is not full width. |
| `submit` | bool | `true` | Adds a full-width "Send" button at the end when the form has no submit button of its own. `false` never adds it. |
| `alert` | bool \| slot | `true` | Shows the flashed session message (`status`) as an alert at the top. `false` removes it; a slot is the alert's body. |
| `errorGroup` | bool \| string | `false` | Shows a summary of all validation errors at the top. `only` shows only the summary, hiding the messages under the fields. |
| `errorBag` | string | `default` | The error bag the fields inside read their messages from. |
| `focusError` | bool | `true` | Moves the focus to the first invalid field after a failed submit; outside Livewire, also on page load when there are errors. |
| `clearErrorsOnSubmit` | bool | `true` | Clears the error state of the fields when the form is sent, inside Livewire. |
| `toast` | bool \| string | `error` | Which toasts show after a Livewire submit: `error`, `success`, `true` for both, `false` for none. With `successMessage` the default is `true`. |
| `errorMessage` | string | `There was an error submitting the form.` | The text of the error toast. |
| `successMessage` | string | `Form submitted successfully.` | The text of the success toast; setting it also turns that toast on. |

### `tk:form.card`

Every prop of `tk:form`, plus the card's: `title`, `subtitle`, `description`, `header`, `footer`, `prepend`, `append`, `actions` and `size`. See [Card](card.md).

### `tk:form.section`

Every prop of `tk:form`, plus the section's: `title`, `subtitle`, `description`, `prepend`, `append`, `actions`, `separator` and `size`.

### `tk:form.actions`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string | `Send` | The text of the submit button. |
| `icon` | string | `null` | The icon of the submit button. |
| `cancel` | string \| bool | `null` | The URL of the "Cancel" link, shown only when set. `true` (`cancel` written alone) makes it a button that closes the [modal](modal.md) the form is in, and stacks the buttons on small screens, the submit button on top; it only works inside a modal, so outside one pass a URL. |
| `sticky` | bool | `true` | Sticks the row to the bottom of the screen while its place is below it. `false` leaves it in its place. |
| `disabled` | bool | `false` | Disables the submit button; the other buttons stay usable. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:form` | default | The fields and buttons. |
| `tk:form` | `alert` | The body of the session alert. |
| `tk:form.card`, `tk:form.section` | default | The fields and buttons. |
| `tk:form.card`, `tk:form.section` | `alert` | The body of the session alert. |
| `tk:form.actions` | default | Other buttons, before the "Cancel" link and the submit button. |

The card and section slots (`header`, `footer`, `actions`...) work as on those tags.

## Customization

Classes and attributes on `tk:form` go to the `<form>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `submit:` | `tk:form`, `tk:form.card`, `tk:form.section` | The added submit button (`submit:label="Save"`). |
| `alert:` | `tk:form`, `tk:form.card`, `tk:form.section` | The session alert (`alert:name="billing"` reads another key). |
| `error-group:` | `tk:form`, `tk:form.card`, `tk:form.section` | The error summary. |
| `card:` | `tk:form.card` | The card, and its own prefixes (`card:title:`...); `icon`, `badge`, `image` and the card's prefixes (`title:`, `actions:`...) also reach it written as they are. |
| `section:` | `tk:form.section` | The section, and its own prefixes. |
| `submit:` | `tk:form.actions` | Its submit button (`submit:variant="danger"`). Any attribute of a [Submit](submit.md) works with the prefix, Alpine and Livewire ones too: `submit:x-bind:disabled="! agreed"`, `submit:wire:loading.attr="disabled"`. |
| `cancel:` | `tk:form.actions` | The "Cancel" link, or the button that closes the modal (`cancel:label="Back"`). |

Classes and attributes on `tk:form.actions` go to the row, except `disabled`, which goes to the submit button; anything else meant for the submit button takes the `submit:` prefix. While stuck it has a `data-stuck` attribute, for the `data-stuck:` variant.

```blade
<tk:form
    wire:submit="save"
    class="max-w-lg"
    submit:label="Save"
    submit:variant="primary"
    alert:name="profile"
>
    <tk:input
        wire:model="name"
        label="Name"
    />
</tk:form>
```

## Accessibility

A native `<form>` with a native submit button, so Enter in a field submits it. After a failed submit the focus moves to the first invalid field, scrolled into the middle of the screen (without smooth scrolling when the user prefers reduced motion), where its error is announced through `aria-describedby`.

The stuck `tk:form.actions` does not hide the focused field: a field that gets the focus under it (with Tab, or a click on its label) is scrolled up above it.

## Behavior notes

- Inside Livewire, the error and success toasts follow the submit action only: other requests made by the page do not show them.
- A submit counts as failed when the response has validation errors or the server marked a field inside invalid. A mark set in the browser (a wrong typed date in a `novalidate` form) stays on its field but does not turn a successful submit into an error toast.
- The "Send" button is added only when no element with `type="submit"` is in its content.
- Outside Livewire, `GET` forms carry no CSRF token.
- Inside Livewire the form still has a method (`POST` unless `get`), so a submit before Livewire loads does not put the fields in the URL.
- Outside Livewire, the submit buttons are disabled while the page posts; see [Submit](submit.md#behavior-notes).
- The submit button of `tk:form.actions` is a [Submit](submit.md) in the `primary` variant, with its loading state; the "Cancel" link is a `ghost` [Button](button.md).
- `tk:form.actions` sticks within its form: the bar is as wide as the form and stops at the form's end. Its stuck background is white (`zinc-900` in dark mode, `zinc-800` inside a [modal](modal.md), as the modal); on a page of another color, set it with `data-stuck:` and `dark:data-stuck:` (`class="data-stuck:bg-zinc-50 dark:data-stuck:bg-zinc-800"`).

## Related

- [Submit](submit.md): the submit button the form adds, to place it yourself.
- [Alert](alert.md): `tk:alert.session` is the flash message at the top.
- [Error](error.md): `tk:error.group` is the summary shown with `errorGroup`.
- [Fieldset](fieldset.md): groups fields under a title inside a form.
