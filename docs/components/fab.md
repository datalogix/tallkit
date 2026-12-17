# Fab

A floating action button: the main action of a page ("New task") as a round button fixed at the bottom end corner of the screen, within reach of the thumb on a phone. It sits above the iPhone home indicator, is named by its `label` and leaves room at the end of the page so it never covers the last content.

## Usage

```blade
<tk:fab
    label="New task"
    href="https://tallkit.datalogix.com.br/"
/>
```

A 56px round button with a plus icon in the accent color, fixed 1rem from the bottom and end edges of the screen (plus the bottom safe area), linking to the page with `wire:navigate`. A screen reader announces it as "New task, link".

### As a button, only on small screens

```blade
<tk:fab
    label="New task"
    icon="mdi:pencil"
    wire:click="create"
    hide-from="lg"
/>
```

```php live
public int $created = 0;

public function create(): void
{
    $this->created++;
}
```

Without `href` it is a `<button type="button">` that runs its `wire:click` (with the loading spinner of [`tk:button`](button.md)), `x-on:click` or `action`. `hide-from="lg"` hides it, and its spacer, from the `lg` breakpoint up, where the same action usually sits in the page header.

## Props

### `tk:fab`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string | `Add` | The name of the action, translated: the `aria-label` and the tooltip. |
| `tooltip` | string \| false | `label` | The text shown on hover and focus. `false` shows none. |
| `icon` | string \| slot | `mdi:plus` | The icon shown in the button. |
| `href` | string | `null` | Makes it a link, followed with `wire:navigate` (unless external). Without it the fab is a button. |
| `hide-from` | string | `null` | `sm`, `md`, `lg`, `xl` or `2xl`: hides the fab and its spacer from that breakpoint up. Another value throws. |
| `spacer` | bool | `true` | `false` renders no spacer, for a page that already leaves room at its end. |
| `variant` | string | `primary` | A [`tk:button` variant](button.md#variants-and-colors). |
| `size` | string | `lg` | The icon size, as on [`tk:button`](button.md#sizes). The button stays 56px. |

Other attributes (`wire:click`, `action`, `color`, `confirm`, `navigate`, `target`...) are passed to the [`tk:button`](button.md) it renders.

## Customization

Classes and attributes go to the button or link. Attributes prefixed with `spacer:` go to the spacer.

| Prefix | Element |
|--------|---------|
| `spacer:` | The empty block that reserves room at the end of the page. |
| `icon:` | The icon. |

```blade
<tk:fab
    label="New task"
    href="https://tallkit.datalogix.com.br/"
    class="bottom-20"
    spacer:class="h-40"
/>
```

## Accessibility

A real `<a>` or `<button>` named by `aria-label` from `label`, which the tooltip also shows on hover and focus (it is not read twice: a tooltip equal to the name adds no description); the icon is hidden from assistive technology. It comes in the tab order where it is written, so put the tag at the end of the page content, after what it acts on. The target is 56×56px, above the 44px minimum of WCAG 2.5.5.

| Key | Action |
|-----|--------|
| Tab | Moves to the fab. |
| Enter, Space | Runs the action. On a link, only Enter follows it. |

## Behavior notes

- The fab is `fixed` at `end-4` and `bottom-[calc(1rem+env(safe-area-inset-bottom))]`, with `z-40`. `env(safe-area-inset-bottom)` is 0 unless the page draws under the home indicator, with `viewport-fit=cover` in its viewport meta tag (`<tk:html viewport="width=device-width, initial-scale=1, viewport-fit=cover">` on [`tk:html`](../guides/html.md)); without it the browser already keeps the page above it.
- The spacer is an empty `aria-hidden` block, rendered where the tag is, as tall as the fab plus its margins and the safe area (`calc(5.5rem + env(safe-area-inset-bottom))`). Put the tag at the end of the scrolling content so the spacer lands below the last item.
- The fab and its spacer are hidden when printing.
- `end` follows the writing direction: in a right-to-left page the fab sits at the bottom left.

## Related

- [Button](button.md): the same actions inside the page flow.
- [Dropdown](dropdown.md): when the floating action opens more than one choice, wrap a button in it instead.
