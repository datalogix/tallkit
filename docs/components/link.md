# Link

A text link in the body text style, underlined, that navigates with `wire:navigate` and marks itself when it points to the current page. Use it inside text and for secondary actions; for a link that looks like a button, use `tk:button` with `href`.

## Usage

```blade
Read the
<tk:link
    href="/terms"
    label="terms of service"
/>
before signing up.
```

An `<a>` with the text underlined, which loses the underline on hover. Clicking it navigates with `wire:navigate`, without a full page load. While the current URL is `/terms` or a page under it, the link has `aria-current="page"`.

### External links

```blade
<tk:link
    href="https://laravel.com"
    external
    icon-trailing="mdi:open-in-new"
>
    Laravel
</tk:link>
```

Opens in a new tab, without `wire:navigate`, with an icon after the text. `target="_blank"` on the tag does the same, and also adds `rel="noopener noreferrer"`, to a `rel` of its own too.

### Style

```blade
<tk:link
    href="/help"
    label="Help"
    :underline="false"
    size="sm"
    variant="subtle"
/>
<tk:link
    route="orders.show"
    :parameters="$order"
    label="View order"
    color="blue"
/>
```

```php live
public int $order = 1042;
```

The first has no underline until hovered, in smaller, muted text. The second builds the URL from a route and is blue; when the route doesn't exist, the link goes to `/`.

### Text style

```blade
<tk:link
    href="/account"
    label="Strong"
    variant="strong"
    weight
/>
<tk:link
    href="/pricing"
    label="Accent"
    variant="accent"
/>
<tk:link
    href="/blog"
    label="Large"
    size="lg"
/>
```

The props of `tk:text` work on a link: `size`, `variant` (`strong`, `subtle`, `accent`), `color` and `weight`.

### Icons, badge and info

```blade
<tk:link
    href="/help"
    icon="mdi:help-circle-outline"
    label="Help center"
/>
<tk:link
    href="/orders"
    icon-trailing="mdi:arrow-right"
    label="See all orders"
/>
<tk:link
    href="/messages"
    badge="3"
    label="Messages"
/>
<tk:link
    href="/settings/billing"
    info="Opens the billing settings"
    label="Billing"
/>
```

The element props sit around the text: `icon` before it, `icon-trailing` and `badge` after it, and `info` adds a help icon with a tooltip.

### Disabled and no href

```blade
<tk:link
    href="/reports"
    label="Reports"
    disabled
/>
<tk:link label="Not a link" />
```

`disabled` drops the `href` and sets `aria-disabled="true"`, so the link can't be followed. Without `href` or `route` the tag renders a `<p>` with the link style.

### Navigation from data

```blade
<nav class="flex flex-wrap gap-4">
    @foreach ($docs as $doc)
        <tk:link
            wire:key="doc-{{ $doc['slug'] }}"
            href="/components/{{ $doc['slug'] }}"
            :label="$doc['title']"
            :underline="false"
            exact
            class="aria-[current=page]:font-semibold aria-[current=page]:text-blue-600"
        />
    @endforeach
</nav>
```

```php live
public array $docs = [
    ['slug' => 'button', 'title' => 'Button'],
    ['slug' => 'dropdown', 'title' => 'Dropdown'],
    ['slug' => 'menu', 'title' => 'Menu'],
    ['slug' => 'link', 'title' => 'Link'],
];
```

Links built from data. The one that points to the current page gets `aria-current="page"`, styled here in bold blue; `exact` limits that to its own URL, leaving out the pages under it.

## Props

### `tk:link`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `underline` | bool | `true` | `true` underlines the link and removes the underline on hover; `false` does the opposite. |

Also accepts the props of `tk:text` (`size`, `scale`, `weight`, `variant`, `color`), the [element props](../guides/shared-props.md#element-props) (`label`, `icon`, `iconTrailing`, `badge`...), and what makes an element a link: `href`, `route`, `parameters`, `external`, `navigate`, `current`, `exact`, `matchQuery`. See [Element](element.md#props).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:link` | default | The link text, in place of `label`. |

## Customization

Classes and attributes go to the `<a>` element; the parts take the prefixes of the element props (`icon:`, `icon-trailing:`...).

```blade
<tk:link
    href="/changelog"
    label="What's new"
    class="font-medium"
    icon-trailing="mdi:arrow-right"
    icon-trailing:class="size-4"
/>
```

## Accessibility

A native `<a>` with `href`, so it is reached with Tab and opened with Enter. The link to the current page gets `aria-current="page"`. A disabled link (`disabled`) has no `href`, `role="link"` and `aria-disabled="true"`. A link that opens a new tab (`external`, `target="_blank"`) ends with a visually hidden "(opens in a new tab)" (translated), added to its `aria-label` when it has one.

## Behavior notes

- Without `href` or `route`, it renders a `<p>` with the link style and nothing to click.
- Links to a known file type (`.pdf`, `.zip`, `.csv`, images, audio, video...) and external links skip `wire:navigate`; a dot in a page's address (`/users/john.doe`, `/docs/v1.10`) doesn't make it a file. `navigate` forces it either way.
- A link opened in a new tab (`external` or `target="_blank"`) gets `rel="noopener noreferrer"`, added to a `rel` of its own when missing from it (`rel="nofollow"` becomes `rel="nofollow noopener noreferrer"`); `rel=""` leaves it out. The same goes for every component that renders a link through [`tk:element`](element.md): buttons, nav, menu and breadcrumb items, cards.

## Related

- [Button](button.md): `tk:button href="..."` for a link that looks like a button.
- [Element](element.md): the link props in detail.
- [Text](text.md): body text, which this tag is built on.
