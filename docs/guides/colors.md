# Colors

The components take their colors from CSS variables, so a `color` prop needs no Tailwind class of its own: each color is a palette class, `.tallkit-color-{name}`, that sets the same `--tallkit-*` variables to that color's shades. The accent color, used by primary buttons and accent variants, is a Tailwind theme color you can change, and so is the [focus color](#the-focus-color).

## Palettes

`red`, `orange`, `amber`, `yellow`, `lime`, `green`, `emerald`, `teal`, `cyan`, `sky`, `blue`, `indigo`, `violet`, `purple`, `fuchsia`, `pink`, `rose`, `slate`, `gray`, `zinc` and `stone` come with the package, in `resources/css/colors.css`. A component given `color="teal"` adds the `tallkit-color-teal` class and uses the variables, as in `bg-(--tallkit-soft) text-(--tallkit-on-soft)`:

```blade
<tk:badge color="teal">Active</tk:badge>
```

Two more palettes are not hues: `accent`, the app's [accent color](#the-accent-color) (`tallkit-color-accent`, which reads `--color-accent`, `--color-accent-content` and `--color-accent-foreground`), and `inverse`, dark in light mode and light in dark mode (`tallkit-color-inverse`, zinc). Every component with a `color` prop takes them, as `color="accent"` and `color="inverse"`. Where an older `variant="accent"` or `variant="inverse"` gives the same look (button, nav, header, footer, sidebar, aside), it stays as an alias. `TALLKit::colors()` lists the hues only (the ones `tk:avatar`'s `color="auto"` picks from); `TALLKit::isColor()` is true for `accent` and `inverse` too.

## Variants

`color` picks the palette; `variant` picks how much of it a component shows. Components that draw a surface (a badge, an alert, a status tile, a card, an avatar) share one set of names, from the strongest to the quietest:

| Variant | Look | Taken by |
|---------|------|----------|
| `solid` | Filled with the strong color (`--tallkit-solid`), light text on it (`--tallkit-on-solid`); a gray without a color. | badge, alert, status |
| `soft` | A tint of the color as the background (`--tallkit-soft`), a light gray without one. | badge, alert and status (their default), card |
| `subtle` | A faint neutral gray background whatever the color, which goes on the text (a badge, an avatar) or the icon (an alert) only. | badge, alert, avatar |
| `outline` | A border or ring, no background. | badge, alert, status, card, avatar |
| `ghost` | No background and no border. | status, card, avatar |

`soft` colors the background and `subtle` keeps it neutral, so `<tk:badge color="red" variant="subtle">` is red text on a gray pill. A component without a `variant` uses the default listed above; a card without one is a white panel with a border and a shadow, and a status tile takes the same look with `variant="card"`. `accent` and `inverse` are palettes, not variants, and go in `color`.

A tint of `inverse` would be a plain gray, so its soft surfaces are inverted instead: a card (its default box or `soft`), a soft alert and a soft status tile with `color="inverse"` take the frame background (`--tallkit-frame`), dark in light mode and light in dark mode, and [flip the color scheme](#color-schemes) of everything inside them: fields, tables, buttons, badges and texts in an inverse card are drawn as on a dark page in light mode, and as on a light page in dark mode. Their `outline`, `ghost` and `subtle` looks have no background to invert and stay as they are. `accent` keeps its tint, since it is a hue an app can change:

```blade
<div class="grid gap-4 sm:grid-cols-3">
    <tk:card
        color="inverse"
        title="Card"
    >
        An inverted panel.
    </tk:card>
    <tk:alert
        color="inverse"
        title="Alert"
        message="An inverted message."
    />
    <tk:status
        color="inverse"
        value="42"
        title="Status"
    />
</div>
```

Two families keep names of their own:

- **Buttons and toggles**, whose names come from before this vocabulary: `primary` and a color name are solid, `filled` is soft (a gray or tinted background; a button also takes `soft`, as its alias), `outline` a border on a white background, `ghost` transparent with a background on hover, and `subtle` a ghost with muted text and a fainter hover. A button at rest has no faint surface to show, so its `subtle` is the quietest button rather than a gray one. See [button](../components/button.md#variants-and-colors).
- **Layout frames** (header, footer, sidebar, aside), which fill a whole region of the page: left out, a light gray panel (an aside: no background, a border); `subtle` a white one (the quieter frame, against a gray page); `strong` a darker gray; `ghost` transparent; `none` no classes; and a color name, `accent` or `inverse` a filled frame (`--tallkit-frame`, `--tallkit-on-frame`). See [header](../components/header.md).

Variants that change a layout rather than a surface (`cards` and `segmented` on a checkbox or radio group, `bubble` on a comment, `flyout` on a modal...) are described on each component's page.

## A palette of your own

Add the name to `colors` in `config/tallkit.php`, so the components accept it, and define its class in your stylesheet, after the package import. The class sets seven shades, `--tallkit-100` to `--tallkit-800` (no 600), and the package derives most variables from them; it also sets the solid and fill colors, the ones that depend on how dark the color is:

```php
// config/tallkit.php
'colors' => ['brand'],
```

```css
@layer base {
    .tallkit-color-brand {
        --tallkit-100: var(--color-brand-100);
        --tallkit-200: var(--color-brand-200);
        --tallkit-300: var(--color-brand-300);
        --tallkit-400: var(--color-brand-400);
        --tallkit-500: var(--color-brand-500);
        --tallkit-700: var(--color-brand-700);
        --tallkit-800: var(--color-brand-800);
        --tallkit-solid: var(--color-brand-600);
        --tallkit-solid-hover: var(--color-brand-700);
        --tallkit-on-solid: var(--color-white);
        --tallkit-fill: var(--color-brand-600);

        @variant dark {
            --tallkit-fill: var(--color-brand-500);
            --tallkit-on-fill: var(--color-brand-950);
        }
    }
}
```

Here `--color-brand-*` are shades your `@theme` defines; any color value works. For a light color (like amber or yellow), use a dark text on the solid background, as in `--tallkit-solid: var(--color-brand-400)` with `--tallkit-on-solid: var(--color-brand-950)`. The variables, in pairs of a background and the text that goes on it:

| Variables | Used for |
|-----------|----------|
| `--tallkit-solid`, `--tallkit-solid-hover`, `--tallkit-on-solid` | Solid backgrounds, such as a colored primary button, and their hover. `--tallkit-solid` is also the strong text color. |
| `--tallkit-text` | Colored text: headings, texts, alerts, ghost and subtle buttons. |
| `--tallkit-soft`, `--tallkit-soft-hover`, `--tallkit-on-soft` | Soft, translucent backgrounds (badges, soft buttons, selected items) and their text. |
| `--tallkit-faint` | The lightest background, such as a hovered subtle button. |
| `--tallkit-border` | Tinted borders (alerts, badges, outline buttons). |
| `--tallkit-fill`, `--tallkit-on-fill` | Filled parts: a checked checkbox or radio, a selected day, a carousel indicator, the underline of a selected `line` tab (keep it at 3:1 on the page). |
| `--tallkit-ring`, `--tallkit-ring-soft` | The focus outline and the soft ring around it. |
| `--tallkit-pastel`, `--tallkit-on-pastel` | Pastel backgrounds, such as an avatar's initials, and their text. |
| `--tallkit-frame`, `--tallkit-on-frame` | The background of a header or footer with this color as its `variant`, and its text; with `inverse`, also a card, alert or status tile. |

The derived variables come from a rule in `resources/css/colors.css` that matches every `tallkit-color-*` class. Setting one in the palette class replaces it in both modes; set it again in `@variant dark` for a different dark value. A palette that sets every variable itself keeps working. `--tallkit-solid`, `--tallkit-solid-hover`, `--tallkit-on-solid`, `--tallkit-frame` and `--tallkit-on-frame` keep their light values in dark mode. Keep text on its background at WCAG AA contrast (4.5:1) in both modes, as the package palettes do.

The muted neutral text (a `subtle` text, a menu heading, a suffix, a description) is `zinc-500` in light mode and `zinc-400` in dark mode, read from `--tallkit-subtle` and `--tallkit-subtle-dark` when they are set. Surfaces where those fall under 4.5:1 set them: popovers and menus set `--tallkit-subtle-dark` to `zinc-300`, and the gray status tiles and kanban columns set `--tallkit-subtle` to `zinc-600` and `--tallkit-subtle-dark` to `zinc-300`. Set them on a gray panel of your own the same way (`class="bg-zinc-100 [--tallkit-subtle:var(--color-zinc-600)]"`).

## Color schemes

The `dark:` classes, the package's and yours, follow the page's mode, and inside a scheme panel the panel's scheme. Three classes make a panel:

| Class | Its content is drawn |
|-------|----------------------|
| `tallkit-scheme-dark` | As in dark mode, whatever the page's mode. The panel itself too. |
| `tallkit-scheme-light` | As in light mode, whatever the page's mode. The panel itself too. |
| `tallkit-scheme-inverse` | In the opposite of the scheme around it: the page's mode, or the scheme of the panel it sits in. The panel itself keeps the scheme around it, so its own `dark:` classes give it the inverted background. |

An inverse card, alert or status tile and an `inverse` or `accent` header, footer, sidebar or aside add `tallkit-scheme-inverse` themselves. To force a scheme, give a card, header, footer, sidebar or aside `scheme="dark"` or `scheme="light"`, or put the class on your own markup:

```blade
<div class="grid gap-4 sm:grid-cols-2">
    <tk:card
        scheme="dark"
        title="Always dark"
    >
        <tk:input
            label="Name"
            placeholder="Ana Souza"
        />
    </tk:card>
    <tk:card
        scheme="light"
        title="Always light"
    >
        <tk:input
            label="Name"
            placeholder="Ana Souza"
        />
    </tk:card>
</div>
```

A dark sidebar in a light app is `<tk:sidebar scheme="dark">`. The prop is on the panels that draw a region of their own; an alert or a status tile already takes its colors from its palette, and `color="inverse"` covers the inverted look. `inverse` ignores `scheme`, being the opposite of its surroundings by definition; on an `accent` frame, `scheme` replaces the inverse scheme its content takes by default. The nearest panel wins: a `tallkit-scheme-light` box inside a `tallkit-scheme-dark` sidebar is light again, and a dark box inside that one dark. A panel sets `color-scheme` too, so the browser's own scrollbars and controls follow it, and a forced (`dark` or `light`) panel sets the base text color, as the page's body does.

`inverse` is the opposite of the panel around it: an inverse card is light inside a dark sidebar and dark inside a light one, and inside an inverse header it is drawn as the page. Any two panels nested in each other, and forced panels up to three deep, get their scheme right; deeper chains that mix inverse and forced panels (an inverse box in an inverse card in a dark sidebar) may not, since the `dark` variant is repeated for every `dark:` class and is kept short. A popover, dropdown or modal opened from inside a panel takes the panel's scheme; place a modal outside the panel to keep the page's.

An `accent` frame's content takes the inverse scheme because the default accent is the page's inverse (dark in light mode, white in dark mode). With an accent of your own that stays dark (or light) in both modes, give the frame `scheme="dark"` (or `scheme="light"`) so its content matches it. Which one fits is up to the accent's lightness, which CSS cannot read.

### Media-based dark mode

The package's `dark` variant reads the `dark` class (what [`tk:html`](html.md) and [appearance](../components/appearance.md) set) and the scheme classes. An app that follows the system with `prefers-color-scheme` instead declares its own variant after the import; this one keeps the scheme panels working:

```css
@custom-variant dark {
    &:where(.tallkit-scheme-dark, :not(.tallkit-scheme-light):is(.tallkit-scheme-dark *:not(.tallkit-scheme-dark :is(.tallkit-scheme-light, .tallkit-scheme-inverse) *:not(.tallkit-scheme-dark [class*=tallkit-scheme-] .tallkit-scheme-dark *)))) {
        @slot;
    }

    @media (prefers-color-scheme: dark) {
        &:where(:not(.tallkit-scheme-light):is(.tallkit-scheme-light .tallkit-scheme-inverse *:not(.tallkit-scheme-inverse [class*=tallkit-scheme-] *), :not([class*=tallkit-scheme-] *), .tallkit-scheme-inverse .tallkit-scheme-inverse *)) {
            @slot;
        }
    }

    @media not (prefers-color-scheme: dark) {
        &:where(:not(.tallkit-scheme-light):is(.tallkit-scheme-inverse *:not(.tallkit-scheme-inverse [class*=tallkit-scheme-] *, :is(.tallkit-scheme-dark, .tallkit-scheme-inverse) .tallkit-scheme-inverse *:not(.tallkit-scheme-light .tallkit-scheme-inverse *)))) {
            @slot;
        }
    }
}
```

A variant of your own that leaves the scheme classes out still works for the page, but panels then keep the page's mode inside: an inverse card shows light fields on its dark background.

## The accent color

The accent is three Tailwind theme colors, defined in `resources/css/theme.css`:

| Variable | Light | Dark | Used for |
|----------|-------|------|----------|
| `--color-accent` | `zinc-800` | `white` | The background of primary buttons and accent variants. |
| `--color-accent-content` | `zinc-800` | `white` | Accent text on the page background. |
| `--color-accent-foreground` | `white` | `zinc-800` | Text on an accent background. |

Being theme colors, they also give you utilities such as `bg-accent` and `text-accent-foreground`. To change them, redefine them after the package import, in both modes. List the content of the [scheme panels](#color-schemes) next to `:root`, with the light values too, so inside a panel whose scheme differs from the page's your accent takes that scheme's values:

```css
@theme {
    --color-accent: var(--color-blue-600);
    --color-accent-content: var(--color-blue-600);
    --color-accent-foreground: var(--color-white);
}

@layer theme {
    :root,
    .tallkit-scheme-dark > *,
    .tallkit-scheme-light > *,
    .tallkit-scheme-inverse > * {
        --color-accent: var(--color-blue-600);
        --color-accent-content: var(--color-blue-600);
        --color-accent-foreground: var(--color-white);

        @variant dark {
            --color-accent: var(--color-blue-500);
            --color-accent-content: var(--color-blue-400);
            --color-accent-foreground: var(--color-white);
        }
    }
}
```

With `:root` alone, as in earlier versions, the page keeps your accent and a panel uses the package's (zinc in light, white in dark), which stays readable there.

## The focus color

The focus outline and the soft ring around it come from two Tailwind theme colors, defined in `resources/css/theme.css`:

| Variable | Default | Used for |
|----------|---------|----------|
| `--color-focus` | `blue-700` | The focus color in light mode. |
| `--color-focus-dark` | `blue-300` | The focus color in dark mode, including a dark area inside a light page. |

They color the focus of fields, buttons, links, nav items, badges, avatars, the slider thumb, the editors (and a selected image in them) and the other components with no `color` of their own; a `color` prop uses its palette's `--tallkit-ring` instead. The default stays blue, which keeps its contrast whatever the accent is. To change it, redefine both after the package import:

```css
@theme {
    --color-focus: var(--color-teal-800);
    --color-focus-dark: var(--color-teal-300);
}
```

The dark value follows the `dark` variant on every element, not only the page root, so a [scheme panel](#color-schemes) or any element with the `dark` class gets it and its outline stays visible; a light panel inside a dark page gets the light value back. You can use the color in your own markup too, as in `focus-visible:outline-focus`.

Pick colors with a contrast of at least 3:1 against the backgrounds they sit on, in both modes, as WCAG 2.2 asks of a focus indicator (Focus Appearance and Non-text Contrast). A focus color equal to the accent disappears around an accent-colored button or on an accent-colored background.

## Disabled opacity

Disabled controls fade with the `opacity-disabled` utility, from the `--opacity-disabled` theme variable in `resources/css/theme.css`: `50%` in light mode, `40%` in dark mode. You can use it in your own markup too, as in `disabled:opacity-disabled`. To change it, redefine it after the package import, in both modes:

```css
@theme {
    --opacity-disabled: 60%;
}

@layer theme {
    :root {
        @variant dark {
            --opacity-disabled: 50%;
        }
    }
}
```

## Placeholders

The placeholder of the fields (text inputs, selects, comboboxes, date and time pickers) is `zinc-500` in light mode. In dark mode it is white at 60% opacity, 70% inside a popover, so it adapts to the surface under it: about 5.8:1 on the page, 5.1:1 in a card or a modal and 4.7:1 in a popover, while it stays clearly dimmer than the white value (2.3:1 apart on the page, 1.6:1 in a popover). The `tallkit-placeholder-text` utility gives the same colors to a placeholder of your own.

## Touch targets

Buttons, menu items and field triggers are 40px high (36px at `sm`), which is above the 24px that WCAG 2.2 asks at level AA. For the 44px of the touch guidelines (level AAA), add this to your CSS, after the import of the package's stylesheet. It applies on touch screens only (`pointer: coarse`), whatever the screen width:

```css
@media (pointer: coarse) {
    :is(input, select, button)[data-tallkit-control],
    [data-tallkit-combobox][data-tallkit-control],
    [data-tallkit-menu-item],
    [data-tallkit-button] {
        min-height: 2.75rem;
    }

    /* Buttons inside another component keep their size: the clear and show-password buttons of a field and of a
       combobox, the close button of a badge, the days of a calendar, the editor toolbar, the actions of an uploaded file. */
    :is([data-tallkit-field-control], [data-tallkit-combobox], [data-tallkit-badge], [data-tallkit-calendar], [data-tallkit-editor-toolbar], [data-tallkit-upload-item]) [data-tallkit-button]:not([data-tallkit-control]),
    [data-tallkit-copyable-content],
    [data-tallkit-copyable-target],
    [data-tallkit-control]:is([multiple], [type='range']) {
        min-height: revert-layer;
    }
}
```

It covers every button (links shown as buttons included), every menu item, and the triggers of inputs, selects, comboboxes, date pickers and time pickers; checkboxes, radios, switches, sliders and multiple selects keep their size. The control itself grows: a larger touch area around a smaller control would overlap its neighbors in a dense layout.

Leave the rules outside any `@layer`: the package gives some controls a minimum height of their own (the select has `min-h-10`), and only CSS outside the layers wins over it; `revert-layer` then gives the buttons inside other components back the size the package and your classes set. A utility on a tag needs `!` to win over the rules: a button that must stay small, in a dense toolbar, takes `class="pointer-coarse:min-h-0!"`. An icon-only button also needs the width, which the rules leave alone: `class="pointer-coarse:min-w-11"`. To give the minimum to a few controls only, skip the CSS and put `pointer-coarse:min-h-11` on their tags.

## How the package CSS layers with yours

- The palettes and the focus style are in Tailwind's `base` layer; the styles of layouts, tables, editors and animations, and parts of the fields, are in the `components` layer. A utility you put on a component is in the `utilities` layer, so it wins over both: `focus-visible:outline-red-600` replaces the package's focus outline, and a class passed through a prefixed attribute (`tooltip:class`, `cell:class`) applies as written.
- The surface, border, focus ring and disabled and read-only states of the form controls are utilities of the package (`tallkit-control-*`), in the `utilities` layer with yours; Tailwind places them before single-property utilities, so yours still wins with no `!`. Put it on the control through its prefix (`input:class="bg-yellow-50"`): `class` on the tag goes to the wrapper around it.
- A few rules stay outside the layers because they must win over utilities, such as `x-cloak`, the page scroll lock of an open modal, forced colors mode, and the text colors inside a frame.
- A header, footer, sidebar or aside with a frame `color` or `variant` (a color or `accent`) gets the `tallkit-frame` class, and so does a solid alert or status tile. Inside it, the nav, nav items, brand, headings, texts, links, avatars and plain buttons take the frame's text color, a neutral badge a tint of it, the focus outline uses the frame's text color (`--tallkit-frame-ring`, so a primary button's outline doesn't take the button's own text color), and the nav's current item and indicator are drawn in the current color too. That rule is outside the layers, so a text color of your own on those elements needs `!`, as in `text-yellow-300!`. It stops at a popover, dialog or card opened inside the frame, which keep their own colors. Inside an `accent` frame, the accent and its foreground swap (as variables), so a `primary` button there is drawn in the frame's opposite colors and a class of your own, such as `bg-red-600`, still wins. `inverse` frames and surfaces [flip the color scheme](#color-schemes) instead, so the components inside keep their own colors and your classes win as usual.
