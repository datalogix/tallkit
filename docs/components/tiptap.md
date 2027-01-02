# Tiptap

A rich text editor built on [Tiptap](https://tiptap.dev) 3, with a toolbar in the style of the other components, as a form field: label, help text and validation error around it, and its content saved as HTML in a hidden field. The Tiptap modules are loaded on demand, only those the toolbar needs.

## Usage

```blade
<tk:tiptap
    name="body"
    label="Body"
/>
```

A "Body" label over a bordered box with a toolbar: bold, italic, underline, strike, headings 1 to 3, text and highlight colors, font size, sub and superscript, alignment, link, lists, image and video, table, quote, and code. Each change is saved as HTML in a hidden field named `body`, sent with the form.

### Bound to Livewire

```blade
<tk:tiptap
    wire:model="body"
    toolbar="text heading list link"
/>
```

```php live
public string $body = '<p>Hello <strong>world</strong></p>';
```

The editor opens with the HTML of `$body`, with only the formatting, heading, list and link buttons, and each change sets the property. Setting `$body` on the server replaces the content shown.

### Read-only

```blade
<tk:tiptap
    wire:model="terms"
    label="Subscription terms"
    toolbar="text"
    readonly
/>
```

```php live
public string $terms = '<p>Subscriptions renew <strong>every month</strong> until cancelled.</p>';
```

`readonly` and `disabled` lock the editor and its toolbar.

### Images

```blade
<tk:tiptap
    wire:model="body"
    toolbar="text media"
    :upload="['directory' => 'posts']"
/>
```

The image and video buttons upload the chosen file to the server and insert it by URL; inserted images can be resized by dragging, keeping their proportions. `:upload="false"` keeps them inline, as data URLs.

## Props

### `tk:tiptap`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `toolbar` | string | all groups | The toolbar groups, separated by spaces: `text`, `heading`, `color`, `size`, `script`, `align`, `link`, `list`, `media`, `table`, `quote`, `code`. `full` turns on all of them, `none` hides the toolbar. |
| `upload` | array \| false | on | How images and videos are uploaded, as on [`tk:quill`](quill.md#props): `disk`, `directory`, `types`, `maxSize`, `guest`, `url`. `false` keeps them inline. |
| `version` | string | `3.30.3` | The Tiptap version loaded from esm.sh. |
| `options` | array | `[]` | Tiptap editor options, merged over the component's. |
| `scripts` | array | `[]` | URLs of extra ES modules to load, for extensions. The loaded modules are `extraModules` in `data-options`: `data-options="{ extensions: [extraModules[0].default] }"`. |
| `styles` | array | `[]` | URLs of stylesheets. |

Also accepts the [field props](../guides/shared-props.md#field-props) and the [field control props](../guides/shared-props.md#field-control-props). `wire:model` and `x-model` bind the HTML as a string. `data-options` is an attribute: a JavaScript expression merged over the options, for functions and extensions. Its `extensions` are added to the toolbar's, and its `onUpdate` and `onTransaction` run after the component's, so the value keeps syncing.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:tiptap` | default | The initial HTML, in place of `value`. |

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:tiptap` | `rendered` | `{ editor }`, the Tiptap instance | The editor is ready. Dispatched on the hidden field; does not bubble. |
| `tk:tiptap` | `upload-failed` | `{ error, file, type, message }` | An image or video could not be uploaded. Dispatched on the hidden field; bubbles and is cancelable. Unless `preventDefault()` is called, `message` is shown in a toast, or in `window.alert` when the page has no toast area. An expired page (419) or too many uploads (429) give a message of their own, in the app's language. |
| `tk:tiptap` | `started`, `completed`, `failed` | | Tiptap starts loading, is ready, or could not be loaded or started. Dispatched on the editor box (listen with the `editor:` prefix); do not bubble. |

```blade
<tk:tiptap
    name="body"
    @rendered="editor = $event.detail.editor"
/>
```

## Customization

Classes on the tag go to the field control; other attributes go to the hidden field. Besides the prefixes of the [field props](../guides/shared-props.md#field-props):

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `editor:` | `tk:tiptap` | The editor box, around the toolbar and the editing area. |
| `toolbar:` | `tk:tiptap` | The toolbar. |
| `toolbar-button:` | `tk:tiptap` | Every toolbar button, the color and size buttons included. |
| `toolbar-button-<command>:` | `tk:tiptap` | One button: `bold`, `italic`, `underline`, `strike`, `heading1` to `heading3`, `subscript`, `superscript`, `alignLeft`, `alignCenter`, `alignRight`, `alignJustify`, `link`, `image`, `video`, `table`, `bulletList`, `orderedList`, `blockquote`, `code`, `codeBlock`. |
| `toolbar-button-text-color:`, `toolbar-button-highlight-color:` | `tk:tiptap` | The two color pickers. |
| `toolbar-size:`, `toolbar-button-size:` | `tk:tiptap` | The font size dropdown and its button. |
| `toolbar-size-menu:`, `toolbar-size-menu-item:`, `toolbar-size-menu-item-reset:`, `toolbar-size-menu-separator:` | `tk:tiptap` | The font size menu, its items, its Reset item and the line above it. |
| `toolbar-separator:` | `tk:tiptap` | The lines between the button groups. |

```blade
<tk:tiptap
    name="body"
    editor:class="[&_.ProseMirror]:min-h-64"
/>
```

## Accessibility

The editing area is a `role="textbox"` named by the label and described by the help text and the error, with `aria-invalid` when the field is invalid; both follow Livewire validation. The toolbar is a WAI-ARIA toolbar named "Formatting" (translated), with translated button names and one button in the tab order at a time. A click on the label focuses the editing area.

| Key | Action |
|-----|--------|
| Tab | Moves between the toolbar and the editing area. |
| Arrow Right / Arrow Left | Moves between the toolbar buttons, wrapping around at the ends (reversed in right-to-left pages). |
| Home / End | Moves to the first or the last toolbar button. |
| Ctrl/Cmd+B, I, U | Bold, italic, underline. |

## Behavior notes

- Tiptap and its extensions are imported from esm.sh at the chosen `version`, only for the groups in the toolbar.
- `disabled` and `readonly` lock the editor and the toolbar, also when toggled later.
- Inside a Livewire component, when the field is bound (`wire:model`, or the automatic binding from `name`), `value` and the slot are ignored: the bound property is the value.
- The HTML the field sends comes from the browser and can hold anything: sanitize it on the server before showing it to other users.

## Related

- [Quill](quill.md), [TinyMCE](tinymce.md): other HTML editors.
- [Editor.js](editorjs.md): a block editor that stores JSON.
- [Color picker](color-picker.md): used by the color buttons of the toolbar.
