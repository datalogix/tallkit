# TinyMCE

A rich text editor built on [TinyMCE](https://www.tiny.cloud) 8 (self-hosted, GPL), as a form field: label, help text and validation error around it, and its content saved as HTML in a hidden field. It follows the app's language and the light and dark color scheme, and uploads images to the server.

## Usage

```blade
<tk:tinymce
    name="body"
    label="Body"
/>
```

A "Body" label over a TinyMCE editor with a toolbar: undo and redo, text formatting, block types, colors, font size, sub and superscript, alignment, links, lists, images and media, tables, quote, and source code. Each change is saved as HTML in a hidden field named `body`, sent with the form.

### Bound to Livewire

```blade
<tk:tinymce
    wire:model="body"
    toolbar="text list link"
/>
```

```php live
public string $body = '<p>Hello <strong>world</strong></p>';
```

The editor opens with the HTML of `$body`, with only the text, list and link buttons, and each change sets the property. Setting `$body` on the server replaces the content shown.

### Read-only

```blade
<tk:tinymce
    wire:model="terms"
    label="Return policy"
    toolbar="none"
    readonly
    :options="['height' => 160]"
/>
```

```php live
public string $terms = '<p>Orders can be returned within <strong>30 days</strong> of delivery.</p>';
```

`readonly` or `disabled` switch the editor to read-only mode. With `toolbar` set to `none` only the content is left.

### Your own configuration

```blade
<tk:tinymce
    name="body"
    :options="['height' => 500, 'menubar' => true]"
    data-options="{ setup: (editor) => editor.on('init', () => console.log('ready')) }"
/>
```

`options` is merged over the configuration the component builds; `data-options` does the same from JavaScript, for functions. A `setup` of your own runs after the component's, so the value keeps syncing.

## Props

### `tk:tinymce`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `toolbar` | string | all groups | The toolbar groups, separated by spaces: `text`, `heading` (block types), `color`, `size`, `script`, `align`, `link`, `list`, `media`, `table`, `quote`, `code`. `full` turns on all of them, `none` hides the toolbar. Undo and redo are always there. |
| `upload` | array \| false | on | How images are uploaded, as on [`tk:quill`](quill.md#props): `disk`, `directory`, `types`, `maxSize`, `guest`, `url`. `false` keeps images inline. |
| `options` | array | `[]` | TinyMCE configuration, merged over the component's. |
| `scripts` | array | `[]` | URLs of scripts loaded after TinyMCE, for plugins. |
| `styles` | array | `[]` | URLs of stylesheets loaded after it. |

Also accepts the [field props](../guides/shared-props.md#field-props) and the [field control props](../guides/shared-props.md#field-control-props). `wire:model` and `x-model` bind the HTML as a string.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:tinymce` | default | The initial HTML, in place of `value`. |

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:tinymce` | `rendered` | `{ editor }`, the TinyMCE instance | The editor is ready, also after it is created again for a color scheme change. Dispatched on the hidden field; does not bubble. |
| `tk:tinymce` | `upload-failed` | `{ error, file, type, message }` | An image could not be uploaded. Dispatched on the hidden field; bubbles and is cancelable. No toast is shown: `message` goes back to TinyMCE, which shows it in its own notice and drops the image. An expired page (419) or too many uploads (429) give a message of their own, in the app's language. |
| `tk:tinymce` | `started`, `completed`, `failed` | | TinyMCE starts loading, is ready, or could not be loaded or started. Dispatched on the editor box (listen with the `editor:` prefix); do not bubble. |

```blade
<tk:tinymce
    name="body"
    @rendered="editor = $event.detail.editor"
/>
```

## Customization

Classes on the tag go to the field control; other attributes go to the hidden field. The editor box takes the `editor:` prefix, and the parts around the field the prefixes of the [field props](../guides/shared-props.md#field-props).

```blade
<tk:tinymce
    name="body"
    :options="['height' => 400]"
    help="Paste images straight into the text."
/>
```

## Accessibility

TinyMCE's own: the editing area is an `iframe` titled with the field's label ("Rich Text Area", translated, without one) with a labelled body, following the field's `aria-describedby` and `aria-invalid` (a Livewire validation error is announced), the toolbar is a WAI-ARIA toolbar (Alt+F10 moves to it), and Alt+0 opens its keyboard help. A click on the label focuses the editor.

## Behavior notes

- TinyMCE 8 is loaded from jsDelivr with the `gpl` license key, and its translation from `tinymce-i18n`, when the first editor needs them. When the app already puts `window.tinymce` on the page, TinyMCE is not requested; the `scripts` and `styles` of the tag still load, and so does the translation.
- The language follows the app's locale; a language with no translation stays in English.
- The skin follows the `dark` class of `<html>`: when it changes, the editor is created again with the other skin, keeping its content.
- `disabled` and `readonly` switch the editor to read-only mode, also when toggled later.
- Inside a Livewire component, when the field is bound (`wire:model`, or the automatic binding from `name`), `value` and the slot are ignored: the bound property is the value.
- The HTML the field sends comes from the browser and can hold anything: sanitize it on the server before showing it to other users.

## Related

- [Quill](quill.md), [Tiptap](tiptap.md): other HTML editors, lighter.
- [Editor.js](editorjs.md): a block editor that stores JSON.
- [Textarea](textarea.md): plain text with no formatting.
