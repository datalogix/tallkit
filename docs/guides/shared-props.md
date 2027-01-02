# Shared props

Groups of props that several components accept. Each component's doc names the groups it takes and links here.

## Element props

Accepted by the components that render a label with decorations around it: buttons, links, headings, texts, badges and the like. In the order they render:

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `prepend` | slot | `null` | Content before everything else. |
| `icon` | string \| slot | `null` | An icon name, or any content, before the label. |
| `iconDot` | bool \| string \| int | `null` | A dot over the icon. A value of one to three characters shows inside it, as a counter ("99+" makes the dot a wider pill); a longer text shows a plain dot and is read by screen readers only, translated. |
| `prefix` | string \| slot | `null` | Small muted text before the label. |
| `label` | string \| slot | `null` | The text, translated. The default slot takes its place when it has content. |
| `suffix` | string \| slot | `null` | Small muted text after the label. |
| `iconTrailing` | string \| slot | `null` | An icon name, or any content, after the label. |
| `badge` | string \| slot | `null` | A badge after the label. |
| `kbd` | string \| slot | `null` | A keyboard shortcut hint after the label. A shortcut with a modifier in Alpine's syntax (`mod.k`) is shown in the keys of the user's platform: see [Kbd](../components/kbd.md). |
| `append` | slot | `null` | Content after everything else. |
| `ariaLabel` | string \| bool | from the label | The accessible name. Links and buttons take it from `label`, or from the tooltip when there is no label and no slot content. `false` leaves it out. |

Each part takes attributes through its prefix: `icon:`, `icon-wrapper:` (around the icon, when it has an `iconDot`), `icon-dot:`, `prefix:`, `content:` (the label), `suffix:`, `icon-trailing:`, `badge:` and `kbd:`.

## Field props

Accepted by the form controls (`tk:input`, `tk:select`, `tk:autocomplete` and the like). They build what goes around the control: label, texts and validation error.

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| bool \| slot | from the name | The label. Without one it is derived from the field name (`first_name` gives "First Name", and a trailing `_id` or `Id` is dropped: `customer_id` gives "Customer") and translated, unless the tag has a non-empty `aria-label` or `aria-labelledby` (the visible label would differ from the accessible name; an empty one, `null` or `false` is dropped); `false` removes it. |
| `labelPrepend` | slot | `null` | Content before the label text. |
| `labelAppend` | slot | `null` | Content after the label text. |
| `badge` | string \| slot | `null` | A badge next to the label. |
| `info` | string \| slot | `null` | A help icon next to the label, with this text as its tooltip. |
| `description` | string \| slot | `null` | Text between the label and the control. |
| `help` | string \| slot | `null` | Text under the control. |
| `prefix` | string \| slot | `null` | An attached block before the control. |
| `suffix` | string \| slot | `null` | An attached block after the control. |
| `placeholder` | string \| bool | `null` | The placeholder, translated. `true` uses the label. |
| `value` | mixed | `null` | The initial value. Old input from a failed submit takes precedence. Inside Livewire use `wire:model` instead. |
| `id` | string | from the name | The id of the control, which the label points to. A field without a name gets a generated one: inside a Livewire component it comes from where the tag is written, so a field shown or hidden by `@if` above it doesn't change it (Livewire's morph pairs elements by id, and a changed one is recreated, losing what is not on the server). The same tag rendered several times (a `@foreach`) is told apart by order: give those fields a `name` or an `id`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |
| `color` | string | `null` | The color of the focus ring (on the slider, also the track). |
| `invalid` | bool | from the errors | Forces the invalid state. By default the field is invalid when its name has a validation error. |
| `showError` | bool | `true` | `false` hides the validation message under the control. |
| `bag` | string | `null` | The error bag to read the validation errors from. |
| `wireModel` | bool | `true` | Inside a Livewire component, a field is bound to the property with the same name when each part of it on the component or on a Form object (`form.email`: `$form`, then its `$email`) is public and not `#[Locked]`; keys inside an array are not checked. `false` turns that off. |

Each part takes attributes through its prefix: `field:` (the wrapper), `label:`, `info:`, `badge:`, `description:`, `help:`, `error:`, `group:`, `prefix:` and `suffix:`.

In a Livewire `@foreach`, put the `wire:key` on an element that wraps each row, not on the `tk:` tag:

```blade
@foreach ($rows as $row)
    <div wire:key="row-{{ $row->id }}">
        <tk:input wire:model="rows.{{ $row->id }}.name" />
    </div>
@endforeach
```

Many components render inside a Blade `@if`, which Livewire wraps in morph markers; with the key only on the `tk:` tag, removing or reordering a row pairs the rows by position, so the following fields are recreated and lose what is not on the server (a typed value, an open panel, a collapsed group). With the wrapping element, the other rows are kept as they are.

## Field control props

Accepted by the same controls. They put content inside the control itself, next to the text.

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `prepend` | slot | `null` | Content at the start of the control. |
| `icon` | string \| slot | `null` | An icon name, or any content, at the start. |
| `iconTrailing` | string \| slot | `null` | An icon name, or any content, at the end. |
| `kbd` | string | `null` | A keyboard shortcut hint at the end. A shortcut with a modifier in Alpine's syntax (`mod.k`) is shown in the keys of the user's platform: see [Kbd](../components/kbd.md). |
| `append` | slot | `null` | Content at the end of the control. |
| `loading` | bool \| string | `false` | Shows a spinner while a Livewire request runs. A string is the `wire:target`; with `wire:model.live` the target is always the model, even when a string is given. |

Each part takes attributes through its prefix: `control:` (the wrapper), `prepend:`, `icon:`, `icon-trailing:`, `kbd:`, `append:` and `loading:`.
