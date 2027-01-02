# Modal

A dialog over the page, built on the native `<dialog>`: a centered box, a side panel (flyout) or a floating panel, with a title, a close button and focus kept inside while it is open. It opens from a trigger, a keyboard shortcut, JavaScript or the server. `tk:modal.confirm` is a ready-made "Are you sure?" dialog, and `tk:confirm` is the one the page shares to ask from JavaScript or from a button's `confirm`.

```
tk:modal
├── trigger (slot)
├── tk:modal.close
└── content

tk:modal.confirm
tk:modal.trigger

tk:confirm
```

## Usage

```blade
<tk:modal
    name="invite"
    title="Invite a teammate"
    subtitle="They will get an email with a link."
>
    <x-slot:trigger>
        <tk:button label="Invite" />
    </x-slot:trigger>

    <tk:form wire:submit="invite">
        <tk:input wire:model="email" />
    </tk:form>
</tk:modal>
```

```php live
public string $email = '';

public array $invited = [];

public function invite(): void
{
    $this->validate(['email' => 'required|email']);

    $this->invited[] = $this->email;
    $this->reset('email');

    $this->modal('invite')->close();
}
```

Clicking Invite opens a centered white box over a dimmed page, with the title, the subtitle, the form and a close button in the top corner. The focus moves to the title. Escape, the close button or a click on the dimmed backdrop closes it, and the focus returns to Invite.

### Opening from the server or from JavaScript

```php
public ?int $editing = null;

public string $name = '';

public function edit(int $id): void
{
    $this->editing = $id;
    $this->name = User::find($id)->name;

    $this->modal('edit-user')->show();
}

public function save(): void
{
    $this->validate(['name' => 'required']);

    User::find($this->editing)->update(['name' => $this->name]);

    $this->modal('edit-user')->close();
}
```

```blade
<tk:modal
    name="edit-user"
    title="Edit user"
>
    <tk:input
        name="name"
        label="Name"
    />

    <tk:button
        wire:click="save"
        variant="primary"
        label="Save"
    />
</tk:modal>

<tk:button
    x-on:click="tallkit.modal('edit-user').show()"
    label="Edit"
/>
```

Inside Livewire, `$this->modal($name)->show()` (or its alias `->open()`) and `->close()` open and close the modal of that name in this component; `$this->modals()->close()` closes every open modal. Outside Livewire, `TALLKit::modal($name)->show()` opens it on the next page rendered: the view this request returns, or the page after a redirect; `->close()` undoes a `show()` of the same request, and `TALLKit::modals()->close()` drops every modal flashed in it. In JavaScript, `tallkit.modal(name).show()` and `.close()`. Inside the modal, Alpine expressions can call `show()` and `close()` for the modal they are in (`x-on:click="close()"`).

### Side panel

```blade
<tk:modal
    name="filters"
    variant="flyout"
    position="right"
    title="Filters"
>
    <x-slot:trigger>
        <tk:button
            icon="mdi:filter"
            label="Filters"
        />
    </x-slot:trigger>

    <tk:select
        name="status"
        label="Status"
        :options="['open' => 'Open', 'closed' => 'Closed']"
    />
    <tk:checkbox
        name="unread"
        label="Unread only"
    />
</tk:modal>
```

A full-height panel that slides in from the right edge (left in right-to-left pages), 25rem wide from `md`. `position` also takes `left`, `top` and `bottom`. `floating` is the same panel with a margin and rounded corners.

### Edges and floating

```blade
@foreach (['left', 'right', 'top', 'bottom'] as $position)
    <tk:modal
        :name="'order-filters-'.$position"
        variant="flyout"
        :$position
        title="Filters"
        subtitle="Narrow down the order list."
    >
        <x-slot:trigger>
            <tk:button
                variant="outline"
                icon="mdi:filter"
                :label="ucfirst($position)"
            />
        </x-slot:trigger>

        <div class="grid gap-3">
            <tk:checkbox label="Paid" />
            <tk:checkbox label="Shipped" />
            <tk:checkbox label="Refunded" />
        </div>
    </tk:modal>
@endforeach

<tk:modal
    name="cart"
    variant="floating"
    title="Your cart"
>
    <x-slot:trigger>
        <tk:button
            variant="outline"
            icon="mdi:cart"
            label="Floating"
        />
    </x-slot:trigger>

    <p class="text-sm">3 items, $129.90.</p>
</tk:modal>
```

Four buttons open the same filters panel from each edge: `left` and `right` slide in a full-height panel, `top` and `bottom` a full-width one. Floating opens a panel on the right that keeps a margin from the edges of the window and has rounded corners.

### Asking for confirmation

```blade
<tk:modal.confirm
    variant="danger"
    confirm="deleteProject"
>
    <tk:button
        variant="danger"
        label="Delete project"
    />
</tk:modal.confirm>
```

```php live
public bool $projectDeleted = false;

public function deleteProject(): void
{
    $this->projectDeleted = true;
}
```

The button opens a small dialog asking "Do you really want to delete this record?" with Cancel, focused, and a red Confirm. Confirm calls `deleteProject` and closes the dialog. The title, subtitle and both buttons can be changed with props and the `cancel:` and `confirm:` prefixes.

### Confirming per row

```blade
@foreach ($projects as $index => $project)
    <div
        wire:key="project-{{ $index }}"
        class="flex items-center justify-between gap-3 text-sm"
    >
        <span>{{ $project }}</span>

        <tk:modal.confirm
            variant="danger"
            confirm="removeProject({{ $index }})"
            :title="'Delete '.$project.'?'"
        >
            <tk:button
                size="xs"
                variant="ghost"
                icon="mdi:delete"
                label="Delete"
            />
        </tk:modal.confirm>
    </div>
@endforeach
```

```php live
public array $projects = ['Website redesign', 'Mobile app', 'Billing migration'];

public function removeProject(int $index): void
{
    unset($this->projects[$index]);
}
```

`confirm` takes the method with its arguments, so each row's dialog removes its own project. `title` changes the question: the second row asks "Delete Mobile app?".

### Typing to confirm

```blade
<tk:modal.confirm
    variant="danger"
    phrase="acme-production"
    confirm="deleteWorkspace"
    title="Delete the acme-production workspace?"
>
    <tk:button
        variant="danger"
        label="Delete workspace"
    />
</tk:modal.confirm>
```

```php live
public bool $workspaceDeleted = false;

public function deleteWorkspace(): void
{
    $this->workspaceDeleted = true;
}
```

`phrase` adds a field under the subtitle, labelled "Type acme-production to confirm", that takes the focus when the dialog opens; Confirm stays disabled until the field holds exactly that text (case included, spaces around it ignored), and Enter in the field then confirms. The field is emptied each time the dialog closes. The phrase is shown as written, never translated: an email, a name or a slug the user can see on the page. The shared dialog asks the same way with `:confirm="['phrase' => 'acme-production']"` on a button, link or menu item, or `tallkit.confirm({ phrase: 'acme-production' })`; a [danger zone](danger-zone.md) takes it as `modal:phrase`.

### Asking from a button or from JavaScript

```blade
<tk:button
    variant="danger"
    action="deleteProject"
    confirm="The project and its tasks will be deleted."
    label="Delete project"
/>
```

The same question without writing a dialog: `confirm` on a [button](button.md#livewire-actions-and-forms), link or menu item asks through the page's shared dialog, `tk:confirm`, and only Confirm calls `deleteProject`. From your own script, `tallkit.confirm({ message, danger })` asks through it and resolves to `true` or `false` ([JavaScript](../guides/javascript.md#confirmations)).

[`tk:html`](../guides/html.md) renders `tk:confirm` (`:confirm="false"` turns it off, `confirm:` reaches it). A layout of your own renders it once, anywhere in the body:

```blade
<tk:confirm />
```

Use `tk:modal.confirm` when the dialog needs content of its own (a field, a list of what will be deleted); `confirm` for a plain question.

### Keyboard shortcut

```blade
<tk:modal
    name="search"
    shortcut="mod.slash"
    variant="bare"
>
    <tk:input
        name="query"
        icon="mdi:magnify"
        placeholder="Search orders"
    />
</tk:modal>
```

⌘/ on macOS, Ctrl+/ elsewhere, opens the modal from anywhere on the page. The shortcut is written with Alpine's key modifiers (`ctrl.k`, `cmd.k`, `slash`), plus `mod`, which is ⌘ on Apple platforms and Ctrl on the others. [`tk:kbd shortcut="mod.slash"`](kbd.md) shows the same keys to the user. `bare` removes the box, padding and close button, for content that brings its own look.

### Sizes and backdrops

```blade
@foreach (['sm', 'lg', '2xl'] as $size)
    <tk:modal
        :name="'release-notes-'.$size"
        :$size
        title="Release notes"
        :subtitle="'Size '.$size"
    >
        <x-slot:trigger>
            <tk:button
                variant="outline"
                :label="'Size '.$size"
            />
        </x-slot:trigger>

        <p>Orders can now be exported to CSV.</p>
    </tk:modal>
@endforeach

@foreach (['strong', 'subtle', 'ghost'] as $backdrop)
    <tk:modal
        :name="'backdrop-'.$backdrop"
        :$backdrop
        title="Backdrop"
        :subtitle="ucfirst($backdrop)"
    >
        <x-slot:trigger>
            <tk:button
                variant="ghost"
                :label="ucfirst($backdrop).' backdrop'"
            />
        </x-slot:trigger>
    </tk:modal>
@endforeach
```

`size` sets the text sizes, from `xs` to `3xl`. `backdrop` is `strong`, `subtle`, `ghost` or `false`.

### Actions and content

```blade
<tk:modal
    name="terms"
    title="Terms of service"
    subtitle="Last updated on March 1."
    separator
    :closable="false"
>
    <x-slot:trigger>
        <tk:button
            icon="mdi:file-document"
            label="Read terms"
        />
    </x-slot:trigger>

    <x-slot:prepend>
        <tk:icon
            name="mdi:scale-balance"
            class="size-8 text-zinc-400"
        />
    </x-slot:prepend>

    <div class="grid gap-4">
        <p class="text-sm">By using the service you agree to keep your account details up to date and to pay invoices within 30 days.</p>

        <div class="flex justify-end gap-2">
            <tk:modal.close
                variant="ghost"
                label="Decline"
            />
            <tk:modal.close label="Accept" />
        </div>
    </div>
</tk:modal>
```

The modal passes `actions`, `separator`, `prepend` and `append` to its section; `tk:modal.close` is a button that closes the modal it is in.

### Not dismissible

```blade
<tk:modal
    name="choose-plan"
    title="Choose a plan"
    :dismissible="false"
>
    <x-slot:trigger>
        <tk:button
            variant="outline"
            label="Not dismissible"
        />
    </x-slot:trigger>

    <p class="text-sm">Pick a plan to continue, or use the close button.</p>
</tk:modal>

<tk:modal
    name="unsaved-changes"
    title="Unsaved changes"
    persist
>
    <x-slot:trigger>
        <tk:button
            variant="outline"
            label="Persist"
        />
    </x-slot:trigger>

    <p class="text-sm">Save or discard your changes before leaving.</p>
</tk:modal>
```

With `:dismissible="false"`, Escape and clicks on the backdrop do nothing: the first modal closes only from its close button. `persist` keeps the second one open the same way, and shakes the box each time the user tries, to show it heard them.

### A trigger placed elsewhere

```blade
<tk:modal.trigger name="whats-new">
    <tk:button
        variant="outline"
        icon="mdi:bullhorn"
        label="What's new"
    />
</tk:modal.trigger>

<tk:modal
    name="whats-new"
    title="What's new"
>
    <p class="text-sm">Orders can now be exported to CSV.</p>
</tk:modal>
```

`tk:modal.trigger` opens the modal with that `name`, wherever the modal is on the page.

## Props

### `tk:modal`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | generated | The name used to open and close it from JavaScript or the server. |
| `title` | string \| slot | `null` | The heading, which names the dialog. |
| `subtitle` | string \| slot | `null` | Text under the title, which describes the dialog. |
| `description`, `prepend`, `append`, `actions`, `content`, `separator` | | | Passed to the inner [section](section.md): text, content around the title, actions beside it, and a line under it (`false` by default). |
| `variant` | string | box | `flyout` (a panel along an edge), `floating` (the same with a margin), `bare` (no box, padding or close button), or the default centered box. |
| `position` | string | `right` | For `flyout` and `floating`: `left`, `right`, `top` or `bottom`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the text sizes. |
| `backdrop` | string \| bool | dimmed | `strong` (almost black), `subtle` (light), `ghost` or `false` (none). |
| `closable` | bool | `true` (`false` with `bare`) | Shows the close button. |
| `dismissible` | bool | `true` | `false` keeps the modal open on Escape and backdrop clicks; it closes only from a close button or code. |
| `persist` | bool \| string | `false` | Like `dismissible="false"`, but shakes the box on Escape or a backdrop click. A string is the CSS class of another animation. |
| `shortcut` | string | `null` | A key combination that opens it, in Alpine's key modifier syntax: `mod.k`, `ctrl.k`, `cmd.k`, `slash`. `mod` is ⌘ on Apple platforms and Ctrl elsewhere. A shortcut without `mod`, `ctrl`, `cmd`, `meta` or `alt` is ignored while the user types in a field. |
| `trigger` | slot | `null` | The element that opens the modal when clicked. |

### `tk:modal.confirm`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | string | `null` | `danger` changes the default texts to a deletion's and makes Confirm red. `delete` is an older name for it. |
| `confirm` | string | `null` | The Livewire method called by Confirm. |
| `cancel` | string | `null` | The Livewire method called by Cancel. |
| `autoClose` | bool | `true` | Closes the dialog when Confirm is clicked. `false` leaves it open, for the action to close it. |
| `phrase` | string | `null` | A text the user types before Confirm is enabled. See [Typing to confirm](#typing-to-confirm). With an `actions` slot of your own, bind your confirm button's `:disabled="! matched"`. |
| `title` | string | `Are you sure?` | The question. |
| `subtitle` | string | `Do you really want to proceed with this action?` | The explanation under it. |
| `actions` | slot | `null` | Replaces the Cancel and Confirm buttons. |
| `size`, `description`, `prepend`, `append` | | | As on `tk:modal`. |

Every other attribute goes to the `tk:modal` (`name`, `shortcut`...). The default slot is the trigger.

### `tk:confirm`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | generated | The name of its modal. |
| `size` | string | `md` | As on `tk:modal`. |

Every other attribute goes to its `tk:modal.confirm`. Each question brings its own texts (and its `phrase`, when it has one); the defaults are "Are you sure?", "Do you really want to proceed with this action?", Cancel and Confirm, translated. Only the first `tk:confirm` on the page is used.

### `tk:modal.trigger` and `tk:modal.close`

`tk:modal.trigger` opens the modal named by `name` when its content is clicked, and takes a `shortcut`; use it for a trigger placed away from the modal. `tk:modal.close` is a [`tk:button`](button.md) that closes the modal it is in. Any element with `data-tallkit-modal-close` does the same.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:modal` | default | The content. |
| `tk:modal` | `trigger` | The element that opens it. |
| `tk:modal` | `close` | Replaces the close button. |
| `tk:modal` | `title`, `subtitle`, `actions`... | As the props of the same name. |
| `tk:modal.confirm` | default | The element that opens it. |

## Events

Events are dispatched on the `<dialog>` and do not bubble: listen on the tag itself.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:modal` | `opened` | `{ name }` | The modal opened. |
| `tk:modal` | `closed` | `{ name }` | The modal closed. |
| `tk:modal.confirm` | `confirmed` | | Confirm was clicked. Bubbles. |

With Alpine:

```blade
<tk:modal
    name="invite"
    x-on:opened="$refs.email.focus()"
    x-on:closed="$wire.resetForm()"
>
    <tk:input
        name="email"
        label="Email"
        x-ref="email"
    />
</tk:modal>
```

## Customization

Classes and attributes on the tag go to the `<dialog>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `trigger:` | `tk:modal` | The element around the trigger. |
| `close:` | `tk:modal` | The close button. |
| `section:` | `tk:modal` | The section inside the box, with its own prefixes (`title:`, `subtitle:`, `content:`...). |
| `title:`, `subtitle:`, `content:`, `actions:`, `separator:`, `list:`, `container:`, `icon*`, `badge*` | `tk:modal` | The same parts of the section, written without `section:`. |
| `actions:`, `cancel:`, `confirm:` | `tk:modal.confirm` | The row of buttons, Cancel and Confirm (`confirm:label="Delete"`). |
| `phrase:` | `tk:modal.confirm` | The `phrase` field, a [`tk:input`](input.md) (`phrase:placeholder`, `phrase:class` for its box). |

```blade
<tk:modal
    name="invite"
    title="Invite"
    class="max-w-2xl"
    section:class="p-8"
    close:tooltip="Dismiss"
>
    <p>Send an invitation to join your team.</p>
</tk:modal>
```

## Accessibility

Follows the WAI-ARIA dialog pattern with the native modal `<dialog>`: the rest of the page is inert while it is open, the dialog is named by its title (`aria-labelledby`) and described by its subtitle (`aria-describedby`), and `tk:modal.confirm` has `role="alertdialog"`. With a `phrase`, its field is labelled by the hint ("Type acme-production to confirm"), so screen readers read the text to type when the focus lands on it, and Confirm is a disabled button, out of the tab order, until the text matches. On opening, the focus goes to the element with `autofocus`, or else to the title; on closing, it returns to the element that opened it, or to the dropdown's trigger when the modal was opened from a menu item that is no longer shown.

| Key | Action |
|-----|--------|
| Tab / Shift+Tab | Moves through the controls inside the modal only. |
| Escape | Closes the modal (the innermost one, when modals are nested), unless `dismissible` is `false` or `persist` is set (with `persist`, the focus stays where it was). A tooltip open inside it closes on the same Escape (with `persist`, without shaking it); an open dropdown, combobox or listbox inside it takes the Escape and the modal stays open, closing with a tooltip shown at the same time, wherever its trigger is. |

## Behavior notes

- A modal inside another stays on top of it; Escape and clicks close only the innermost.
- The page does not scroll behind an open modal, and keeps its scrollbar space, so the layout does not jump.
- The dialog has `wire:ignore.self`: a Livewire update does not close an open modal.
- When a Livewire action redirects, the modals opened with `$this->modal()->show()` in that request, by any component on the page, are flashed instead: the modal with that name on the next page opens when it loads. The same happens when a component redirects from `mount()`, for its modals and those of the parents still mounting.
- `$this->modal()` in a Livewire component targets only the modals that component renders, so two components can use the same name. `TALLKit::modal()` and `tallkit.modal()` target every modal with the name.
- Toasts sent while a modal is open appear under its backdrop and cannot be used until it closes; for feedback inside the modal, use a [`tk:alert`](alert.md) in its content.

## Related

- [Danger zone](danger-zone.md): a box with a delete button that opens `tk:modal.confirm`.
- [Command](command.md): `tk:command.modal`, a search palette in a modal.
- [Dropdown](dropdown.md): a panel next to its trigger, without covering the page.
- [Section](section.md): the layout of title, subtitle and content inside the box.
