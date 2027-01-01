# Heatmap

Counts per day as a calendar of colored cells: the more on a day, the stronger its color. One small calendar per month, or with `variant="weeks"` one grid of a column per week, with a legend from less to more. Use it for activity over weeks or months, such as the requests finished or the deploys made each day.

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

Only the last two weeks have cells, in the one or two months they cross; the other days of their weeks are left blank, and the weeks outside the range take no row. With `levels="2"` there are two strengths of color besides the gray, and without `days` the cells are plain squares.

### A year in weeks

```blade
<tk:heatmap
    :values="collect(range(0, 364))->mapWithKeys(fn ($day) => [now()->subDays($day)->toDateString() => ($day * 7) % 5])->all()"
    :start="now()->subYear()->addDay()"
    :end="now()"
    color="emerald"
    variant="weeks"
/>
```

The last twelve months in one grid, as on a profile page: a column per week, a row per weekday and the short name of each month over its weeks. The cells are small squares without the day number, and the grid scrolls sideways when it doesn't fit.

### Days that open something

```blade
<tk:heatmap
    :values="[now()->toDateString() => 3, now()->subDay()->toDateString() => 1]"
    :start="now()->subDays(6)"
    :end="now()"
    href="?day=:date"
/>
```

Each day of the last week is a link to `?day=` and its date (`2026-12-04`), which `:date` stands for. The links are reached with Tab and named by the date and the count, as the screen reader reads the cells. With `action="openDay"` the days are buttons instead, which call the Livewire method `openDay('2026-12-04')`.

## Props

### `tk:heatmap`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `values` | array \| Collection | `null` | The count of each day, as date => number. Several keys on one day add up; a key that isn't a date (a list's `0`, `1`...) is left out. |
| `start` | string \| DateTimeInterface | first month of the values | The first day with a cell. Without it (or with a value that isn't a date), the first day of the month of the earliest value, or of this month. After `end`, the two swap. |
| `end` | string \| DateTimeInterface | last month of the values | The last day with a cell. Without it, the last day of the month of the latest value, or of this month. |
| `levels` | int | `4` | How many strengths of color, besides the gray of an empty day: `1` to `5`. |
| `color` | string | `accent` | A color name for the cells (`emerald`, `blue`...). Any other value uses the accent. |
| `legend` | bool | `true` | Shows the "Less … More" legend under the months. |
| `days` | bool | `true` | Shows the day's number in each cell. Not with `variant="weeks"`. |
| `variant` | string | `null` | `weeks` draws one grid, a column per week and a row per weekday, with smaller cells and the months over the columns, instead of a calendar per month. |
| `href` | string | `null` | Makes each day a link to this URL, with `:date` replaced by the day as `Y-m-d` (`href="/tasks?day=:date"`). |
| `action` | string | `null` | Without `href`, makes each day a button that calls this Livewire method with the day as `Y-m-d`: `action="openDay"` calls `openDay('2026-12-04')`. A method name, without parentheses. |
| `navigate` | bool | `null` | With `href`, `false` drops the `wire:navigate` the links get; `day:target="_blank"` drops it too. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the cells and the text. |

## Customization

Classes and attributes go to the outer `<div>`. The parts take prefixes:

| Prefix | Goes to |
|--------|---------|
| `month:` | Each month's `<table>`, or the grid's with `variant="weeks"`. |
| `caption:` | The name of each month. With `variant="weeks"`, the range ("December 2, 2026 – January 20, 2027"), only for screen readers (`caption:class="not-sr-only"` shows it). |
| `weekday:` | The weekday headers, and with `variant="weeks"` the months over the columns. |
| `cell:` | Each day with a cell (`cell:class="rounded-full"`). |
| `day:` | The link or button of each day, with `href` or `action` (`day:target="_blank"`). |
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

Each month is a `<table>` named by its `<caption>`, with a header per weekday (its short name, with the full name in an `<abbr>`). Each cell holds its date and count as text for screen readers ("December 4, 2026: 2"), so the numbers the colors stand for are read, cell by cell, in the order of the calendar; the visible day number is hidden from them. The legend is hidden from them too, as the counts are already in the cells; each of its colors has the counts it stands for as a tooltip ("2–3"). The cell's text is also its `title`, a tooltip for the mouse. Without `href` or `action` the cells take no focus, so a keyboard user without a screen reader sees the colors and the day numbers, not the counts: where the exact numbers matter to everyone, show them next to the heatmap too, in a [Table](table.md) for instance. With `href` or `action`, each day is a link or a button named by that text, reached with Tab, with the focus outline of the other links; a year is then 365 Tab stops, so keep a long range without them or give the page a way past it.

With `variant="weeks"`, the grid scrolls sideways in a region named by its date range, which takes the focus (`tabindex="0"`) so keyboard users can scroll it with the arrow keys.

## Behavior notes

- The levels split the range from 1 to the busiest day shown evenly (values outside `start` and `end` don't count): with `4`, a day reaches the strongest color at more than three quarters of the busiest day's count. A day with nothing, or with `0`, is gray.
- The months, the weekday names and the dates are in the app's locale at render time, and the week starts on its first day: Sunday in `pt_BR`, `en` and `en_US`, Monday in `en_GB` and `de`.
- With `variant="weeks"`, the grid starts on the first day of the week that holds `start`; the days before `start` and after `end` are empty cells. A month's name heads the weeks whose first day in the range falls in it, so the week a month starts in goes with the month before; a month with a single week has no room for its name and leaves it out.
- The legend's ranges follow the levels: with whole counts, a level no whole count reaches (a peak of 2 in four levels has two) has no tooltip.
- The day numbers of the colored cells are black or white, whichever contrasts more with the cell's color laid over the page (white, or zinc-900 in dark mode), so they keep 4.5:1 at every level of any palette or accent. On another surface, give its color to `--tallkit-heatmap-surface` (`class="[--tallkit-heatmap-surface:var(--color-zinc-50)]"`). A browser without CSS relative colors uses the color's contrasting shade (`--tallkit-on-fill`, or `accent-foreground` with the accent) from the level of 60% up, and the page's text below.

## Related

- [Calendar](calendar.md): picking a day or a range from a calendar.
- [Chart](chart.md): the same data over time as bars or lines.
- [Status](status.md): one number with its trend.
