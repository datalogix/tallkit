# Stepper

The steps of a process and where the user is in it: a numbered circle per step, filled for the completed ones, outlined for the current one, faint for the next ones, joined by lines. It only shows progress; moving between steps is up to your page.

```
tk:stepper
└── tk:stepper.step ...
```

## Usage

```blade
<tk:stepper
    :current="$step"
    :items="[
        ['label' => 'Cart'],
        ['label' => 'Shipping'],
        ['label' => 'Payment'],
    ]"
/>

<div class="flex gap-2">
    <tk:button
        variant="outline"
        icon="mdi:arrow-left"
        label="Back"
        wire:click="back"
        :disabled="$step <= 1"
    />
    <tk:button
        icon-trailing="mdi:arrow-right"
        label="Next"
        wire:click="next"
        :disabled="$step > 3"
    />
</div>
```

```php live
public int $step = 2;

public function back(): void
{
    $this->step = max($this->step - 1, 1);
}

public function next(): void
{
    $this->step = min($this->step + 1, 4);
}
```

Three circles in a row, numbered 1 to 3, with their labels under them. Cart is filled (completed), Shipping is outlined (current) and Payment is faint. The line after a completed step is filled too. Changing `$step` moves the progress: Next makes Payment current, and once more marks every step completed.

### Icons

```blade
<tk:stepper
    current="2"
    icon-completed="mdi:check"
    :items="[
        ['label' => 'Account', 'icon' => 'mdi:account'],
        ['label' => 'Plan', 'icon' => 'mdi:tag'],
        ['label' => 'Done', 'icon' => 'mdi:flag'],
    ]"
    color="green"
/>
```

Each step shows its icon instead of its number; completed steps show a check. `iconActive` does the same for the current step. `color` paints the completed and current steps green.

### Vertical, with content

```blade
<tk:stepper
    current="2"
    vertical
>
    <tk:stepper.step label="Order placed">
        <tk:text
            variant="subtle"
            label="Oct 12, 10:24"
        />
    </tk:stepper.step>
    <tk:stepper.step label="Shipped" />
    <tk:stepper.step label="Delivered" />
</tk:stepper>
```

The steps in a column, each with a line down to the next; content in a step's slot sits beside the line, under its label. Steps written by hand are marked with a dot instead of a number once completed or current; pending ones show an empty circle.

### Icon for the current step

```blade
<tk:stepper
    current="2"
    icon-completed="mdi:check"
    icon-active="mdi:pencil"
    :items="[
        ['label' => 'Details'],
        ['label' => 'Address'],
        ['label' => 'Confirm'],
    ]"
/>
```

`icon-active` puts a pencil in the current step's circle, as `icon-completed` puts a check in the completed ones.

### Colors

```blade
@foreach (['green', 'blue', 'violet', 'accent'] as $color)
    <tk:stepper
        :$color
        current="3"
        icon-completed="mdi:check"
        :items="[
            ['label' => 'Cart'],
            ['label' => 'Shipping'],
            ['label' => 'Payment'],
            ['label' => 'Review'],
        ]"
    />
@endforeach
```

`color` paints the completed and current steps and the lines between them: any palette color, or `accent`.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg'] as $size)
    <tk:stepper
        :$size
        current="2"
        :items="[
            ['label' => 'Cart'],
            ['label' => 'Shipping'],
            ['label' => 'Payment'],
        ]"
    />
@endforeach
```

`size` scales the circles, the icons and the labels, from `xs` to `3xl`.

### Status by hand

```blade
<tk:stepper>
    <tk:stepper.step
        label="Identity"
        status="completed"
    />
    <tk:stepper.step
        label="Address"
        status="pending"
    />
    <tk:stepper.step
        label="Documents"
        status="active"
    />
</tk:stepper>
```

`status` sets each step to `completed`, `active` or `pending` without `current`, for progress that isn't linear: Identity is done and Documents is in progress while Address is still pending. With `compact`, the line follows them: "Step 3 of 3 · Documents".

### Compact on small screens

```blade
<tk:stepper
    current="2"
    compact="md"
    :items="[
        ['label' => 'Cart'],
        ['label' => 'Shipping'],
        ['label' => 'Payment'],
        ['label' => 'Review'],
        ['label' => 'Done'],
    ]"
/>
```

Five steps in a row from the `md` breakpoint up. On a narrower screen they give way to a single line, "Step 2 of 5 · Shipping", in the stepper's size. `compact` without a value shows that line on every screen.

### Steps as links

```blade
<tk:stepper current="3">
    <tk:stepper.step
        label="Cart"
        href="/checkout/cart"
    />
    <tk:stepper.step
        label="Shipping"
        href="/checkout/shipping"
    />
    <tk:stepper.step label="Payment" />
</tk:stepper>
```

A step takes the link props of [Element](element.md#props), such as `href`, so the completed steps lead back to their page.

## Props

### `tk:stepper`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array | `null` | The steps, as arrays of `tk:stepper.step` props (`label`, `icon`...). |
| `current` | int | `0` | The current step, counting from 1. The ones before it are completed. |
| `vertical` | bool | `false` | Lays the steps out in a column. |
| `iconCompleted` | string | `null` | An icon for the completed steps, in place of their number or icon. |
| `iconActive` | string | `null` | An icon for the current step. |
| `color` | string | neutral | A color name (or `accent` or `inverse`) for the completed and current steps and the lines between them. |
| `compact` | bool \| string | `false` | Shows one line, "Step 2 of 5 · Shipping", in place of the steps. `true` (or `compact` with no value) always; `sm`, `md`, `lg` or `xl` only below that breakpoint, for a stepper too wide for a phone. Any other value, `false` included, shows the steps alone. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |

### `tk:stepper.step`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The step name, translated. |
| `icon` | string | `null` | An icon in the circle, in place of the number. |
| `status` | string | from `current` | `completed`, `active` or `pending`, to set it by hand. |
| `iconCompleted`, `iconActive`, `color` | | | As on the stepper. The stepper passes them to the steps from `items`; a step written by hand takes them itself. |

`size` and `vertical` are inherited from the stepper; a step written by hand takes its state from the `current` and `items` of the stepper it sits in. `index` and `total` (the number shown and the "Step 2 of 3" name) are set by the stepper for the steps from `items`. Also accepts the [element props](../guides/shared-props.md#element-props) (`badge`, `suffix`...) and the link props of [Element](element.md#props), to make a step a link.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:stepper` | default | Steps written by hand, after those from `items`. |
| `tk:stepper.step` | default | Content under the step, beside the line. |

## Customization

Classes and attributes on `tk:stepper` go to the row. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `step:` | `tk:stepper` | Each step from `items`. |
| `line:` | `tk:stepper` | The lines of the steps from `items` (`step:line:` is more specific and wins). |
| `line:` | `tk:stepper.step` | The lines of this step; a step written by hand takes `line:` itself. |
| `icon:` | `tk:stepper.step` | The icon in the circle. |
| `bullet:` | `tk:stepper.step` | The dot of a step written by hand. |
| `compact:` | `tk:stepper` | The line shown with `compact`, a [Text](text.md) (`compact:class="text-zinc-500"`). |

```blade
<tk:stepper
    :current="$step"
    :items="$steps"
    class="max-w-xl"
    step:class="text-sm"
    line:class="bg-zinc-300"
/>
```

## Accessibility

A `role="list"` with one `role="listitem"` per step, holding the step, its lines and its content. Screen readers read the position and the state as hidden text around the label, translated: "Step 2 of 3: Shipping (current)"; a step with `href` stays a link. The current step has `aria-current="step"`. The lines are hidden from screen readers. With `compact`, the hidden steps are out of the accessibility tree too, and screen readers read the line instead.

## Behavior notes

- `current="0"` (the default) leaves every step pending; a `current` past the last step marks all of them completed.
- The `compact` line shows the step in progress: the one at `current` from `items`, else the first step written by hand that is `active` (by its own `status` or by `current`), else the first step from `items` when `current` is `0`, else the first step written by hand that is `pending`. With every step completed (`current` past the last one, or each step written by hand `completed`), it shows the last step followed by "(completed)". It names the step by its `label` when that is a string, from `items` or written by hand; a label given as a slot shows the position alone.
- The steps and the line are two siblings: classes and other attributes on `tk:stepper` reach the list of steps, so `class="hidden"` would hide the steps alone; give the line its classes with `compact:class`.
- Steps written by hand get their state from their order inside the stepper, after those from `items`, and count in the "Step 2 of 3" total of the steps from `items`. They don't announce a position of their own.
- A stepper can sit in a step's slot. The inner one keeps its own `current` (`0` when omitted) and `items`, and counts its steps separately. Its steps written by hand still inherit `size` and `vertical` from the outer stepper when the inner one doesn't set them, while its steps from `items` don't: set both on the inner stepper when they differ.
- A nested Livewire component is a boundary: fields, steps or items it renders don't defer to, count in or inherit from a group, stepper or accordion of the parent's view.

## Related

- [Progress](progress.md): progress as a single bar.
- [Tab](tab.md): switching between sections that can be visited in any order.
