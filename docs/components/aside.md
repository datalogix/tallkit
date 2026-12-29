# Aside

A secondary column next to the main content, for what complements the page without being part of it: a table of contents, related links, a summary. Use it as a sibling of `tk:main`; for the application's navigation column use `tk:sidebar`.

## Usage

```blade
<div class="min-h-screen">
    <tk:header>Acme</tk:header>

    <tk:main>Article content</tk:main>

    <tk:aside aria-label="Related">Related articles</tk:aside>
</div>
```

The element that holds `tk:main` becomes a grid, and the aside takes the column to the right of the main content, under the header, 16rem wide with a border on the side facing the content. Below the `lg` breakpoint it moves under the main content, at full width, with the border on top.

### Sticky

```blade
<div class="min-h-screen">
    <tk:header sticky>Acme</tk:header>

    <tk:main>Article content</tk:main>

    <tk:aside
        sticky
        aria-label="On this page"
    >
        <a href="#install">Install</a>
        <a href="#usage">Usage</a>
    </tk:aside>
</div>
```

The aside stays in view while the page scrolls. It is never taller than the space left in the viewport, so content that does not fit scrolls inside the aside. Below `lg` it is not sticky and grows with its content.

### Inside a layout

```blade
<tk:layout.sidebar
    aside:aria-label="Related"
    aside:class="w-80"
>
    Page content

    <x-slot:aside>Related articles</x-slot:aside>
</tk:layout.sidebar>
```

`tk:layout.sidebar` renders a sticky `tk:aside` when its `aside` slot has content, and no aside at all when it is empty. Attributes prefixed with `aside:` go to it.

### Outside the page grid

```blade
<tk:aside
    aria-label="Tip"
    class="w-auto"
>
    <tk:text
        icon="mdi:lightbulb-outline"
        label="Tip: press / to search the documentation."
    />
</tk:aside>
```

When the aside is not a sibling of `tk:main` it renders in the normal flow, as a bordered box.

### Variants

```blade
<div class="flex flex-wrap gap-4">
    @foreach (['subtle', 'strong', 'inverse', 'accent', 'blue', 'ghost'] as $variant)
        <tk:aside
            :$variant
            :aria-label="ucfirst($variant)"
            class="rounded-lg"
        >
            <tk:text :label="ucfirst($variant).' aside'" />
        </tk:aside>
    @endforeach
</div>
```

`variant` gives the aside a background, as on [`tk:header`](header.md#variants): `subtle` and `strong` keep the border on the side facing the content; `inverse`, `accent` and a color name (`blue`, `green`...) fill it without a border and give the texts, nav and plain buttons inside their text color; `ghost` and `none` drop the border too. Left out, the aside has no background and keeps its border.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `sticky` | bool | `false` | Keeps the aside in view while the page scrolls, from the `lg` breakpoint up, with its own scroll when the content is taller than the viewport. |
| `variant` | string | no background, a border | The background: `subtle` (white), `strong`, `inverse`, `accent` or a color name (`blue`, `green`...), and `ghost` (transparent) or `none` (no classes) without the border. `subtle` and `strong` keep the border. `inverse`, `accent` and the color names are aliases of `color`. Named as in the [variant vocabulary](../guides/colors.md#variants). |
| `color` | string | `null` | A frame in a palette: `accent`, `inverse` or a color name (`blue`, `green`...). Takes precedence over `variant`. |
| `scheme` | string | `null` | `dark` or `light`: draws the aside and its content in that [color scheme](../guides/colors.md#color-schemes) whatever the page's mode. With `accent`, use the scheme that matches your accent; `inverse` ignores it. |
| `ariaLabel` | string | none | The accessible name of the landmark, translated. |

## Slots

| Slot | Description |
|------|-------------|
| default | The content of the aside. |

## Customization

Classes and attributes go to the `<aside>` element. The default width (`w-64`) gives way to any width class passed; below `lg` the aside is always as wide as the page.

```blade
<div class="min-h-screen">
    <tk:main>Article content</tk:main>

    <tk:aside class="w-80 bg-zinc-50 dark:bg-zinc-900">Related articles</tk:aside>
</div>
```

## Accessibility

Renders an `<aside>` element, which is a `complementary` landmark. Give it an `ariaLabel` when the page has more than one, so they can be told apart. It adds no keyboard interaction of its own: the content is reached in the normal tab order, and focusing something out of sight in a sticky aside scrolls the aside to it.

## Behavior notes

- The grid placement depends on the parent: the aside only goes to the side column when it is a direct child of the same element as `tk:main`. Anywhere else it renders in the normal flow, as a bordered box.
- A sticky aside sticks at the distance from the top it has when the page loads, which is the height of the header above it. With a header that is not sticky, that gap stays empty above the aside once the header scrolls away; pair it with `<tk:header sticky>` to keep the space filled.
- The sticky offset and the maximum height are recalculated when the window or the page content is resized.
- The position is set by the script as an inline style, and it survives Livewire updates.
- In a right-to-left page the border moves to the other side of the aside.

## Related

- [Sidebar](sidebar.md): the navigation column on the other side of the page, which can collapse and turn into a drawer on small screens.
- [Main](main.md): the main content the aside sits next to.
- [Layout](layout.md): `tk:layout.sidebar`, a full page layout that already places a sticky aside from its `aside` slot.
