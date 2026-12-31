# Image

An `<img>` that loads lazily, keeps its shape while it loads, and shows a placeholder when it fails: product photos, article covers, galleries, any picture of content. For a person or a company use an avatar, for a stored file of any type a file preview.

## Usage

```blade
<tk:image
    src="https://picsum.photos/id/1018/800/450"
    alt="Mountains under a cloudy sky"
/>
```

The photo at its own size, never wider than its container, loaded only when it comes near the view (`loading="lazy"`) and decoded off the main thread (`decoding="async"`).

### Aspect ratio and fit

```blade
<tk:image
    src="https://picsum.photos/id/1025/800/800"
    alt="A dog wrapped in a blanket"
    ratio="16/9"
    rounded
    class="max-w-sm"
/>
<tk:image
    src="https://picsum.photos/id/1025/800/800"
    alt="A dog wrapped in a blanket"
    ratio="16/9"
    fit="contain"
    class="max-w-sm bg-zinc-100 dark:bg-zinc-800"
/>
```

Both boxes are 16:9 and as wide as their container allows: the space is kept before the photo arrives, so nothing below moves. The first is cropped to fill the box and has rounded corners; the second shows the whole square photo inside the box.

### When the image fails

```blade
<tk:image
    src="https://example.com/missing.jpg"
    alt="Cover of the report"
    ratio="4/3"
    class="w-48"
/>
<tk:image
    src="https://example.com/missing.jpg"
    fallback="https://picsum.photos/id/1040/400/300"
    alt="Cover of the report"
    ratio="4/3"
    class="w-48"
/>
<tk:image
    src="https://example.com/missing.jpg"
    alt="Project Atlas"
    initials="PA"
    ratio="square"
    rounded="full"
    class="w-24"
/>
```

The first shows a gray box with a broken image icon in place of the photo, the second loads the `fallback` image instead, and the third shows "PA" in a circle. The box keeps the `alt` as its accessible name.

### With a caption

```blade
<tk:image
    src="https://picsum.photos/id/1039/800/500"
    alt="A waterfall in a forest"
    caption="Iguazu Falls, seen from the Brazilian side."
    ratio="8/5"
    rounded
    class="max-w-md"
/>
```

A `<figure>` with the photo and the caption under it, in smaller, muted text.

### Responsive sources

```blade
<tk:image
    src="https://picsum.photos/id/1043/800/500"
    srcset="https://picsum.photos/id/1043/400/250 400w, https://picsum.photos/id/1043/800/500 800w, https://picsum.photos/id/1043/1600/1000 1600w"
    sizes="(min-width: 768px) 50vw, 100vw"
    width="800"
    height="500"
    alt="A city street at night"
/>
```

`srcset`, `sizes`, `width` and `height` go to the `<img>`, so the browser picks the file for the screen. With a numeric `width` and `height` and no `ratio`, the box takes that size (and keeps it as it shrinks), so the space is kept while it loads and when it fails.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `src` | `string` | `null` | The image. Without it, the placeholder shows. |
| `alt` | `string` | `null` | The text alternative, translated: what the image says to someone who can't see it. `alt=""` marks it as decorative. |
| `ratio` | `string\|number` | from `width` and `height` | The shape of the box: `16/9`, `4:3`, `1.5`, `square` (1:1) or `video` (16:9). The box takes the full width, and the image fills it as `fit` says. |
| `fit` | `string` | `cover` | How the image fills the box: `cover` (cropped), `contain` (whole), `fill`, `none` or `scale-down`. |
| `rounded` | `bool\|string` | `false` | Rounds the corners: `true` follows `size`, a size (`xs` to `3xl`) picks the radius, `full` makes a circle or pill, `none` none. |
| `caption` | `string\|slot` | `null` | Wraps the image in a `<figure>` with this `<figcaption>`. A string is translated. |
| `fallback` | `string\|slot` | `null` | A string is a second image tried when `src` fails; a slot replaces what the placeholder shows. |
| `initials` | `string` | `null` | Text the placeholder shows in place of the icon. |
| `icon` | `string` | `mdi:image-off-outline` | The placeholder's icon. |
| `size` | `string` | `md` | `xs` to `3xl`: the radius of `rounded`, the placeholder's icon and text, and the caption's text. |

`srcset`, `sizes`, `width`, `height`, `loading`, `decoding`, `fetchpriority`, `crossorigin`, `referrerpolicy`, `usemap` and `ismap` go to the `<img>`; `loading="eager"` and `fetchpriority="high"` suit an image at the top of the page.

## Slots

| Slot | Content |
|------|---------|
| `fallback` | What the placeholder shows when the image fails or has no `src`. |
| `caption` | The caption, with any HTML (a link to the author). |

## Customization

Classes and attributes go to the box around the image, or to the `<figure>` when there is a caption.

| Prefix | Goes to |
|--------|---------|
| `image:` | The `<img>` |
| `fallback:` | The placeholder |
| `icon:` | The placeholder's icon |
| `frame:` | The box around the image, when there is a caption |
| `caption:` | The `<figcaption>` |

```blade
<tk:image
    src="https://picsum.photos/id/1050/800/500"
    alt="A beach at sunset"
    ratio="16/9"
    image:class="object-bottom"
    class="max-w-sm shadow-lg"
/>
```

## Accessibility

- Always give `alt`. Describe what the image shows that matters on the page, not "image of". A purely decorative image gets `alt=""`, which screen readers skip; without `alt` the `<img>` has none, and screen readers may read its file name.
- When the image fails, the placeholder is a `role="img"` named by the `alt`, so the image still says the same; with `alt=""` it is hidden from screen readers.
- A caption is a `<figcaption>`, read with the image as its `<figure>`'s caption. It does not replace `alt`.

## Behavior notes

- A broken image is caught even when it failed before the page's scripts ran. The `fallback` image is tried once, without `srcset` and `sizes`; when it fails too, the placeholder shows.
- After a Livewire update, a failed image stays as it was (placeholder or `fallback`) while `src` stays the same; a new `src` is loaded, and the placeholder goes away when it loads.
- Without `ratio`, `width` and `height`, the box is as large as the image, and the placeholder is at least 96px square.
- `alt` and a string `caption` are translated: wrap data (a product name from the database) in `TALLKit::untranslated()`.
- The placeholder and the caption follow dark mode; the image itself is shown as it is.

## Related

- [Avatar](avatar.md): a person's or a company's picture, with initials and a status.
- [Card](card.md): a card with an image on top.
- [File](file.md): a stored file, with a preview of images, PDFs, video, audio and text.
- [Carousel](carousel.md): several images that slide.
