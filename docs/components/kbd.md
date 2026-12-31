# Kbd

A keyboard key or shortcut, shown in a small gray box, as in "Press ⌘K to search". Buttons, menu items and inputs render it from their `kbd` prop; use the tag directly in text.

## Usage

```blade
Press <tk:kbd label="Ctrl K" /> to search.
```

A `<kbd>` with "Ctrl K" in semibold, on a light gray rounded background (translucent white in dark mode), inline with the text.

### Without the box

```blade
<tk:kbd
    variant="text"
    size="sm"
>
    ⌘K
</tk:kbd>
```

`text` drops the background and padding, leaving only the text in the key style, for tight places such as a menu item.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl'] as $size)
    <tk:kbd :$size>⌘K</tk:kbd>
@endforeach
```

`size` sets the font size and padding, from `xs` to `3xl`.

### A shortcut for the user's platform

```blade
Press <tk:kbd shortcut="mod.k" /> to search.
<tk:kbd shortcut="mod.shift.p" />
<tk:kbd shortcut="slash" />
```

The shortcut is written as Alpine key modifiers, the same format as the `shortcut` prop of [`tk:modal`](modal.md) and [`tk:command.modal`](command.md), with `mod` for the platform's main modifier. On macOS and iOS the first shows "⌘K" and the second "⇧⌘P"; on Windows, Linux and Android, "Ctrl K" and "Ctrl Shift P". `slash` is "/" everywhere.

### Shortcut combinations

```blade
<dl class="grid w-full max-w-xs gap-2 text-sm">
    @foreach (['Search' => ['⌘', 'K'], 'Save' => ['⌘', 'S'], 'Command palette' => ['⇧', '⌘', 'P']] as $action => $keys)
        <div class="flex items-center justify-between">
            <dt class="text-zinc-600 dark:text-zinc-400">{{ $action }}</dt>
            <dd class="flex gap-1">
                @foreach ($keys as $key)
                    <tk:kbd :label="$key" />
                @endforeach
            </dd>
        </div>
    @endforeach
</dl>
```

One key per box, side by side, for a list of shortcuts.

### Inside other components

```blade
<tk:button
    icon="mdi:magnify"
    label="Search"
    kbd="⌘K"
/>
<tk:input
    name="q"
    kbd="/"
/>
```

The button shows the hint after its label; the input, at the end of the box. Both use this tag, so their `kbd` takes a shortcut too, when it has a modifier: `kbd="mod.k"` shows "⌘K" or "Ctrl K", while `kbd="/"` or `kbd="Ctrl K"` is shown as written.

```blade
<tk:button
    icon="mdi:magnify"
    label="Search"
    kbd="mod.k"
/>
```

## Props

### `tk:kbd`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The key text, translated. The default slot takes its place. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font size and padding. |
| `variant` | string | box | `text` renders the text only, without background or padding. |
| `shortcut` | string | `null` | A shortcut in Alpine's key modifier syntax (`mod.k`, `ctrl.shift.p`, `alt.enter`, `slash`), shown with the keys of the user's platform. `mod` is ⌘ on Apple platforms and Ctrl elsewhere. Takes the place of `label` and the slot. A `label` written this way with at least one modifier (`mod`, `ctrl`, `cmd`, `super`, `meta`, `alt`, `shift`) is read as a shortcut too. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `prefix`, `suffix`...).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:kbd` | default | The key text, in place of `label`. |

## Customization

Classes and attributes go to the `<kbd>` element.

```blade
<tk:kbd
    label="Esc"
    class="font-mono uppercase"
/>
```

## Accessibility

A native `<kbd>`, which marks the text as keyboard input. It has `pointer-events-none`, so it never takes clicks from the button or item around it. In forced colors mode (Windows high contrast) the key cap gets a border in the system text color, which replaces the background that mode removes; `variant="text"` stays plain.

With `shortcut`, the keys of the other platform are hidden with `display: none`, so assistive technology reads only the ones shown: "⌘K" is read by VoiceOver as "command K".

## Behavior notes

- With no label, no slot content and no `shortcut`, nothing is rendered.
- The `<kbd>` gets `dir="ltr"`, so keys keep their order in right-to-left pages ("⌘⇧K", not "K⌘⇧"), also inside buttons and menu items. A label or slot written in a right-to-left script (Arabic, Hebrew) is left to the page's direction, and a `dir` on the tag wins.
- The server cannot know the user's platform, so a `shortcut` renders the keys of both and shows the ones its guess picks: Apple when the request's `Sec-CH-UA-Platform` header or user agent names macOS or iOS, the others otherwise. The script then marks the real platform on `<html>` (`data-tallkit-platform="apple"` or `"other"`), and CSS shows the matching keys. When the guess is right, which is the usual case, nothing moves; it only changes on a page cached for another platform or a browser that hides its own.
- Keys are named as each platform writes them: Apple joins ⌃ ⌥ ⇧ ⌘ and the key with no space ("⌥⇧N", "⌘↩"), the others write Ctrl, Alt, Shift, Meta and the key with spaces ("Alt Shift N", "Ctrl Enter"). `slash`, `comma`, `period`, `minus`, `equal`, the arrows, `escape` (Esc) and `space` have their own names; a single letter is upper-cased. The word names (Ctrl, Alt, Shift, Meta, Space, Esc, Enter, Tab, Backspace, Del, and a key like `page-down` as "Page Down") are translation keys, so `pt_BR` shows "Ctrl Espaço"; a tooltip's `tooltip:kbd` shortcut uses the same names.

## Related

- [Button](button.md), [Input](input.md): show a key hint with their `kbd` prop.
- [Modal](modal.md), [Command](command.md): open from a keyboard `shortcut` written in the same format.
- [Badge](badge.md): a small colored label for counts and statuses.
