# Page

Page-level building blocks: `tk:page`, a titled page with a side menu of sections (a settings area, for instance), and `tk:page.error`, the content of an error page.

```
tk:page
tk:page.error
```

## Usage

```blade
<tk:page
    title="Settings"
    subtitle="Manage your account."
    :menu="[
        ['label' => 'Profile', 'href' => '/settings/profile'],
        ['label' => 'Password', 'href' => '/settings/password'],
        ['label' => 'Notifications', 'href' => '/settings/notifications'],
    ]"
>
    <tk:form wire:submit="save">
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
</tk:page>
```

```php live
public string $name = '';

public string $email = '';

public function save(): void
{
    $this->validate(['name' => 'required', 'email' => 'required|email']);
}
```

A titled page with a vertical menu on the left, 220px wide, the current section highlighted, and the content beside it. Below `md`, the menu turns into a select at the top that navigates when changed.

### An error page

```blade
<tk:layout.error>
    <tk:page.error code="404" />
</tk:layout.error>
```

A large, faint "404" behind the text "We couldn't find that page" and a short explanation, with a button back to the home page. Put inside [`tk:html`](../guides/html.md) in `resources/views/errors/404.blade.php`, it is the app's 404 page.

### Actions and breakpoint

```blade
<tk:page
    title="Billing"
    subtitle="Plan, invoices and payment method."
    title:level="2"
    breakpoint="2xl"
    :menu="[
        ['label' => 'Plan', 'href' => '/billing/plan', 'icon' => 'mdi:card-account-details'],
        ['label' => 'Invoices', 'href' => '/billing/invoices', 'icon' => 'mdi:file-document'],
        ['label' => 'Payment method', 'href' => '/billing/payment', 'icon' => 'mdi:credit-card'],
    ]"
>
    <x-slot:actions>
        <tk:button
            size="sm"
            icon="mdi:download"
            label="Export"
        />
    </x-slot:actions>

    <tk:text label="You are on the Business plan, renewed every month." />
</tk:page>
```

The `actions` slot puts the "Export" button at the end of the title row. With `breakpoint="2xl"` the menu stays a select above the content up to the `2xl` width, and only becomes a side column on wider screens.

### Error codes

```blade
@foreach ([403, 500, 503] as $code)
    <tk:page.error
        :$code
        size="sm"
        :home-url="false"
    />
@endforeach
```

Three smaller error pages, each with the texts of its code ("This page isn't available to you", "Something went wrong on our end", "We'll be right back"), translated. `size` sets the text size, and `:home-url="false"` removes the home button.

### Custom texts and content

```blade
<tk:page.error
    code="402"
    title="Your trial has ended"
    description="Choose a plan to keep using Acme."
>
    <tk:button
        href="/billing/plans"
        variant="primary"
        icon="mdi:credit-card"
        label="See plans"
    />
</tk:page.error>
```

`title` and `description` replace the default texts, and the slot puts the "See plans" button between them and the "Go back home" button.

## Props

### `tk:page`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `menu` | array | `null` | The section links, as `tk:nav` items (`label`, `href` or `route`, `icon`...). |
| `breakpoint` | string | `md` | From this breakpoint up the menu is a side column; below it, a select. `sm`, `md`, `lg`, `xl` or `2xl`. |

Also accepts the props of [`tk:section`](section.md) (`title`, `subtitle`, `description`, `size`...).

### `tk:page.error`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `code` | int \| string | `null` | The HTTP status, shown large behind the text and choosing the default texts. |
| `title` | string | by code | The heading. |
| `description` | string | by code | The explanation under it. |
| `homeUrl` | string \| false | the `home` route, or `/` | The target of the "Go back home" button. `false` removes the button. |
| `size` | string | `md` | The text size. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:page` | default | The content beside the menu. |
| `tk:page` | `header`, `actions` | Content in the header after the description (the section's `append`), and actions at the end of the title row. |
| `tk:page.error` | default | Content between the texts and the home button. |

## Customization

Classes and attributes on `tk:page` go to its section. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:page` | The row holding the menu and the content. |
| `menu:`, `nav:`, `select:` | `tk:page` | The menu column, the nav in it, and the select shown on small screens. |
| `area:` | `tk:page` | The content area. |
| `code:`, `content:`, `home:` | `tk:page.error` | The large code, the texts and the home button. |

## Accessibility

The section menu of `tk:page` is a `<nav>` labelled "Sections" (translated). Below the breakpoint it is replaced by a select with the same accessible name, which navigates to the chosen section when it changes (with `Livewire.navigate` inside Livewire). The large code on the error page is hidden from screen readers.

## Related

- [Layout](layout.md): `tk:layout.error` around an error page.
- [Section](section.md): what `tk:page` is built on.
- [Nav](nav.md): the menu of `tk:page`.
