# Heatmap

Counts per day as a calendar of colored cells: the more on a day, the stronger its color. One small calendar per month, with a legend from less to more. Use it for activity over weeks or months, such as the requests finished or the deploys made each day.

## Usage

```blade
<tk:heatmap
    :values="[
        now()->startOfMonth()->toDateString() => 3,
        now()->startOfMonth()->addDays(1)->toDateString() => 1,
        now()->startOfMonth()->addDays(4)->toDateString() => 6,
        now()->startOfMonth()->addDays(9)->toDateString() => 2,
    ]"
/>
```

This month as a calendar of seven columns, from the first day of the week in the app's language, under its name. Each day is a cell with its number: a day with nothing is gray, and the others take the accent color, stronger as the count nears the busiest day (6 here). Hovering a cell shows its date and count, and the legend under the calendar goes from "Less" to "More".

### From your data, in a color

```blade
<tk:heatmap
    :values="$deploys"
    color="emerald"
/>
```

```php live
public function with(): array
{
    $deploys = [];

    foreach (range(0, 55) as $daysAgo) {
        $deploys[now()->subDays($daysAgo)->toDateString()] = ($daysAgo * 7) % 6;
    }

    return ['deploys' => $deploys];
}
```

The values cover the last eight weeks, so the heatmap shows the three months they fall in, side by side, wrapping on a narrow screen. The cells are green, from a light tint to the full color. Keys are date strings Carbon reads (`'2026-12-04'`, `'2026-12-04 10:30'`; an array key can't be a `DateTime`), and several entries on one day add up: `->countBy(fn ($task) => $task->finished_at->toDateString())` on a collection gives the shape it takes.

### A range of days

```blade
<tk:heatmap
    :values="[now()->subDays(3)->toDateString() => 2]"
    :start="now()->subDays(13)"
    :end="now()"
    :levels="2"
    :days="false"
/>
```

Only the last two weeks have cells, in the one or two months they cross; the other days of those months are left blank. With `levels="2"` there are two strengths of color besides the gray, and without `days` the cells are plain squares.

## Props

### `tk:heatmap`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `values` | array \| Collection | `null` | The count of each day, as date => number. Several keys on one day add up. |
| `start` | string \| DateTimeInterface | first month of the values | The first day with a cell. Without it, the first day of the month of the earliest value, or of this month. |
| `end` | string \| DateTimeInterface | last month of the values | The last day with a cell. Without it, the last day of the month of the latest value, or of this month. |
| `levels` | int | `4` | How many strengths of color, besides the gray of an empty day: `1` to `5`. |
| `color` | string | `accent` | A color name for the cells (`emerald`, `blue`...). Any other value uses the accent. |
| `legend` | bool | `true` | Shows the "Less … More" legend under the months. |
| `days` | bool | `true` | Shows the day's number in each cell. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the cells and the text. |

## Customization

Classes and attributes go to the outer `<div>`. The parts take prefixes:

| Prefix | Goes to |
|--------|---------|
| `month:` | Each month's `<table>`. |
| `caption:` | The name of each month. |
| `weekday:` | The weekday headers. |
| `cell:` | Each day with a cell (`cell:class="rounded-full"`). |
| `legend:` | The legend. |

```blade
<tk:heatmap
    :values="[now()->toDateString() => 1]"
    size="sm"
    cell:class="rounded-full"
    caption:class="sr-only"
/>
```

## Accessibility

Each month is a `<table>` named by its `<caption>`, with a header per weekday (its short name, with the full name in an `<abbr>`). Each cell holds its date and count as text for screen readers ("December 4, 2026: 2"), so the numbers the colors stand for are read, cell by cell, in the order of the calendar; the visible day number is hidden from them. The legend is hidden from them too, as the counts are already in the cells. The same text is the cell's `title`, a tooltip for the mouse only: the cells take no focus, so a keyboard user without a screen reader sees the colors and the day numbers, not the counts. Where the exact numbers matter to everyone, show them next to the heatmap too, in a [Table](table.md) for instance.

## Behavior notes

- The levels split the range from 1 to the busiest day shown evenly (values outside `start` and `end` don't count): with `4`, a day reaches the strongest color at more than three quarters of the busiest day's count. A day with nothing, or with `0`, is gray.
- The months, the weekday names and the dates are in the app's locale at render time, and the week starts on its first day: Sunday in `pt_BR` and `en_US`, Monday in `en`.
- Cells from the level of 60% of the color up have their text in the color's contrasting shade (`--tallkit-on-fill`, or `accent-foreground` with the accent).

## Related

- [Calendar](calendar.md): picking a day or a range from a calendar.
- [Chart](chart.md): the same data over time as bars or lines.
- [Status](status.md): one number with its trend.
