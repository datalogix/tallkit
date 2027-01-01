# List

A bulleted or numbered list, from an array of texts or from `<li>` elements written in the slot. Use it for short lists in body text, such as requirements or steps.

## Usage

```blade
<tk:list :items="['At least 8 characters', 'One number', 'One symbol']" />
```

A `<ul>` with three bulleted items, each in the body text style. The bullets sit inside the text column, aligned with the paragraphs around it.

### Numbered

```blade
<tk:list
    marker="decimal"
    :items="['Create an account', 'Confirm your email', 'Invite your team']"
/>
```

An `<ol>` numbered 1, 2, 3.

### Items written by hand

```blade
<tk:list
    marker="none"
    class="space-y-2"
>
    @foreach ($files as $file)
        <li wire:key="file-{{ $file->id }}">
            <tk:link
                :href="$file->url"
                :label="$file->name"
            />
        </li>
    @endforeach
</tk:list>
```

```php live
public array $fileList = [
    ['id' => 1, 'name' => 'Q3 report.pdf', 'url' => '/files/q3-report.pdf'],
    ['id' => 2, 'name' => 'Invoice 1042.pdf', 'url' => '/files/invoice-1042.pdf'],
    ['id' => 3, 'name' => 'Contract.docx', 'url' => '/files/contract.docx'],
];

public function with(): array
{
    return ['files' => collect($this->fileList)->map(fn (array $file) => (object) $file)];
}
```

The slot takes `<li>` elements with any content; here a link per file, with no marker and some space between items.

### Sizes

```blade
@foreach (['sm', 'md', 'lg'] as $size)
    <tk:list
        :$size
        :items="['Size '.$size, 'Second item']"
    />
@endforeach
```

`size` sets the size of the item texts, from `xs` to `3xl`.

### Livewire data

```blade
<tk:list
    marker="decimal"
    :items="$steps"
/>

<tk:button
    size="sm"
    icon="mdi:plus"
    wire:click="addStep"
    label="Add step"
/>
```

```php live
public array $steps = ['Create an account', 'Confirm your email'];

public function addStep(): void
{
    $this->steps[] = 'Step '.(count($this->steps) + 1);
}
```

`items` can be a Livewire property: adding a step re-renders the list with a new numbered item.

## Props

### `tk:list`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array \| Collection | `null` | The item texts, each translated. |
| `marker` | string | `disc` | `disc` for bullets, `decimal` for numbers (an `<ol>`), `none` for no marker. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the size of the item texts. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:list` | default | `<li>` elements, rendered before the `items`. |

## Customization

Classes and attributes go to the `<ul>` or `<ol>`. To reach the items from `items`, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `li:` | `tk:list` | Each `<li>`. |
| `item:` | `tk:list` | The text inside each item, a `tk:text` (`item:variant="subtle"`, `item:icon="mdi:check"`...). |

```blade
<tk:list
    marker="none"
    :items="['Unlimited projects', 'Priority support']"
    item:icon="mdi:check"
    item:class="text-green-700 dark:text-green-400"
/>
```

## Accessibility

A native list, so screen readers announce the number of items. With `marker="none"` it also has `role="list"`, because Safari stops announcing lists whose markers are removed by CSS.

## Behavior notes

- With no `items` and no slot content, nothing is rendered.
- Each item from `items` is translated, like the labels of the other components.
- Without `item:icon`, the text of each item from `items` is inline: the marker stays on its first line and a long text wraps under the marker. With `item:icon`, the icon and the text form one inline-flex box, so a text too long to fit beside the marker moves to the line below it.

## Related

- [Breadcrumb](breadcrumb.md): a list of links to the current page's parents.
- [Text](text.md): the text each item is rendered with.
