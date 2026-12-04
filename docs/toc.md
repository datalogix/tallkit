# Table of contents

An "On this page" list of the headings of a part of the page, as links indented by level. The link of the section being read is highlighted as the reader scrolls, and clicking a link scrolls to its heading.

```
tk:toc
```

The list is built in the browser from the headings already on the page, so the tag takes no items: it reads `target`.

## Usage

```blade
<main>
    <h2 id="install">Install</h2>
    <h3 id="requirements">Requirements</h3>
    <h2 id="usage">Usage</h2>
</main>

<aside>
    <tk:toc class="sticky top-20" />
</aside>
```

Lists the `h2` and `h3` with an `id` inside `<main>`, the `h3` one step in. Headings without an `id` are left out. Positioning is up to your classes: `sticky` keeps the list in view while the page scrolls.

### Another area and other levels

```blade
<article
    id="guide"
    class="h-96 overflow-y-auto"
>
    <h4 id="guide-install">Install</h4>
    <h5 id="guide-requirements">Requirements</h5>
    <h4 id="guide-usage">Usage</h4>
</article>

<tk:toc
    target="#guide"
    levels="4,5"
/>
```

`target` is a CSS selector for the area to read, and `levels` the heading levels to list. When the headings scroll inside a box, the toc follows the scroll of that box, and clicking a link scrolls the box only.

### Link text and skipped headings

```blade
<h2
    id="v3"
    data-toc-label="3.0"
>
    Version 3.0: the big rewrite
</h2>
<h2
    id="drafts"
    data-toc-skip
>
    Unreleased notes
</h2>
```

`data-toc-label` on a heading replaces its text in the list; `data-toc-skip` leaves it out. Without `data-toc-label`, the link shows the heading's text without the heading's link to itself (the `#` of a `tk:heading anchor`, a markdown permalink).

### Under a sticky header

```blade
<main class="[&_:is(h2,h3)]:scroll-mt-20">
    <h2 id="setup">Setup</h2>
    <p>Install the package and publish its config.</p>
    <h2 id="deploy">Deploy</h2>
    <p>Build the assets and run the migrations.</p>
</main>
```

The current section is the last heading that reached the top of the scrolling area, below the heading's `scroll-margin-top` and the scroller's `scroll-padding-top`. Give the headings (or the page, with `scroll-pt-20` on `<html>`) the height of a sticky header: the browser uses the same values when it scrolls to the heading, so the link turns current exactly when its heading stops under the header.

### Label

```blade
<tk:toc label="Contents" />
<tk:toc :label="false" />
```

`label` replaces the "On this page" heading above the list; `false` hides it, and the `<nav>` keeps "On this page" as its accessible name.

## Props

### `tk:toc`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `target` | string | `main` | CSS selector of the area whose headings are listed. When nothing matches, the whole document is read. |
| `levels` | string \| array | `2,3` | The heading levels to list: `"2,3"`, `"h2,h3"` or `[2, 3]`, in any order. Values outside 1 to 6 are ignored. The lowest level is not indented; each next level is one step in. |
| `label` | string \| slot \| bool | "On this page" | The text above the list, translated. `false` hides it. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font size and spacing, like `tk:nav`. |

On the headings of the target:

| Attribute | Description |
|-----------|-------------|
| `id` | Required: a heading without one is not listed. The link points to `#id`. |
| `data-toc-label` | The text of the link, in place of the heading's text. Without it, the text is the heading's, minus a link inside it to the heading itself (`<a href="#id">`). |
| `data-toc-skip` | Leaves the heading out of the list. On an element around headings, inside the area read, it leaves them all out: a [`tk:preview`](preview.md) has it, so the headings of an example stay out of the page's toc. A toc reading inside that element still lists them. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:toc` | `label` | The content above the list, in place of the `label` prop. |

## Events

Dispatched on the toc's own element; it does not bubble.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:toc` | `changed` | `{ id }` | The current section changed, by scrolling or by a click on a link. `id` is the heading's `id`, or `null` when none of the listed headings is left visible (removed or hidden). It also fires once when the toc first finds headings, and an `x-on:changed` on the tag receives that one too. |

With Alpine:

```blade
<div x-data="{ section: null }">
    <tk:toc x-on:changed="section = $event.detail.id" />

    <p x-text="section"></p>
</div>
```

Calling a Livewire action:

```blade
<tk:toc x-on:changed="$wire.track($event.detail.id)" />
```

## Customization

Classes and attributes on the tag go to the `<nav>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `heading:` | `tk:toc` | The label above the list. |
| `list:` | `tk:toc` | The `<ul>` of the links. |
| `item:` | `tk:toc` | Each link. |

Each link has `data-level` (the heading level, `2` for an `h2`) and, when current, `data-current`, for styles of your own. Its indentation is `padding-inline-start: calc(var(--tallkit-toc-depth) * 1em)`, where `--tallkit-toc-depth` is `0` for the first level, `1` for the next...

```blade
<tk:toc
    class="sticky top-20"
    heading:class="uppercase tracking-wide text-xs"
    list:class="border-s border-zinc-200"
    item:class="-ms-px border-s border-transparent ps-[calc(0.75rem+var(--tallkit-toc-depth)*0.75rem)] data-current:border-sky-500 data-current:text-sky-600"
/>
```

## Accessibility

A `<nav>` landmark named by its label (`aria-labelledby`), or by "On this page" (translated) when the label is hidden. The links are in a list, so screen readers announce how many there are. The current link has `aria-current="location"`.

Clicking a link (or pressing Enter on it) scrolls to the heading and moves the focus there, as a native anchor link does, so the next Tab continues from that section: a heading with no `tabindex` gets `tabindex="-1"` for that. With `prefers-reduced-motion` the scroll is instant instead of smooth.

| Key | Action |
|-----|--------|
| Tab | Moves through the links. |
| Enter | Scrolls to the heading and moves the focus to it. |

## Behavior notes

- Until the script finds headings the toc is hidden, and it stays hidden (the `hidden` attribute, no empty box) when the target has none.
- The list is rebuilt when the target changes: a Livewire update, an Alpine template, a script adding or renaming headings (their `id`, `data-toc-label` and `data-toc-skip` are watched), and after `wire:navigate`. A toc inside a persisted element reads the new page's target.
- Headings inside the toc itself are never listed. Hidden headings (`display: none`, a closed tab) are listed but never become the current one.
- When the scroll reaches the end, the last heading in view becomes current: the last sections may be too short for their heading to reach the top.
- A click updates the URL hash with `history.replaceState`, without a new history entry, so Back still leaves the page (a new entry would make Livewire restore the page on Back). Ctrl, Cmd, Shift, Alt or a middle click do what the browser does with a link.
- After a click the clicked link stays current until the scroll ends, even when its heading cannot reach the top.
- When the headings scroll inside a box (an element with `overflow-y: auto` or `scroll` that overflows), the click scrolls that box only, not the page around it.

## Related

- [Nav](nav.md): navigation between pages; the toc fits in its column.
- [Heading](heading.md): headings with a `level` and an `id` for the toc to list.
- [Tab](tab.md): to switch content instead of scrolling to it.
