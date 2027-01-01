# Element

The building block behind buttons, links, badges, headings and texts: a label with an icon, a prefix, a suffix, a trailing icon, a badge and a keyboard hint around it, rendered as a `<span>`, a link or a button. Use it directly for an inline item that needs those parts but none of the styling of the higher-level tags.

```
tk:element
tk:element.wrapper
```

`tk:element.wrapper` renders a `tk:element` only when something would show, and nothing otherwise.

## Usage

```blade
<tk:element
    icon="mdi:calendar"
    label="Due tomorrow"
    suffix="2 tasks"
/>
```

A `<span>` with a calendar icon, the text "Due tomorrow" and a small muted "2 tasks" after it, side by side and vertically centered.

### As a link or a button

```blade
<tk:element
    href="/inbox"
    icon="mdi:inbox"
    label="Inbox"
    badge="12"
/>

<tk:element
    action="archive"
    icon="mdi:archive"
    label="Archive"
    kbd="E"
/>
```

```php live
public int $archived = 0;

public function archive(): void
{
    $this->archived++;
}
```

With `href` (or `route`) the element is an `<a>` that navigates with `wire:navigate`, and gets `aria-current="page"` and `data-current` while its URL is the current page. With `action` (or `type`) it is a `<button type="button">` that calls the Livewire method on click. The first shows a badge with 12 after the label; the second, an `E` key hint.

### Rendering only when there is something to show

```blade
<tk:element.wrapper
    :label="$user->nickname"
    class="text-sm"
/>
```

```php live
public ?string $nickname = 'Ada';

public function with(): array
{
    return ['user' => (object) ['nickname' => $this->nickname]];
}
```

When `$user->nickname` is empty nothing is rendered, not even an empty `<span>`; otherwise the same `<span>` as `tk:element`. Any other part with content, such as an `icon`, makes it render too.

### Parts around the label

```blade
<tk:element
    prefix="$"
    label="120.00"
    suffix="/month"
/>
<tk:element
    icon="mdi:folder"
    label="Projects"
    icon-trailing="mdi:chevron-right"
/>
<tk:element
    icon="mdi:inbox"
    label="Inbox"
    badge="12"
/>
<tk:element
    icon="mdi:magnify"
    label="Search"
    kbd="⌘K"
/>
<tk:element
    icon="mdi:bell"
    icon-dot
    label="Alerts"
/>
<tk:element
    icon="mdi:bell"
    icon-dot="3"
    label="Mentions"
/>
```

`prefix` and `suffix` are muted texts before and after the label, `icon-trailing` an icon after it, `badge` a small badge, `kbd` a keyboard hint and `icon-dot` a dot over the icon, with a count when given a value.

### External and disabled links

```blade
<tk:element
    href="https://laravel.com"
    external
    icon="mdi:open-in-new"
    label="Laravel"
/>
<tk:element
    href="/billing"
    disabled
    icon="mdi:lock"
    label="Billing"
/>
```

`external` opens the link in a new tab, without `wire:navigate`, with `rel="noopener noreferrer"` (the new page gets no `window.opener` and no referrer), added to a `rel` of the tag's own (`rel="me"` becomes `rel="me noopener noreferrer"`); `rel=""` leaves it out. A disabled link has no `href` and gets `role="link"` and `aria-disabled="true"`.

### Tooltip and info

```blade
<tk:element
    icon="mdi:cloud-check"
    tooltip="Synced 5 minutes ago"
/>
<tk:element
    label="Storage"
    info="Includes files and backups."
/>
```

`tooltip` shows a hint on hover and is the only name of an element with just an icon. `info` adds a help icon after the label, with its own tooltip.

### Prepend, append and slots

```blade
<tk:element label="Order #1042">
    <x-slot:prepend>
        <tk:avatar
            size="xs"
            name="Ana Souza"
        />
    </x-slot:prepend>

    <x-slot:append>
        <tk:badge
            size="sm"
            color="green"
        >
            Paid
        </tk:badge>
    </x-slot:append>
</tk:element>

<tk:element icon="mdi:account">
    <x-slot:label><strong>Ana</strong> replied</x-slot:label>
</tk:element>
```

`prepend` and `append` sit at the outer ends, around the icon and the badge. Any part also takes a slot with markup in place of its prop.

## Props

### `tk:element`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `as` | string | `span` | The tag to render. `href` turns it into `a`, and `type` or `action` into `button`. |
| `href` | string | `null` | The link URL: relative, or with a scheme in `tallkit.url.allowed_schemes` (`http`, `https`, `mailto`, `tel`, `sms` and `whatsapp` by default). Any other scheme (`file:`, `skype:`...) is dropped, and `javascript:`, `vbscript:` and `data:` always are. |
| `route` | string | `null` | A route name, turned into `href`. |
| `parameters` | array | `null` | The route parameters. |
| `external` | bool \| string | `false` | Opens the link in a new tab (`target="_blank"`) and turns off `wire:navigate`. A string is used as the `target`. `target="_blank"` on the tag has the same effect. A new tab gets `rel="noopener noreferrer"`, added to a `rel` of its own; `rel=""` leaves it out. |
| `navigate` | bool | auto | `wire:navigate` on the link. On by default, except for external links and links to a known file type (`.pdf`, `.zip`, `.csv`, images, audio, video...; a dot in a page's address, `/users/john.doe` or `/docs/v1.10`, doesn't count). `true` forces it, `false` turns it off. |
| `current` | bool \| string | from the URL | Marks the link as the current page. `true` sets `aria-current="page"`, a string sets that value (`step`, `location`...), `false` never marks it. |
| `exact` | bool | `false` | Counts the link as current only on its own URL, not on the pages under it. |
| `matchQuery` | bool | `true` | Compares the query string of `href` too, when it has one. |
| `type` | string | `button` | The button type, for a `<button>`. |
| `action` | string | `null` | A Livewire method called on click, as `wire:click`. Makes the element a button; ignored, with a warning in debug, when there is an `href`. |
| `confirm` | bool \| string \| array | `null` | Asks through [`tallkit.confirm()`](../guides/javascript.md#confirmations) before the click does anything: the `action` or `wire:click`, the link, the form submit, and the element's own `x-on:click`, modifiers included (`wire:click.prevent`, `x-on:click.stop`, whose `.prevent` and `.stop` still apply). `true` asks the default question, a string is the message, an array sets `title`, `message`, `confirm`, `cancel` and `danger`, and `phrase`, a text the user types before Confirm is enabled ([typed confirmation](modal.md#typing-to-confirm)). The texts are translated; the phrase is kept as written. |
| `tooltip` | string \| slot | `null` | A tooltip, translated. On a link or button with no text it is the accessible name too. |
| `ariaLabel` | string \| bool | `null` | The accessible name. A link or button shown with its label is named by its content (label, badge, suffix, keyboard hint...); it gets an `aria-label` only when nothing shows the label: the `label` when slot content takes its place, the tooltip when there is no label and no slot content. `false` leaves it out. |
| `info` | string \| slot | `null` | A help icon after the label, with this text as its tooltip. Replaces `iconTrailing`. |
| `kind` | string | `null` | Adds `data-tallkit-<kind>` to the element, for styling and for scripts. Used by the components built on it. |

Also accepts the [element props](../guides/shared-props.md#element-props): `prepend`, `icon`, `iconDot`, `prefix`, `label`, `suffix`, `iconTrailing`, `badge`, `kbd`, `append`.

### `tk:element.wrapper`

Takes the same props as `tk:element` and passes them on. It renders when the slot or any of `label`, `icon`, `prefix`, `suffix`, `iconTrailing`, `info`, `badge`, `prepend`, `append` or `kbd` has content.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:element` | default | The content, in place of `label`. |
| `tk:element` | `iconEmpty` | Content in the place of the icon, shown only when there is no `icon`. |
| `tk:element` | `iconTrailingEmpty` | Content in the place of the trailing icon, shown only when there is no `iconTrailing` and no `info`. |
| `tk:element.wrapper` | default | The content, in place of `label`. |

`icon`, `prefix`, `label`, `suffix`, `iconTrailing`, `badge` and `kbd` also accept a slot with any markup.

## Customization

Classes and attributes on the tag go to the element itself. Each part takes attributes through its prefix:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `icon:` | `tk:element` | The icon. |
| `icon-wrapper:` | `tk:element` | The element around the icon, when it has an `iconDot`. |
| `icon-dot:` | `tk:element` | The dot over the icon. |
| `content:` | `tk:element` | A `<span>` wrapping the label, added only when this prefix is used. |
| `prefix:` | `tk:element` | The prefix text. |
| `suffix:` | `tk:element` | The suffix text. |
| `icon-trailing:` | `tk:element` | The trailing icon. |
| `info:` | `tk:element` | The help icon. |
| `badge:` | `tk:element` | The badge. |
| `kbd:` | `tk:element` | The keyboard hint. |
| `tooltip:` | `tk:element` | The tooltip options: `tooltip:position`, `tooltip:align`, `tooltip:delay`, `tooltip:kbd`, `tooltip:open` (`click` to open it on a click instead of on hover, `manual`)... A `tooltip:kbd` written as a shortcut (`mod.k`) shows the keys of the user's platform, as [Kbd](kbd.md) does. |

```blade
<tk:element
    icon="mdi:star"
    label="Featured"
    icon:class="text-yellow-500"
    content:class="truncate max-w-40"
/>
```

## Accessibility

A link is a real `<a>` and an action a real `<button>`, so neither needs a role. A disabled link (`disabled` with `href`) has no `href` and carries `role="link"` and `aria-disabled="true"`. The current page link gets `aria-current`. A link that opens a new tab ends with a visually hidden "(opens in a new tab)" (translated); when the link has an `aria-label`, its own or one from the tooltip, the hint is added to it, since the label hides the content. The tooltip is linked with `aria-describedby`, unless it repeats the accessible name. An element with only an icon has no name of its own: give it a `tooltip` or an `aria-label`.

## Behavior notes

- `href` wins over `as`, and `type` or `action` win over `as` when there is no `href`.
- With both `href` and `action`, the link wins: it renders an `<a>` and the action is dropped, logged as a warning when `app.debug` is on. To run a Livewire action on a link, put `wire:click` on the tag (with `wire:navigate` the page may leave before the action ends, so prefer redirecting from the action).
- A `label` with line breaks keeps them, as `<br>`.
- A link or a button shown with its label is named by what it shows: the label with the prefix, suffix, badge, keyboard hint, the `info` text and an `iconDot` counter (`Inbox 12`). An `aria-label` of your own replaces all of it. An `iconDot` text longer than three characters, which the dot can't show, is read by screen readers (`icon-dot="New messages"`), also when an `aria-label` or a tooltip names the element: it joins the name, as the new tab hint does.
- `aria-current` is not set on a `<span>` or a `<p>`, even when `current` is true.
- A `wire:navigate` link gets `wire:current.ignore`, so Livewire doesn't replace its current state with its own exact-path rule (a link to a section stays current on the pages under it). A link inside a persisted element (`@persist`, a persisted sidebar) isn't rendered again on `wire:navigate`: when its current state comes from the URL, `data-current` and `aria-current="page"` follow the new URL by the same rule (`exact`, `matchQuery`); a `current` written on the tag stays as it is. A `wire:current` of your own on the tag leaves the link to Livewire.

## Related

- [Button](button.md): a styled button or link with variants, sizes and a loading spinner.
- [Badge](badge.md): a small colored label, which can also be a link or be closable.
- [Link](link.md), [Text](text.md), [Heading](heading.md): styled text built on this tag.
