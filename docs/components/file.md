# File

A file already stored (a comment's attachment, an invoice, a document): its icon by type, its name and its size, as a link that opens or downloads it, or shown in the page. For picking and sending files, use [Upload](upload.md).

```
tk:file
├── tk:file.group
└── tk:file.preview
```

## Usage

```blade
<tk:file
    name="Q3 report.pdf"
    url="https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf"
    :bytes="1258291"
/>
```

A bordered pill with the PDF icon, the name and "1.2 MB" in muted text, as a link to the file. A long name is cut with an ellipsis (the full name is its tooltip) and the size stays visible.

### Download or open in a new tab

```blade
<tk:file
    name="Invoice 2024-118.pdf"
    url="https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf"
    :bytes="48213"
    download
/>
<tk:file
    name="Contract.pdf"
    url="https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf"
    external
/>
```

`download` adds the `download` attribute and a download icon at the end; `download="name.pdf"` also suggests the name to save it as. `external` opens the file in a new tab, with an icon at the end and "(opens in a new tab)" for screen readers.

### Type and icon

```blade
<tk:file
    name="Budget"
    type="xls"
/>
<tk:file
    name="Scan"
    type="image/png"
/>
<tk:file
    name="Signed contract.pdf"
    icon="mdi:file-sign"
/>
```

The icon follows the type, read from the `type` prop (a kind such as `pdf`, `image`, `xls`, or a MIME type such as `application/pdf`), else from the extension of the name or the URL. `icon` replaces it, and `:icon="false"` hides it. Without a `url`, the file is shown but is not a link.

### A group of files

```blade
<tk:file.group
    label="Attachments"
    :items="[
        ['name' => 'Q3 report.pdf', 'url' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf', 'bytes' => 1258291],
        ['name' => 'Photo.jpg', 'url' => 'https://picsum.photos/id/1015/800/600', 'bytes' => 245760],
        ['name' => 'Data.csv', 'bytes' => 3120],
    ]"
/>
<tk:file.group
    label="Documents"
    list
    file:download
>
    @foreach ([['name' => 'Agreement.docx', 'bytes' => 52000], ['name' => 'Backup.zip', 'bytes' => 73400320]] as $document)
        <tk:file
            :name="$document['name']"
            :bytes="$document['bytes']"
        />
    @endforeach
</tk:file.group>
```

Files from `items` (each an array of `tk:file` props, or a URL) or written inside, in a row that wraps, or one per line with `list`. The group is a `role="group"` named by `label`; `file:*` attributes go to each file of `items`.

### Preview in the page

```blade
<tk:file.preview
    name="Q3 report.pdf"
    url="https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf"
/>
<tk:file.preview
    name="Mountains.jpg"
    url="https://picsum.photos/id/1018/1200/800"
/>
<tk:file.preview
    name="Flower.mp4"
    url="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
/>
<tk:file.preview
    name="Backup.zip"
    url="https://example.com/files/backup.zip"
    :bytes="73400320"
/>
```

A PDF is shown in a frame and an image fits the width, both up to 70% of the screen height and loaded when they come near the view. A video or an audio file plays in the browser's own player, with its controls and never on its own. A text, CSV or code file is fetched when it comes near the view and shown as plain text, up to `max-bytes` (100 KB), with "Showing the first 100 KB." under a longer file. Any other type, or a video, audio or text file the browser cannot load, shows an empty state with the file's icon, its name, "No preview available" and its size, and a Download button.

## Props

### tk:file

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | `string` | the URL's file name | The name shown, cut with an ellipsis when long. |
| `url` | `string` | `null` | Where the file is. Without it (or with an unsafe scheme such as `javascript:`), the file is a `<div>`, not a link. |
| `bytes` | `int` | `null` | The size in bytes, shown with `TALLKit::formatFileSize()`, so it follows the locale (`1,2 MB` in pt_BR). |
| `type` | `string` | from the name or URL | The kind (`image`, `video`, `audio`, `pdf`, `doc`, `xls`, `ppt`, `archive`, `text`, `csv`, `code`, or one of `tallkit.upload.file_types`) or a MIME type. It picks the icon. |
| `icon` | `string\|slot\|false` | by type | Replaces the icon; `false` hides it. |
| `download` | `bool\|string` | `null` | Downloads the file instead of opening it; a string is the name to save it as. Browsers only honor it for files on the same origin. |
| `external` | `bool` | `null` | Opens the file in a new tab. `target="_blank"` does the same. Ignored with `download`. |
| `size` | `string` | `md` | `xs` to `3xl`: font, icon and padding. |

### tk:file.group

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | `array` | `null` | The files: arrays of `tk:file` props, or URLs. |
| `list` | `bool` | `null` | One file per line, full width, instead of a wrapping row. |
| `label` | `string` | `null` | The group's accessible name (`aria-label`), translated. |
| `size` | `string` | `md` | The gap between the files and the size of the files from `items`. |

### tk:file.preview

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | `string` | the URL's file name | The image's `alt`, the frame's `title` or the empty state's title. |
| `url` | `string` | `null` | Where the file is. Without it, the empty state shows without the Download button. |
| `bytes` | `int` | `null` | The size, shown in the empty state. |
| `type` | `string` | from the name or URL | As on `tk:file`: `image`, `pdf`, `video`, `audio`, `text`, `csv` and `code` are shown in the page. |
| `download` | `bool\|string` | `true` | The Download button of the empty state; a string is the name to save the file as, `false` hides the button. |
| `max-bytes` | `int` | `102400` | How much of a text, CSV or code file is fetched and shown. |
| `size` | `string` | `md` | The size of the empty state and its button. |

## Slots

| Slot | Tag | Content |
|------|-----|---------|
| default | `tk:file` | Placed after the size, inside the link. |
| `icon` | `tk:file` | Replaces the icon. |
| default | `tk:file.group` | `tk:file` tags, after the ones from `items`. |

## Customization

Classes and attributes go to the root: the link (or `<div>`) of `tk:file`, the group's `<div>` and the preview's frame.

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `icon:` | `tk:file` | The type icon |
| `name:` | `tk:file` | The name |
| `bytes:` | `tk:file` | The size |
| `action-icon:` | `tk:file` | The download or new tab icon at the end |
| `file:` | `tk:file.group` | Each file from `items` |
| `image:` | `tk:file.preview` | The `<img>` |
| `pdf:` | `tk:file.preview` | The `<iframe>` |
| `video:` | `tk:file.preview` | The `<video>` |
| `audio:` | `tk:file.preview` | The `<audio>` |
| `text:` | `tk:file.preview` | The `<pre>` of a text file |
| `truncated:` | `tk:file.preview` | The "Showing the first…" line under a long text file |
| `empty:` | `tk:file.preview` | The [empty state](empty.md) |
| `download:` | `tk:file.preview` | The Download button |

```blade
<tk:file.preview
    name="Q3 report.pdf"
    url="https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf"
    pdf:class="h-[32rem]"
/>
```

## Accessibility

- The link's name is the file name and its size; the icons are hidden from screen readers. A file opened in a new tab adds "(opens in a new tab)".
- The link is at least 44px high and shows the focus outline when reached with the keyboard.
- The group is a `role="group"` named by `label`.
- The image preview uses the name as its `alt`, the PDF frame as its `title`, the video and audio players and the text as their `aria-label`, and the Download button of the empty state is named "Download <name>".
- The text of a text file is a `role="region"` that takes the focus (Tab), so it scrolls with the arrow keys; it is `aria-busy` until it loads.

## Behavior notes

- The name comes from `name`, else from the last part of the URL's path, decoded (`photo%20one.png?v=2` shows `photo one.png`).
- The type is read from `type` first, then the extension of the name, then the extension of the URL: a file named "Invoice" with `url="/files/118.pdf"` is a PDF.
- A link to a file never uses `wire:navigate`.
- An SVG is shown as an image (an `<img>` runs no script in it).
- A text file is shown as text, never as HTML: an `.html` file shows its source. It is fetched by the browser, so a file on another origin needs CORS; without it, the empty state shows. The size is counted in bytes of UTF-8.
- The video, audio and text previews are left alone by Livewire updates (`wire:ignore`); a change of `url`, `name`, `type`, `max-bytes` or `download` renders them again.

## Related

- [Upload](upload.md): picks and sends files, with its own preview modal.
- [Empty](empty.md): the empty state the preview shows for other types.
- [Link](link.md): a text link, for a URL that is not a file.
