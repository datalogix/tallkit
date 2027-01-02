# Sparkline

A tiny line chart without axes or labels, drawn as inline SVG on the server, for a trend next to a number: in a stat tile, a table cell or a card. [`tk:status`](status.md) draws one under its value with `:sparkline`.

## Usage

```blade
<tk:sparkline :values="[3, 5, 2, 8, 6, 9, 7]" />
```

A line across the full width, 2rem tall, in the current text color, going from 3 up and down to 7. The lowest value touches the bottom and the highest the top.

### Area and color

```blade
<tk:sparkline
    :values="[12, 18, 15, 22, 19, 27, 30]"
    color="green"
    area
/>
```

A green line with a faint green fill under it.

### In a table row

```blade
<tk:table>
    <tk:table.columns>
        <tk:table.column>Product</tk:table.column>
        <tk:table.column>Last 7 days</tk:table.column>
    </tk:table.columns>
    <tk:table.rows>
        @foreach (['Coffee' => [5, 7, 6, 9, 12, 11, 14], 'Tea' => [9, 8, 8, 6, 7, 5, 4]] as $product => $sales)
            <tk:table.row>
                <tk:table.cell>{{ $product }}</tk:table.cell>
                <tk:table.cell>
                    <tk:sparkline
                        :values="$sales"
                        :color="end($sales) >= reset($sales) ? 'green' : 'red'"
                        size="sm"
                        class="w-24"
                        :label="TALLKit::translated(__('Sales of :product in the last 7 days', ['product' => $product]))"
                    />
                </tk:table.cell>
            </tk:table.row>
        @endforeach
    </tk:table.rows>
</tk:table>
```

A 6rem wide line per product, green when sales went up over the week and red when they went down, each named for screen readers.

### A fixed scale

```blade
<tk:sparkline
    :values="[62, 70, 68, 75, 81]"
    min="0"
    max="100"
    area
/>
```

With `min` and `max`, the line sits where the values fall in that range instead of filling the height: a score from 62 to 81 out of 100 stays in the upper part. A value outside the range is drawn at its edge.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `values` | array \| Collection | `null` | The numbers, oldest first. Values that aren't finite numbers (text, `null`, `NAN`, `INF`) are left out; without any number, nothing renders. A single value draws a flat line. |
| `color` | string | current text color | A color name for the line and the area (`green`, `red`, `accent`, `inverse`...). |
| `area` | bool | `false` | Fills under the line with a faint tint of its color. |
| `min` | int \| float | lowest value | The value at the bottom edge. |
| `max` | int \| float | highest value | The value at the top edge. |
| `size` | string | `md` | The height: `xs` (1rem), `sm` (1.5rem), `md` (2rem), `lg` (2.5rem), `xl` (3rem), `2xl` (3.5rem) or `3xl` (4rem). |
| `label` | string \| slot \| false | "Trend: from :first to :last" | The name read by screen readers, translated; `false` hides the sparkline from them. |

## Customization

Classes and attributes go to the `<svg>`: `class="h-12 w-32"` replaces the size, and the SVG stroke attributes reach the line (`stroke-width="1.5"`, `stroke-dasharray="4 2"`). The line keeps its stroke width however wide the SVG stretches.

```blade
<tk:sparkline
    :values="[4, 6, 5, 8, 7]"
    class="h-12 w-40"
    stroke-width="3"
/>
```

## Accessibility

The SVG has `role="img"` and an `aria-label` that names its first and last values, formatted in the app's locale ("Trend: from 3 to 7", "Tendência: de 3 a 7"). Write a `label` that says what the numbers are, or pass `:label="false"` to hide it (`aria-hidden="true"`) when the text next to it already tells the trend. The line itself is not described point by point: put the numbers in a table when they matter one by one.

## Behavior notes

- It is plain SVG with `preserveAspectRatio="none"`: it stretches to the width and height its classes give it, with no script, so it renders the same on Blade and Blaze and in emails or PDFs that keep inline SVG.
- The color is the SVG's `currentColor`: without `color`, it follows the text color around it, so it fits inside solid, inverse and dark panels.

## Related

- [Status](status.md): a stat tile that draws a sparkline under its value.
- [Chart](chart.md): a full chart with axes, legends and tooltips.
- [Progress](progress.md): one value against a total.
