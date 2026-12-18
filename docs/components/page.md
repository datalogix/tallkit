# Page

Page-level building blocks: `tk:page`, a titled page with a side menu of sections (a settings area, for instance), `tk:page.header`, the header at the top of a page (breadcrumbs, a logo, title, subtitle, a row of facts and actions), and `tk:page.error`, the content of an error page.

```
tk:page
tk:page.header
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

### A page header

```blade
<tk:page.header
    title="Acme website"
    subtitle="Redesign of the marketing site, due in March."
    :breadcrumbs="[
        'Home' => '/',
        'Projects' => '/projects',
    ]"
>
    <x-slot:actions>
        <tk:button
            variant="primary"
            icon="mdi:pencil"
            label="Edit project"
            href="/projects/acme/edit"
        />
        <tk:button.menu
            tooltip="More actions"
            dropdown:align="end"
            :items="[
                ['label' => 'Duplicate', 'icon' => 'mdi:content-copy', 'href' => '/projects/acme/duplicate'],
                ['label' => 'Export', 'icon' => 'mdi:download', 'href' => '/projects/acme/export'],
                null,
                ['label' => 'Archive', 'icon' => 'mdi:archive', 'variant' => 'danger', 'href' => '/projects/acme/archive'],
            ]"
        />
    </x-slot:actions>
</tk:page.header>
```

The breadcrumb "Home › Projects" on top, then "Acme website" as the page's `h1` with the subtitle under it, and the "Edit project" button and a "More actions" menu button at the end of the title row. The breadcrumb leaves the current page out, since the title right below names it, so none of its links is marked as current. Below the `sm` width the actions move under the title, and the title, the subtitle, the breadcrumb and the actions all wrap, so nothing is cut on a 375px screen.

### A record's page header

```blade
<tk:page.header
    subtitle="Retail client since 2021."
    :breadcrumbs="['Clients' => '/clients']"
    :facts="[
        ['icon' => 'mdi:web', 'label' => 'acme.com', 'href' => 'https://acme.com'],
        ['icon' => 'mdi:map-marker', 'label' => 'São Paulo, SP'],
        ['icon' => 'mdi:github', 'label' => 'acme/storefront', 'href' => 'https://github.com/acme/storefront'],
        ['icon' => 'mdi:folder', 'label' => '12 projects', 'href' => '/clients/acme/projects'],
    ]"
>
    <x-slot:prepend>
        <tk:avatar
            logo
            size="lg"
            name="Acme Corporation"
        />
    </x-slot:prepend>

    <x-slot:title>
        <tk:switcher
            label="Acme Corporation"
            size="lg"
            :items="[
                ['label' => 'Globex', 'href' => '/clients/globex'],
                ['label' => 'Initech', 'href' => '/clients/initech'],
                ['label' => 'Umbrella', 'href' => '/clients/umbrella'],
            ]"
        />
    </x-slot:title>

    <x-slot:actions>
        <tk:button
            variant="primary"
            icon="mdi:pencil"
            label="Edit client"
            href="/clients/acme/edit"
        />
    </x-slot:actions>
</tk:page.header>
```

The client's logo sits before the title column, and the title is a `tk:switcher`: "Acme Corporation" opens a searchable list of the other clients. As the switcher renders its own heading, the header puts it in place of its `h1`, so the page still has a single `h1` and no nested headings. Under the subtitle, a row of facts, each with its icon: the site and the repository, links to another host, open in a new tab, the city is plain text and "12 projects" is a link in the app. The facts wrap onto more lines on a narrow screen, and a long title or link breaks instead of being cut.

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

### `tk:page.header`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `null` | The page title, rendered as its `h1`. A slot that holds its own heading (a [`tk:switcher`](switcher.md)) is rendered as it is, in place of the `h1`. |
| `subtitle` | string \| slot | `null` | The text under the title. |
| `facts` | array | `null` | A row of short facts under the subtitle. Each is an array of `icon`, `label` and an optional `href` (or `route`), plus any `tk:link`/`tk:text` attribute. A link to another host opens in a new tab; `'external' => false` keeps it in the same tab, `'external' => true` opens any link in a new one. |
| `breadcrumbs` | array | `null` | The pages above this one, as `label => URL` pairs (`['Home' => '/', 'Projects' => '/projects']`). An entry can also be an array of `tk:breadcrumb.item` props and attributes (`['label' => 'Projects', 'href' => '/projects', 'icon' => 'mdi:folder']`). Leave the current page out: the title names it. |
| `size` | string | `md` | The text size. The title is one size larger. |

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
| `tk:page.header` | `prepend` | Content before the title column, such as a logo (`tk:avatar logo`) or an icon. |
| `tk:page.header` | `title` | The title as markup; one holding a `tk:switcher` replaces the `h1`. |
| `tk:page.header` | default | Content under the subtitle and the facts, in the title column. |
| `tk:page.header` | `actions` | Buttons at the end of the title row, under the title below `sm`. |
| `tk:page.error` | default | Content between the texts and the home button. |

## Customization

Classes and attributes on `tk:page` go to its section, and on `tk:page.header` to its `<header>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:page` | The row holding the menu and the content. |
| `menu:`, `nav:`, `select:` | `tk:page` | The menu column, the nav in it, and the select shown on small screens. |
| `area:` | `tk:page` | The content area. |
| `breadcrumb:`, `breadcrumb:item:` | `tk:page.header` | The `tk:breadcrumb` and each of its items. |
| `container:` | `tk:page.header` | The row holding the title column and the actions. |
| `main:`, `prepend:` | `tk:page.header` | With a `prepend` slot, the row holding it and the title column, and the wrapper of the slot. |
| `heading:`, `title:`, `subtitle:` | `tk:page.header` | The title column, the `tk:heading` (`title:level` changes the `h1`) and the subtitle. |
| `facts:`, `fact:` | `tk:page.header` | The list of facts and each fact (a `tk:link`, or a `tk:text` without a URL). |
| `actions:` | `tk:page.header` | The actions wrapper. |
| `code:`, `content:`, `home:` | `tk:page.error` | The large code, the texts and the home button. |

## Accessibility

The section menu of `tk:page` is a `<nav>` labelled "Sections" (translated). Below the breakpoint it is replaced by a select with the same accessible name, which navigates to the chosen section when it changes (with `Livewire.navigate` inside Livewire). The large code on the error page is hidden from screen readers.

`tk:page.header` is a `<header>` whose title is the page's `h1`; a `tk:switcher` in the `title` slot is that `h1` itself, so headings are never nested. The facts are a list (`<ul>`), and the links that open in a new tab get `rel="noopener noreferrer"`. Its breadcrumb is a `<nav>` labelled "Breadcrumb" (translated); as the current page is left out, none of its links gets `aria-current`.

## Related

- [Layout](layout.md): `tk:layout.error` around an error page.
- [Section](section.md): what `tk:page` is built on.
- [Nav](nav.md): the menu of `tk:page`.
- [Breadcrumb](breadcrumb.md): the trail of `tk:page.header`.
- [Button](button.md): `tk:button.menu`, the "More actions" menu.
- [Switcher](switcher.md): a title that jumps to a sibling record.
- [Avatar](avatar.md): the logo before the title.
