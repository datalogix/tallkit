# Recipes

Whole screens built from several components (a sign-up form, a dashboard, a modal with a form, a settings page with tabs, a filtered table, an admin list with a create and edit panel, a confirmed bulk action and a flow of toasts), each the view of a Livewire component with the component's properties and methods under it, on arrays where an app would use its models.

## Sign-up form

A form with validation on the server: the messages appear under their fields, the focus goes to the first invalid one, and a toast confirms the sign-up. [`tk:form.card`](../components/form.md#in-a-card-or-a-section) adds the card, the submit button and the toasts; each field reads its error from the validation of its `wire:model` property.

```blade
<tk:form.card
    wire:submit="register"
    title="Create your account"
    description="Free for 14 days, no card needed."
    submit:label="Create account"
    success-message="Welcome aboard!"
    class="max-w-lg"
>
    <tk:input
        wire:model="name"
        label="Name"
        icon="mdi:account-outline"
    />
    <tk:input
        wire:model="email"
        type="email"
        label="Email"
        icon="mdi:email-outline"
    />
    <tk:password
        wire:model="password"
        label="Password"
        help="At least 8 characters."
    />
    <tk:select
        wire:model="plan"
        label="Plan"
        :options="['starter' => 'Starter', 'team' => 'Team', 'business' => 'Business']"
    />
    <tk:checkbox
        wire:model="terms"
        label="I accept the terms of use"
    />
</tk:form.card>
```

```php live
public string $name = '';

public string $email = '';

public string $password = '';

public string $plan = 'starter';

public bool $terms = false;

public bool $registered = false;

public function register(): void
{
    $this->validate([
        'name' => 'required|min:2',
        'email' => 'required|email',
        'password' => 'required|min:8',
        'plan' => 'required|in:starter,team,business',
        'terms' => 'accepted',
    ], ['terms.accepted' => 'Accept the terms to continue.']);

    $this->registered = true;

    $this->reset('password');
}
```

Sending the empty form shows a message under each required field and the checkbox, outlines them in red, moves the focus to Name and shows an error toast. Once everything is valid, "Welcome aboard!" shows in a success toast. See [Input](../components/input.md), [Password](../components/password.md), [Select](../components/select.md) and [Checkbox](../components/checkbox.md) for the fields.

## Dashboard

An app page: a sidebar with the menu and the account menu, a heading, a row of stat tiles and a card with the latest orders. [`tk:layout.sidebar`](../components/layout.md) brings the sidebar, the header and the drawer on small screens; in an app it goes in the layout view, inside [`tk:html`](../guides/html.md), with `{{ $slot }}` as its content.

```blade
<tk:layout.sidebar
    :menu="[
        ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
        ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => '3'],
        ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
    ]"
    :user-menu="[
        ['label' => 'Profile', 'href' => '/profile', 'icon' => 'mdi:account'],
        ['label' => 'Sign out', 'href' => '/logout', 'icon' => 'mdi:logout'],
    ]"
>
    <div class="grid gap-6">
        <tk:heading
            level="1"
            label="Dashboard"
        />

        <tk:status.group :items="$stats" />

        <tk:card
            title="Latest orders"
            subtitle="The last 24 hours"
        >
            <x-slot:actions>
                <tk:button
                    size="sm"
                    variant="ghost"
                    icon-trailing="mdi:arrow-right"
                    href="/orders"
                    label="All orders"
                />
            </x-slot:actions>

            <tk:table
                :rows="$latestOrders"
                :cols="['number' => 'Order', 'customer' => 'Customer', 'status' => 'Status', 'total' => 'Total']"
                dense
            >
                @scope('row_status', $row)
                    <tk:badge
                        :color="$row['status'] === 'Paid' ? 'green' : 'amber'"
                        :label="$row['status']"
                    />
                @endscope
            </tk:table>
        </tk:card>
    </div>
</tk:layout.sidebar>
```

```php live
public array $stats = [
    ['title' => 'Revenue', 'value' => 'R$ 12.480', 'description' => '+8% this month', 'color' => 'green'],
    ['title' => 'Orders', 'value' => '342', 'description' => '12 today', 'icon' => 'mdi:cart'],
    ['title' => 'Refunds', 'value' => '3', 'description' => '-2 this month', 'color' => 'red'],
];

public array $latestOrders = [
    ['id' => 1, 'number' => '#1042', 'customer' => 'Ana Souza', 'status' => 'Paid', 'total' => 'R$ 129,90'],
    ['id' => 2, 'number' => '#1043', 'customer' => 'Bruno Reis', 'status' => 'Pending', 'total' => 'R$ 89,50'],
    ['id' => 3, 'number' => '#1044', 'customer' => 'Caio Lima', 'status' => 'Paid', 'total' => 'R$ 340,00'],
];
```

The sidebar on the left with the Dashboard item highlighted on its page, the header with the account menu (with the light and dark mode selector), and the content beside them: the "Dashboard" heading, three colored tiles that wrap on narrow screens, and a card whose table shows each status as a green or amber badge. See [Status](../components/status.md), [Card](../components/card.md#header-actions), [Table](../components/table.md) and [Badge](../components/badge.md).

## Modal with a form

A list with an "Invite" button that opens a [`tk:modal`](../components/modal.md) holding a form. A valid submit adds the person, closes the modal from PHP and confirms with a toast; an invalid one keeps the modal open with the errors in it. Each row has a delete button that asks first, through [`tk:modal.confirm`](../components/modal.md#confirming-per-row).

```blade
<tk:card
    title="Team"
    subtitle="People who can access this project."
    class="max-w-xl"
>
    <x-slot:actions>
        <tk:modal
            name="invite-member"
            title="Invite a teammate"
            subtitle="They will get an email with a link."
        >
            <x-slot:trigger>
                <tk:button
                    size="sm"
                    icon="mdi:plus"
                    label="Invite"
                />
            </x-slot:trigger>

            <tk:form
                wire:submit="inviteMember"
                submit:label="Send invite"
                :toast="false"
            >
                <tk:input
                    wire:model="name"
                    label="Name"
                />
                <tk:input
                    wire:model="email"
                    type="email"
                    label="Email"
                />
            </tk:form>
        </tk:modal>
    </x-slot:actions>

    <div class="grid divide-y divide-zinc-100 dark:divide-white/10">
        @foreach ($members as $index => $member)
            <div
                wire:key="member-{{ $member['email'] }}"
                class="py-2"
            >
                <tk:avatar.profile
                    :name="$member['name']"
                    :email="$member['email']"
                >
                    <x-slot:actions>
                        <tk:modal.confirm
                            variant="delete"
                            confirm="removeMember({{ $index }})"
                            :title="'Remove '.$member['name'].'?'"
                        >
                            <tk:button
                                size="xs"
                                variant="ghost"
                                icon="mdi:delete"
                                label="Remove"
                            />
                        </tk:modal.confirm>
                    </x-slot:actions>
                </tk:avatar.profile>
            </div>
        @endforeach
    </div>
</tk:card>
```

```php live
public array $members = [
    ['name' => 'Ana Souza', 'email' => 'ana@example.com'],
    ['name' => 'Bruno Reis', 'email' => 'bruno@example.com'],
];

public string $name = '';

public string $email = '';

public function inviteMember(): void
{
    $this->validate(['name' => 'required', 'email' => 'required|email']);

    $this->members[] = ['name' => $this->name, 'email' => $this->email];
    $this->reset('name', 'email');

    $this->modal('invite-member')->close();
    $this->toast()->success('Invite sent.');
}

public function removeMember(int $index): void
{
    $name = $this->members[$index]['name'] ?? null;

    unset($this->members[$index]);

    $this->toast()->info("{$name} was removed.");
}
```

The modal is closed before the toast is sent: while a modal is open the rest of the page is inert, toasts included, so feedback that belongs inside a modal goes in a [`tk:alert`](../components/alert.md) there. `:toast="false"` turns off the form's own error toast, since the messages already show under the fields in the modal. Each row is a [`tk:avatar.profile`](../components/avatar.md) with the button in its `actions` slot.

## Settings page with tabs

Settings split in tabs, the selected one bound to a property, so the server can open a tab and the page keeps it across requests. The Profile tab is a form; the Notifications tab saves each switch as soon as it changes, with `wire:model.live` and an `updated` hook.

```blade
<tk:tab.group wire:model="settingsTab">
    <tk:tab.tabs>
        <tk:tab
            name="profile"
            label="Profile"
            icon="mdi:account-outline"
        />
        <tk:tab
            name="notifications"
            label="Notifications"
            icon="mdi:bell-outline"
        />
        <tk:tab
            name="security"
            label="Security"
            icon="mdi:lock-outline"
        />
    </tk:tab.tabs>

    <tk:tab.panels class="mt-4">
        <tk:tab.panel name="profile">
            <tk:form.section
                wire:submit="saveProfile"
                title="Profile"
                description="How others see you."
                submit:label="Save"
                success-message="Profile saved."
            >
                <tk:input
                    wire:model="displayName"
                    label="Name"
                />
                <tk:textarea
                    wire:model="bio"
                    label="Bio"
                    rows="3"
                />
            </tk:form.section>
        </tk:tab.panel>

        <tk:tab.panel name="notifications">
            <div class="grid gap-4">
                <tk:switch
                    wire:model.live="productUpdates"
                    label="Product updates"
                    description="News about features and improvements."
                />
                <tk:switch
                    wire:model.live="weeklySummary"
                    label="Weekly summary"
                    description="A summary of your projects every Monday."
                />
            </div>
        </tk:tab.panel>

        <tk:tab.panel name="security">
            <tk:form.section
                wire:submit="changePassword"
                title="Password"
                description="Use at least 8 characters."
                submit:label="Change password"
                success-message="Password changed."
            >
                <tk:password
                    wire:model="newPassword"
                    label="New password"
                />
            </tk:form.section>
        </tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

```php live
public string $settingsTab = 'profile';

public string $displayName = 'Ana Souza';

public string $bio = '';

public bool $productUpdates = true;

public bool $weeklySummary = false;

public string $newPassword = '';

public function saveProfile(): void
{
    $this->validate(['displayName' => 'required', 'bio' => 'nullable|max:160']);
}

public function changePassword(): void
{
    $this->validate(['newPassword' => 'required|min:8']);

    $this->reset('newPassword');
}

public function updated(string $property): void
{
    if (in_array($property, ['productUpdates', 'weeklySummary'], true)) {
        $this->toast()->success('Notification settings saved.');
    }
}
```

Three tabs with icons over the Profile panel. Selecting Notifications sets `$settingsTab` to `'notifications'`; flipping a switch saves it at once and shows a toast, with a spinner in the knob while the request runs. See [Tab](../components/tab.md#bound-to-livewire), [Switch](../components/switch.md) and [Form](../components/form.md#in-a-card-or-a-section).

## Table with filters and pagination

A paginated [`tk:table`](../components/table.md) with a [toolbar](../components/table.md#toolbar-search-filters-and-a-columns-menu) in its `toolbar` slot: a search box bound to `$search`, a "Filters" panel with the status select, a closable badge for the status picked and a "Clear filters" button. The search and the select are bound with `wire:model.live`, so the table follows as the user types; changing either goes back to page 1 (`updated()`). With the `WithPagination` trait, the page links change the page without a reload.

```blade
<tk:table
    :rows="$orders"
    :cols="['number' => 'Order', 'customer' => 'Customer', 'status' => 'Status', 'total' => 'Total']"
    striped
>
    <x-slot:toolbar>
        <tk:table.toolbar
            searchable
            :active="['status' => ['paid' => 'Paid', 'pending' => 'Pending', 'refunded' => 'Refunded'][$status] ?? null]"
            clear-action="clearOrderFilters"
        >
            <x-slot:filters>
                <tk:select
                    wire:model.live="status"
                    label="Status"
                    placeholder="All"
                    :options="['paid' => 'Paid', 'pending' => 'Pending', 'refunded' => 'Refunded']"
                />
            </x-slot:filters>
        </tk:table.toolbar>
    </x-slot:toolbar>

    @scope('row_status', $row)
        <tk:badge
            :color="['paid' => 'green', 'pending' => 'amber', 'refunded' => 'red'][$row['status']]"
            :label="ucfirst($row['status'])"
        />
    @endscope
</tk:table>
```

```php live
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\WithPagination;

use WithPagination;

public string $search = '';

public string $status = '';

public function updated(): void
{
    $this->resetPage();
}

public function clearOrderFilters(): void
{
    $this->reset('search', 'status');
    $this->resetPage();
}

public function with(): array
{
    $customers = ['Ana Souza', 'Bruno Reis', 'Caio Lima', 'Duda Alves', 'Edu Ramos', 'Fabi Nunes'];
    $statuses = ['paid', 'pending', 'paid', 'refunded', 'paid', 'pending'];

    $orders = collect(range(1, 24))
        ->map(fn (int $n) => [
            'id' => $n,
            'number' => '#'.(1040 + $n),
            'customer' => $customers[$n % 6],
            'status' => $statuses[$n % 6],
            'total' => 'R$ '.number_format($n * 37.5, 2, ',', '.'),
        ])
        ->when($this->search !== '', fn ($orders) => $orders->filter(
            fn (array $order) => str_contains(strtolower($order['number'].' '.$order['customer']), strtolower($this->search))
        ))
        ->when($this->status !== '', fn ($orders) => $orders->where('status', $this->status))
        ->values();

    return [
        'orders' => new LengthAwarePaginator($orders->forPage($this->getPage(), 8)->values(), $orders->count(), 8, $this->getPage()),
    ];
}
```

A search box on the start of the bar and a "Filters" button on its end, over a striped table of 8 orders, with "Showing 1 to 8 of 24 results" and the page links under it. Typing "ana" keeps the orders of Ana Souza. Picking Paid in the Filters panel makes the button read "Filters (1)" and shows a "Paid" badge under the bar, whose close button sets `$status` back to `''`; "Clear filters" empties the search and the status. A search with no match, such as "zz", shows "No results for “zz”" with a "Clear search" button. With a query instead of the array, pass `Order::query()->...->paginate(8)` as `rows`. See [Table](../components/table.md#toolbar-search-filters-and-a-columns-menu), [Empty](../components/empty.md#no-search-results) and [Pagination](../components/pagination.md).

## Admin list with a create and edit panel

A list of customers with a "New customer" button and an Edit button on each row, both opening the same side panel ([`tk:modal`](../components/modal.md#side-panel) with `variant="flyout"`) with a validated form. A valid save updates the list, closes the panel from PHP and confirms with a toast; an invalid one keeps the panel open with the errors in it.

```blade
<tk:card
    title="Customers"
    class="max-w-3xl"
>
    <x-slot:actions>
        <tk:button
            size="sm"
            icon="mdi:plus"
            label="New customer"
            x-on:click="$wire.editCustomer().then(() => $tallkit.modal('customer-form').show())"
        />
    </x-slot:actions>

    <tk:table
        :rows="array_values($customers)"
        :cols="['name' => 'Name', 'email' => 'Email', 'plan' => 'Plan', 'actions' => '']"
    >
        @scope('row_actions', $row)
            <tk:button
                size="xs"
                variant="ghost"
                icon="mdi:pencil"
                tooltip="Edit"
                x-on:click="$wire.editCustomer({{ $row['id'] }}).then(() => $tallkit.modal('customer-form').show())"
            />
        @endscope
    </tk:table>

    <tk:modal
        name="customer-form"
        variant="flyout"
        :title="$customerId ? 'Edit customer' : 'New customer'"
    >
        <tk:form
            wire:submit="saveCustomer"
            submit:label="Save"
            :toast="false"
        >
            <tk:input
                wire:model="customerName"
                label="Name"
                autofocus
            />
            <tk:input
                wire:model="customerEmail"
                type="email"
                label="Email"
            />
            <tk:select
                wire:model="customerPlan"
                label="Plan"
                :options="['free' => 'Free', 'pro' => 'Pro', 'team' => 'Team']"
            />
        </tk:form>
    </tk:modal>
</tk:card>
```

```php live
public array $customers = [
    1 => ['id' => 1, 'name' => 'Ana Souza', 'email' => 'ana@example.com', 'plan' => 'pro'],
    2 => ['id' => 2, 'name' => 'Bruno Reis', 'email' => 'bruno@example.com', 'plan' => 'free'],
    3 => ['id' => 3, 'name' => 'Caio Lima', 'email' => 'caio@example.com', 'plan' => 'team'],
];

public ?int $customerId = null;

public string $customerName = '';

public string $customerEmail = '';

public string $customerPlan = 'free';

public function editCustomer(?int $id = null): void
{
    $this->resetValidation();

    $customer = $this->customers[$id] ?? ['name' => '', 'email' => '', 'plan' => 'free'];

    $this->customerId = $id;
    $this->customerName = $customer['name'];
    $this->customerEmail = $customer['email'];
    $this->customerPlan = $customer['plan'];
}

public function saveCustomer(): void
{
    $this->validate([
        'customerName' => 'required',
        'customerEmail' => 'required|email',
        'customerPlan' => 'required|in:free,pro,team',
    ]);

    $id = $this->customerId ?? max(array_keys($this->customers)) + 1;

    $this->customers[$id] = ['id' => $id, 'name' => $this->customerName, 'email' => $this->customerEmail, 'plan' => $this->customerPlan];

    $this->modal('customer-form')->close();
    $this->toast()->success($this->customerId ? 'Customer updated.' : 'Customer added.');
}
```

Edit fills the form's properties on the server and opens the panel only once the answer is there (`.then()`), from the browser, so the panel never shows the previous customer's values for a moment and no second request is needed to open it; `$this->modal('customer-form')->show()` at the end of `editCustomer()` works too. `resetValidation()` clears the messages of an earlier attempt, and the `autofocus` field takes the focus when the panel opens. On close, the focus goes back to the button that opened it. With a list heavy to render, `#[Renderless]` (from `Livewire\Attributes`) on `editCustomer()` skips the render that follows it: the fields still take the new values, since `wire:model` follows the properties, but what the view prints from them stays as it was, here the panel's title and the messages of the last attempt, so use it when the form prints nothing that depends on them. With models, `editCustomer(Customer $customer)` and a Livewire form object hold the same steps. See [Modal](../components/modal.md#opening-from-the-server-or-from-javascript), [Form](../components/form.md) and [Table](../components/table.md#row-numbers-alignment-and-actions).

## Confirming a bulk action

A [`tk:table`](../components/table.md#bulk-actions) whose `bulk-actions` slot holds a [`tk:modal.confirm`](../components/modal.md#asking-for-confirmation): the Delete button appears once rows are checked, asks first, and only Confirm sends the selection to the server, which deletes the rows, clears the selection and confirms with a toast.

```blade
<tk:table
    :rows="$tasks"
    :cols="['title' => 'Task', 'owner' => 'Owner']"
>
    <x-slot:bulk-actions>
        <tk:modal.confirm
            variant="danger"
            title="Delete the selected tasks?"
            x-on:confirmed="$wire.deleteTasks(selectedIds, selectionAll)"
        >
            <tk:button
                size="sm"
                variant="danger"
                icon="mdi:delete"
                label="Delete"
            />
        </tk:modal.confirm>
    </x-slot:bulk-actions>
</tk:table>
```

```php live
public array $tasks = [
    ['id' => 1, 'title' => 'Write the release notes', 'owner' => 'Ana Souza'],
    ['id' => 2, 'title' => 'Review the pricing page', 'owner' => 'Bruno Reis'],
    ['id' => 3, 'title' => 'Plan the Q3 roadmap', 'owner' => 'Caio Lima'],
    ['id' => 4, 'title' => 'Archive old invoices', 'owner' => 'Duda Alves'],
];

public function deleteTasks(array $ids, bool $all): void
{
    $this->tasks = $all ? [] : array_values(array_filter(
        $this->tasks,
        fn (array $task) => ! in_array((string) $task['id'], $ids, true),
    ));

    $this->dispatch('tallkit:table-reset');
    $this->toast()->success('Tasks deleted.');
}
```

Checking two rows shows "2 rows selected", Clear selection and Delete in the bar above the table. Delete opens the dialog with Cancel focused; Confirm closes it and fires `confirmed`, whose handler runs inside the table, so it reads the table's `selectedIds` (the checked rows' ids, as strings) and `selectionAll` (`true` after "Select all :count results", for a table given a `total`, when the ids only list the rows seen). The server deletes them and dispatches `tallkit:table-reset`, which clears the selection: the bar hides, and the focus, which the dialog gave back to Delete, moves to the "Select all rows" checkbox. For an action that cannot be undone, `phrase` on the `tk:modal.confirm` keeps Confirm disabled until the user types the text it names, such as `phrase="delete"` ([Typing to confirm](../components/modal.md#typing-to-confirm)). With a query, `Task::whereIn('id', $ids)->delete()`, or the same query as the table's when `$all`. See [Table](../components/table.md#bulk-actions).

## Toasts and confirmations

An inbox where each action answers with a [toast](../components/toast.md): archiving shows one with an Undo button that calls back the component, deleting asks first and then confirms, and an error answers with an error toast. Toasts from a Livewire action show in the same response; the same `toast()` in a controller shows on the next page.

```blade
<tk:card
    title="Inbox"
    class="max-w-xl"
>
    <x-slot:actions>
        <tk:button
            size="sm"
            variant="outline"
            icon="mdi:refresh"
            wire:click="refreshInbox"
            label="Refresh"
        />
    </x-slot:actions>

    <div class="grid divide-y divide-zinc-100 dark:divide-white/10">
        @forelse ($inbox as $id => $subject)
            <div
                wire:key="inbox-{{ $id }}"
                class="flex items-center justify-between gap-3 py-2 text-sm"
            >
                <span>{{ $subject }}</span>

                <div class="flex gap-1">
                    <tk:button
                        size="xs"
                        variant="ghost"
                        icon="mdi:archive-outline"
                        wire:click="archiveMessage({{ $id }})"
                        label="Archive"
                    />
                    <tk:modal.confirm
                        variant="delete"
                        confirm="deleteMessage({{ $id }})"
                        title="Delete this message?"
                    >
                        <tk:button
                            size="xs"
                            variant="ghost"
                            icon="mdi:delete"
                            label="Delete"
                        />
                    </tk:modal.confirm>
                </div>
            </div>
        @empty
            <tk:empty
                icon="mdi:inbox-outline"
                title="Inbox zero"
                description="Archived messages can be brought back from the toast."
            />
        @endforelse
    </div>
</tk:card>
```

```php live
public array $inbox = [
    1 => 'Invoice #1042 is overdue',
    2 => 'Ana commented on Website redesign',
    3 => 'Your export is ready',
];

public array $archive = [];

public function archiveMessage(int $id): void
{
    $this->archive[$id] = $this->inbox[$id];
    unset($this->inbox[$id]);

    $this->toast(
        message: 'Message archived.',
        type: 'info',
        actions: [['label' => 'Undo', 'method' => 'restoreMessage', 'params' => [$id]]],
    );
}

public function restoreMessage(int $id): void
{
    if (isset($this->archive[$id])) {
        $this->inbox[$id] = $this->archive[$id];
        unset($this->archive[$id]);
        ksort($this->inbox);
    }

    $this->toast()->success('Message restored.');
}

public function deleteMessage(int $id): void
{
    unset($this->inbox[$id]);

    $this->toast()->success('Message deleted.');
}

public function refreshInbox(): void
{
    $this->toast()->error('The mail server did not answer. Try again in a minute.', 'Could not refresh');
}
```

Archive removes the row and shows "Message archived." with an Undo button; a toast with actions stays until it is closed or used, and Undo puts the message back. Delete opens a small dialog with Cancel focused and a red Confirm. Refresh shows a red toast with a title, announced to screen readers at once. From a controller, `toast()->success('Saved.')` before `return redirect()->route(...)` shows on the page after the redirect ([Toast](../components/toast.md#from-a-controller-or-javascript)).
