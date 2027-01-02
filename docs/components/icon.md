# Icon

An SVG icon from any [Iconify](https://icon-sets.iconify.design) collection, rendered inline on the server, so it takes the current text color and needs no JavaScript or icon font. It also shows an image from a URL, or any content in the slot, at the same size.

## Usage

```blade
<tk:icon name="mdi:home" />
```

A 24px house icon in the color of the surrounding text. A name without a collection (`home`) is looked up in the collections of `tallkit.icon.collections`, in order (`mdi` first): `home` is `mdi:home`. The icon is decorative: hidden from screen readers.

### From a specific collection

```blade
<tk:icon
    name="ph:house"
    size="lg"
/>
<tk:icon
    name="heroicons:trash"
    class="text-red-500"
/>
```

`collection:name` picks the icon from that collection, as named on Iconify. Classes go to the `<svg>`, so color and size utilities apply directly.

### Icon alias

```blade
<tk:icon
    icon="lucide:house"
    size="lg"
/>
```

`icon` is an alias of `name`, for when `name` is taken by another attribute.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <tk:icon
        name="mdi:star"
        :$size
    />
@endforeach
```

`size` sets the width and height, from `xs` to `3xl`.

### Colors

```blade
<tk:icon
    name="mdi:check-circle"
    size="lg"
    class="text-green-500"
/>
<tk:icon
    name="mdi:alert"
    size="lg"
    class="text-amber-500"
/>
<tk:icon
    name="mdi:close-circle"
    size="lg"
    class="text-red-500"
/>
<tk:icon
    name="mdi:information"
    size="lg"
    class="text-sky-500"
/>
```

Classes go to the `<svg>`, so text color utilities apply directly. Without one, the icon takes the color of the surrounding text.

### An icon that means something

```blade
<tk:icon
    name="mdi:trash-can"
    tooltip="Delete"
/>
<tk:icon
    name="mdi:star"
    aria-label="Favorite"
/>
```

The first shows "Delete" in a tooltip on hover and on keyboard focus (it becomes focusable for that), and the text is also its accessible name. The second is announced as an image named "Favorite". Give a name to any icon that conveys information not written next to it.

### Label and tooltip

```blade
<tk:icon
    name="mdi:lock"
    aria-label="Private"
    tooltip="Only you can see this"
/>
```

With both `aria-label` and `tooltip`, the label names the icon and the tooltip describes it.

### An image or any content

```blade
<tk:icon name="https://picsum.photos/seed/logo/64" />
<tk:icon tooltip="Celebrate">🎉</tk:icon>
```

An absolute URL (starting with `https://` or another scheme) is shown as an image, cropped to the icon size; a path such as `/logo.png` is read as an icon name, so pass it in `image` instead. Without a name, the slot is rendered in place of the icon.

### Livewire state

```blade
<tk:icon
    :name="$favorite ? 'mdi:heart' : 'mdi:heart-outline'"
    size="xl"
    class="text-pink-500"
/>
<tk:button
    size="sm"
    wire:click="$toggle('favorite')"
>
    {{ $favorite ? 'Unfavorite' : 'Favorite' }}
</tk:button>
```

```php live
public bool $favorite = false;
```

The icon name can come from component state: the button toggles `$favorite`, and the outlined heart becomes a filled one.

## Props

### `tk:icon`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | The icon: `name`, `collection:name`, or an image URL. |
| `icon` | string | `null` | Same as `name`, for when `name` is taken by another attribute. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the width and height. |
| `tooltip` | string \| slot | `null` | A tooltip, translated. On an icon with no `aria-label`, it is also the accessible name. An `aria-label` given to the icon is translated too. |
| `image` | string | from `name` | An image URL, in place of a name. |
| `svg` | string | from `name` | SVG markup to render as is, in place of a looked-up icon. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:icon` | default | Content rendered in place of the icon when there is no `name`, `image` or `svg`. |

## Customization

Classes and attributes go to the `<svg>` (or the `<img>`). Tooltip options take the `tooltip:` prefix (`tooltip:position`, `tooltip:delay`...).

```blade
<tk:icon
    name="mdi:information"
    tooltip="More details"
    tooltip:position="right"
    class="size-5 text-blue-500"
/>
```

## Accessibility

An icon with no tooltip and no `aria-label` is decorative: `aria-hidden="true"` and `focusable="false"` on the `<svg>`, `alt=""` on an image. With a tooltip or an `aria-label` it has `role="img"` and an accessible name; with both, the `aria-label` names it and the tooltip describes it. An icon with a tooltip gets `tabindex="0"` and a focus outline, so keyboard users can open the tooltip.

## Behavior notes

- Icons are looked up once and kept. For each collection the name can come from (the one in `collection:name`, or each of `tallkit.icon.collections` in order for a name without one), the icon is taken from `storage/app/tallkit/icons` or from the icons the package ships with; the next collection is tried only once this one is known not to have the icon. Otherwise the icon is asked to the Iconify API, and the answer is saved to that folder. The API is called after the response is sent, so a new icon renders nothing on that page and shows on the next load. With `tallkit.icon.fetch` set to `false` the API is never called while rendering, and only `php artisan tallkit:icons` fetches icons. Run that command at deploy to fetch every icon the views use ahead of time.
- With `APP_DEBUG` on, an icon that renders nothing logs a warning once per request naming it: not fetched yet (it is fetched after the response, or run `php artisan tallkit:icons`), Iconify did not answer, not found on Iconify, or not an icon name. Nothing is logged with `APP_DEBUG` off.
- Write names with their collection (`mdi:home`): the package views and the icons it ships with use them, so such a name renders a shipped icon at once, with no network. A name without one walks the configured collections and may wait for a fetch.
- A name that is not found renders nothing, and is not asked for again for a day (`tallkit.icon.missing_ttl`).
- The collections tried for a name without one are set in `config('tallkit.icon.collections')`. Changing them looks the names that were missing up again.
- Icons saved by an older version under names without a collection are not used: run `php artisan tallkit:icons` after updating so they are fetched again under their full names.
- An SVG from Iconify or from the icons folder is sanitized before it is stored or rendered: scripts, `<style>` elements, event attributes and external references are removed. The `svg` prop is rendered as is.
- The ids inside a looked-up icon (a flag's mask) get a suffix from where its tag is written, so the same icon twice on a page doesn't repeat them and a Livewire update renders them the same, without replacing the icon. The `svg` prop keeps its ids as written.
- An SVG with ids (a flag's mask, a gradient) gets a suffix on them, and on the `url(#...)` and `href="#..."` that point to them, unique to each render: the same icon twice on a page, or next to one an earlier Livewire update put there, doesn't repeat an id.

## Related

- [Element](element.md): the `icon` and `iconTrailing` props of buttons, badges and links render this tag.
- [Avatar](avatar.md): a round image, initials or icon for a person.
