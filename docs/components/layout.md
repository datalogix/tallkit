# Layout

Ready-made page layouts that put the shell pieces together: a sidebar app, a top-navigation app, the sign-in pages and the error pages. Each takes the page content in its slot and the menus as props, so a layout view only fills in the parts.

```
tk:layout.sidebar
tk:layout.header
tk:layout.auth
tk:layout.error
```

`tk:layout.sidebar` and `tk:layout.header` are made of [`tk:header`](header.md), [`tk:sidebar`](sidebar.md), [`tk:nav`](nav.md), [`tk:brand`](brand.md), the [appearance menu](appearance.md) and [`tk:main`](main.md); `tk:layout.auth` and `tk:layout.error` are centered single-column pages. Put them inside [`tk:html`](../guides/html.md).

## Usage

```blade
<tk:layout.sidebar
    :menu="[
        ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
        ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart'],
    ]"
    :user-menu="[
        ['label' => 'Profile', 'href' => '/profile'],
        ['label' => 'Sign out', 'action' => 'logout'],
    ]"
>
    <tk:heading
        level="1"
        label="Dashboard"
    />
</tk:layout.sidebar>
```

```php live
public bool $signedIn = true;

public function logout(): void
{
    $this->signedIn = false;
}
```

A sidebar on the left with the brand at the top and the menu as a vertical list, the current page highlighted. A sticky header beside it ends with the account menu, which holds the light and dark mode selector and the user menu items: Sign out calls the `logout` action. The page content sits in a centered column. On small screens the sidebar becomes a drawer, opened by a menu button in the header. In an app, the layout goes in a layout view, inside `tk:html`, with `{{ $slot }}` as its content.

### Top navigation

```blade
<tk:layout.header
    :menu="$menu"
    :user-menu="$userMenu"
    align="center"
>
    <tk:heading
        level="1"
        label="Orders"
    />
</tk:layout.header>
```

```php live
public array $menu = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => '3'],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
];

public array $userMenu = [
    ['label' => 'Profile', 'href' => '/profile', 'icon' => 'mdi:account'],
    ['label' => 'Sign out', 'href' => '/logout', 'icon' => 'mdi:logout'],
];
```

The brand, the menu as horizontal links and the account menu in one header bar; `align="center"` centers the links between them. On small screens the brand and the links move to a drawer, opened by a menu button.

### Header and sidebar slots

```blade
<tk:layout.sidebar :menu="$menu">
    <x-slot:brand>
        <tk:brand
            logo="https://placehold.co/64x64/18181b/ffffff/svg?text=A"
            name="Acme"
        />
    </x-slot:brand>

    <x-slot:search>
        <tk:command.modal shortcut="mod.slash" />
    </x-slot:search>

    <x-slot:sidebar>
        <tk:nav
            :items="$secondary"
            list
            class="mt-auto"
        />
    </x-slot:sidebar>

    <tk:heading
        level="1"
        label="Dashboard"
    />
</tk:layout.sidebar>
```

```php live
public array $menu = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => '3'],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
];

public array $secondary = [
    ['label' => 'Help', 'href' => '/help', 'icon' => 'mdi:help-circle-outline'],
    ['label' => 'Settings', 'href' => '/settings', 'icon' => 'mdi:cog'],
];
```

`brand` replaces the default brand, `search` and `notification` go in the header before the account menu, and `sidebar` adds content under the menu in the sidebar.

### Sign-in pages

```blade
<tk:layout.auth>
    <tk:form wire:submit="login">
        <tk:input wire:model="email" />
        <tk:input wire:model="password" />
    </tk:form>
</tk:layout.auth>
```

```php live
public string $email = '';

public string $password = '';

public bool $signedIn = false;

public function login(): void
{
    $this->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $this->signedIn = true;
}
```

The brand over the form, centered on a soft gradient, with a light and dark mode toggle in the corner. When images are found in `public/imgs/` or `public/images/`, under `hero/` or `heros/` or as a single `hero` file (`webp`, `avif`, `png`, `jpg` or `jpeg`), the page splits in two on large screens and one of them, kept for the session, fills the other half.

### Hero beside the form

```blade
<tk:layout.auth>
    <x-slot:hero>
        <div class="flex h-full flex-col justify-end bg-indigo-600 p-8">
            <tk:text
                size="xl"
                weight
                class="text-white"
                label="Run your store from anywhere."
            />
        </div>
    </x-slot:hero>

    <tk:form
        wire:submit="sendLink"
        submit:label="Send sign-in link"
    >
        <tk:input
            wire:model="email"
            type="email"
            label="Email"
        />

        @if ($linkSentTo)
            <tk:text
                size="sm"
                color="green"
                icon="mdi:check"
            >
                Link sent to {{ $linkSentTo }}
            </tk:text>
        @endif
    </tk:form>
</tk:layout.auth>
```

```php live
public string $email = '';

public ?string $linkSentTo = null;

public function sendLink(): void
{
    $this->validate(['email' => 'required|email']);

    $this->linkSentTo = $this->email;
}
```

The `hero` slot fills the other half of the page on large screens, in place of the images found in `public/`; here a colored panel with a tagline. On small screens only the form shows.

### Error pages

```blade
<tk:layout.error>
    <tk:heading
        level="1"
        label="Page not found"
    />
    <tk:button
        href="/"
        label="Back home"
    />
</tk:layout.error>
```

The brand and the content centered on the screen.

## Props

### `tk:layout.sidebar` and `tk:layout.header`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `menu` | array | `null` | The main menu items, as `tk:nav` takes them (`label`, `href`, `icon`, `badge`...). |
| `userMenu` | array | `null` | The items of the account menu, as `tk:menu` takes them. |
| `appearance` | bool \| string | auto | The theme control: the selector inside the account menu, or a toggle button when there is no menu. `toggle` forces the button, `selector` the row, `false` none. See [Appearance](appearance.md). |

`tk:layout.header` also takes:

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `align` | string | `left` | Where the menu sits in the header: `left` (after the brand), `center` or `right` (before the account menu). |

### `tk:layout.auth`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `bg` | string \| array | images in `public/` | The image (or images, one picked per session) for the second half of the page. |
| `right` | bool | `false` | Puts the form on the right and the image on the left. |
| `appearance` | bool | `true` | `false` removes the light and dark mode toggle. |

`tk:layout.error` has no props of its own.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| all | default | The page content. |
| `tk:layout.sidebar`, `tk:layout.header` | `brand` | Content of the brand, in place of the app logo and name. |
| `tk:layout.sidebar`, `tk:layout.header` | `nav` | Menu items written as tags, added to `menu`. |
| `tk:layout.sidebar`, `tk:layout.header` | `header` | Content in the sidebar between the brand and the menu (and, in `tk:layout.header`, in place of the menu in the header row; the menu then moves to a second row under it). |
| `tk:layout.sidebar`, `tk:layout.header` | `sidebar` | Content at the bottom of the sidebar. |
| `tk:layout.sidebar`, `tk:layout.header` | `prepend`, `append` | Content at the start of the header, and before the account menu. |
| `tk:layout.sidebar`, `tk:layout.header` | `search`, `notification` | Content before the account menu, after `append`. |
| `tk:layout.sidebar`, `tk:layout.header` | `avatarMenu` | Items added to the account menu. |
| `tk:layout.sidebar` | `aside` | A sticky side column on the right of the content. |
| `tk:layout.auth` | `hero` | Content over the image half. On its own, without images, it still splits the page in two. |
| `tk:layout.auth`, `tk:layout.error` | `brand` | Content in place of the brand. |

## Customization

Classes and attributes on the tag go to the outer element. Each piece takes attributes through its prefix:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `header:` | `tk:layout.sidebar`, `tk:layout.header` | The header. |
| `sidebar:` | `tk:layout.sidebar`, `tk:layout.header` | The sidebar. |
| `sidebar-brand:`, `sidebar-menu:` | `tk:layout.sidebar`, `tk:layout.header` | The brand and the menu inside the sidebar. |
| `sidebar-open:`, `sidebar-close:` | `tk:layout.sidebar`, `tk:layout.header` | The buttons that open and close the drawer, named by their tooltips "Open menu" and "Close menu" (translated); `sidebar-open:tooltip="..."` replaces a name. |
| `brand:` | `tk:layout.header`, `tk:layout.auth`, `tk:layout.error` | The brand in the header, or above the content on the auth and error pages. |
| `menu:` | `tk:layout.header` | The menu in the header. |
| `area:` | `tk:layout.header`, `tk:layout.auth` | The row inside the header; the form half of the auth page. |
| `spacer:` | `tk:layout.sidebar`, `tk:layout.header` | The flexible space in the header. |
| `appearance:` | all but `tk:layout.error` | The account menu, or the theme toggle on the auth page. |
| `main:` | `tk:layout.sidebar`, `tk:layout.header` | The main content area. |
| `skip-link:` | `tk:layout.sidebar`, `tk:layout.header` | The "Skip to content" link. |
| `aside:` | `tk:layout.sidebar` | The aside column. |
| `container:` | `tk:layout.auth`, `tk:layout.error` | The centered column. |
| `card:`, `hero:` | `tk:layout.auth` | The card around the content (without an image), the image half. |

```blade
<tk:layout.sidebar
    :menu="$menu"
    sidebar:class="w-72"
    header:variant="subtle"
    main:class="pb-16"
>
    {{ $slot }}
</tk:layout.sidebar>
```

## Accessibility

The pieces are native landmarks: `<header>`, the menu's `<nav>`, labelled "Main menu" (in the sidebar, and in the header row of `tk:layout.header`), and `<main>`. `tk:layout.sidebar` and `tk:layout.header` start with a "Skip to content" link, hidden until it takes the focus (the first Tab on the page), that moves the focus to `<main>` (its `id`, `main-content` unless `main:id` gives another), past the sidebar and the header. The drawer buttons and the account menu have accessible names, and the drawer follows the sidebar's own keyboard handling.

## Behavior notes

- The list of hero images for `tk:layout.auth` is looked up once a day and cached; clear the cache after adding images.
- In `tk:layout.header`, the sidebar exists only for small screens: on large ones it is hidden and the menu is in the header.
- `tk:layout.sidebar` persists its sidebar (`tk:sidebar persist`): with `wire:navigate` links the menu keeps its scroll and its indicator slides to the new page's link. Pass `:sidebar:persist="false"` to turn it off, and `sidebar:name` to tell apart two of these layouts in one page.

## Related

- [Html](../guides/html.md): the page shell to put the layout in.
- [Header](header.md), [Aside](aside.md), [Footer](footer.md): the pieces, for a layout of your own.
- [Sidebar](sidebar.md), [Nav](nav.md), [Main](main.md): the sidebar, the menu and the content area.
