# Section

A titled block of a page: a title with an optional icon and badge, a subtitle, a description, actions at the end of the title row, a line, and the content under it. Forms, modals and settings pages use it for their layout.

## Usage

```blade
<tk:section
    title="Profile"
    subtitle="This information is public."
    title:level="2"
>
    <tk:input name="name" />
    <tk:input name="bio" />
</tk:section>
```

A `<section>` with "Profile" in the heading style, "This information is public." in muted text under it, a line, and the two fields with even spacing.

### Actions, icon and badge

```blade
<tk:section
    title="API keys"
    icon="mdi:key"
    badge="Beta"
    subtitle="Keys give full access to your account."
    title:level="2"
>
    <x-slot:actions>
        <tk:button
            icon="mdi:plus"
            label="New key"
            wire:click="create"
        />
    </x-slot:actions>

    <tk:table :rows="$keys" />
</tk:section>
```

```php live
public array $keys = [
    ['id' => 1, 'name' => 'Production', 'created' => 'Mar 2, 2026'],
    ['id' => 2, 'name' => 'Staging', 'created' => 'Apr 18, 2026'],
];

public function create(): void
{
    $this->keys[] = [
        'id' => count($this->keys) + 1,
        'name' => 'Key '.(count($this->keys) + 1),
        'created' => now()->format('M j, Y'),
    ];
}
```

The icon before the title, a "Beta" badge after it, and the "New key" button at the end of the title row. The line under the header is left out when the content is a card or a table, which bring their own border.

### Content without a line

```blade
<tk:section
    title="Danger zone"
    :separator="false"
    description="These actions cannot be undone."
>
    <tk:danger-zone />
</tk:section>
```

A description paragraph under the subtitle, and no line between the header and the content.

### Description and lists

```blade
<tk:section
    title="Password"
    :subtitle="['At least 8 characters', 'One number and one symbol']"
    description="You will be signed out of every other device."
    content="Changing it takes effect right away."
>
    <tk:button
        size="sm"
        variant="primary"
        label="Change password"
    />
</tk:section>
```

An array `subtitle` renders as a bulleted list, and `description` adds a paragraph under it. `content` is placed before the slot.

### Forcing the line

```blade
<tk:section
    title="Members"
    separator
>
    <tk:text label="3 members in this workspace." />
</tk:section>
```

A title alone with content gets no line by default; `separator` draws it anyway.

### Sizes

```blade
@foreach (['sm', 'md', 'lg'] as $size)
    <tk:section
        :$size
        :title="'Size ' . $size"
        subtitle="Notifications and alerts."
    >
        <tk:text
            :$size
            label="Email me when a payment fails."
        />
    </tk:section>
@endforeach
```

`size` sets the text sizes and the spacing, from `xs` to `3xl`.

### Spacing

```blade
<tk:section
    title="Contact"
    subtitle="How customers reach you."
    class="space-y-2"
    content:class="space-y-1"
>
    <tk:text label="support@example.com" />
    <tk:text label="+1 555 0100" />
</tk:section>
```

The section spaces the header from the content, and the content spaces its children, by the size (`space-y-6` at `md`). A `space-y-*` class in `class` replaces the first gap and one in `content:class` the second; `space-y-0` drops it.

### Prepend and append

```blade
<tk:section
    title="Release 2.4"
    subtitle="Shipped on Nov 12, 2026."
>
    <x-slot:prepend>
        <tk:badge
            size="sm"
            color="green"
        >
            Latest
        </tk:badge>
    </x-slot:prepend>

    <x-slot:append>
        <tk:link
            href="/changelog"
            label="Read the changelog"
            size="sm"
        />
    </x-slot:append>

    <tk:text label="Faster exports and a new dark theme." />
</tk:section>
```

`prepend` goes before the title and `append` after the description, both inside the header.

## Props

### `tk:section`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `null` | The title, translated. |
| `subtitle` | string \| array \| slot | `null` | Muted text under the title, translated. An array renders as a bulleted list. |
| `description` | string \| slot | `null` | A paragraph under the subtitle. |
| `actions` | slot | `null` | Controls at the end of the title row. |
| `prepend` | slot | `null` | Content before the title. |
| `append` | slot | `null` | Content after the description, in the header. |
| `content` | string \| slot | `null` | Content before the slot. |
| `separator` | bool | auto | The line between the header and the content. By default it is drawn when the header has a title with other details, or actions, and there is content; never above a card or a table. |
| `divided` | bool | `false` | A line between the children of the content in place of the gap, for a list of rows. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the text sizes and the spacing. |

`icon` and `badge` on the tag go to the title.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:section` | default | The content. |
| `tk:section` | `title`, `subtitle`, `description`, `actions`, `prepend`, `append`, `content` | As the props of the same name. |

## Customization

Classes and attributes on the tag go to the `<section>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `header:` | `tk:section` | The header row. |
| `title:` | `tk:section` | The title, a [`tk:heading`](heading.md) (`title:level="2"`, `title:size`...). |
| `subtitle:` | `tk:section` | The subtitle. |
| `container:`, `list:` | `tk:section` | The element around the title and texts, and the list they are in. |
| `actions:` | `tk:section` | The actions area. |
| `separator:` | `tk:section` | The line. |
| `content:` | `tk:section` | The content area. |

```blade
<tk:section
    title="Billing"
    title:level="2"
    title:size="lg"
    class="rounded-lg border p-6"
    content:class="grid grid-cols-2 gap-4"
>
    <p>Plan: Pro</p>
    <p>Next invoice: March 1</p>
</tk:section>
```

## Accessibility

A native `<section>`. The title is styled as a heading but rendered as a paragraph unless `title:level` is set: give it a level that fits the page outline (`title:level="2"`) so screen reader users can navigate to it.

## Behavior notes

- Without a title, details or actions, no header and no line are rendered: only the content. A `prepend` alone does not render the header.
- The content spaces its direct children apart by the size (`space-y-*`); `divided` draws a line between them instead, and `content:class="space-y-0"` only drops the gap. A `space-y-*` class in `content:class` (or in `class`, for the gap between the header and the content) replaces the component's spacing, no `!` needed.
- A string `content` is translated.

## Related

- [Card](card.md): the same layout in a bordered box.
- [Form](form.md): `tk:form.section` is a form laid out as a section.
- [Page](page.md): a section with a side menu.
- [Fieldset](fieldset.md): a group of fields with a legend, inside a form.
