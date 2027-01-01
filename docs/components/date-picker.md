# Date picker

A form field for a date, several dates or a range of dates: a button that shows the chosen date and opens a calendar in a popover, with optional presets, typed dates and Apply / Cancel buttons. Use it inside forms; when the calendar itself is the interface, such as a booking page, use the calendar.

## Usage

```blade
<tk:date-picker
    name="date"
    label="Date"
/>
```

A labelled field with a calendar icon, "Select date" as placeholder and a chevron at the end. Clicking it opens the current month in a popover, with a Clear button at the bottom. Clicking a day closes the popover and shows the date in the field, formatted for the locale (`Oct 14, 2026`). The value is kept in a hidden input named `date`, as `2026-10-14`, so it is sent with the form.

### Binding to Livewire

```blade
<tk:date-picker
    wire:model="date"
    label="Date"
/>
```

```php live
public ?string $date = '2026-10-15';
```

The field shows the 15th, and the popover opens on October with it selected and focused. Clicking the 20th sets `$date` to `'2026-10-20'`; clicking the selected day again, or Clear, sets it to `''`. A value set on the server is shown by the field.

### Range with presets

```blade
<tk:date-picker
    wire:model="period"
    range
    presets
    label="Period"
/>
```

```php live
public ?string $period = null;
```

The popover has a column of presets on the left (Today, Yesterday, This week, Last 7 days... Last year) next to the calendar. Clicking Last 7 days sets `$period` to `'2026-10-08/2026-10-14'` and closes the popover; that preset stays highlighted while the range matches it. Picking by hand takes two clicks: the first marks the start without writing anything, and the second writes `'2026-10-12/2026-10-15'` and closes the popover. The field then shows `Oct 12 – 15, 2026`.

### Typing the date

```blade
<tk:date-picker
    wire:model="birthDate"
    trigger="input"
    label="Birth date"
/>
```

```php live
public ?string $birthDate = null;
```

The button becomes a text input masked in the locale's date order and separator (`dd/mm/yyyy` in `pt_BR`, `mm/dd/yyyy` in `en`, `dd.mm.yyyy` in `de`). As soon as a whole valid date is typed, it is selected and `$birthDate` is set; Enter closes the popover. Text that is not a valid date goes back to the current value when the user presses Enter or leaves the input, and an emptied input clears the date. With `range` the mask holds two dates, `start – end`, applied together.

### Confirming a stay

```blade
<tk:date-picker
    wire:model="stay"
    range
    :min="now()"
    :unavailable="$bookedDates"
    months="2"
    confirm
    label="Stay"
/>
```

```php live
public ?string $stay = null;

public array $bookedDates = [];

public function mount(): void
{
    $this->bookedDates = [
        now()->addDays(3)->toDateString(),
        now()->addDays(4)->toDateString(),
    ];
}
```

Two months side by side. Days before today and the booked dates are faded and cannot be clicked, and a range across a booked date is not accepted: the second click starts a new range instead. With `confirm` the popover has Cancel and Apply buttons and stays open after the range is complete; `$stay` is set only on Apply (`'2026-10-24/2026-10-26'`). Cancel, Escape or a click outside discard the choice.

### A DateRange property

```blade
<tk:date-picker
    wire:model.live="period"
    range
    presets
    label="Period"
/>
```

```php live
use TALLKit\Livewire\DateRange;

public ?DateRange $period = null;

public function mount()
{
    $this->period = DateRange::last7Days();
}
```

The field opens on the last 7 days with that preset highlighted. A property typed as `DateRange` receives the range as an object, which also keeps the chosen preset: after clicking This month, `$period->preset()` is `DateRangePreset::ThisMonth`. See [DateRange properties](#daterange-properties).

### Native date input

```blade
<tk:date-picker
    name="hire_date"
    inputs
    label="Hire date"
/>
```

A native date input under the calendar, to type the date or pick it with the browser's own picker.

### Minimum range

```blade
<tk:date-picker
    name="rental"
    range
    min-range="3"
    label="Rental (3 days or more)"
/>
```

A range must span at least three days, counting both ends: a second click on the next day starts a new range from it instead.

### Several dates

```blade
<tk:date-picker
    wire:model.live="holidays"
    multiple
    open-to="2026-12-01"
    label="Holidays"
/>
```

```php live
public ?string $holidays = '2026-12-24,2026-12-25,2026-12-31';
```

The popover stays open while picking, and each click adds or removes a day. The field lists the dates separated by commas, and `$holidays` holds them in order as one comma-separated string.

### Calendar options

```blade
<tk:date-picker
    name="report_date"
    label="Report date"
    today
    selectable-header
    week-numbers
    fixed-weeks
    format="long"
/>
```

A Today button to jump to the current month, month and year selects instead of the title, a column of ISO week numbers and always six weeks. The picked date is shown in the long format (`October 14, 2026`).

### Sizes and states

```blade
<tk:date-picker
    name="small_date"
    label="Small"
    size="sm"
    :clearable="false"
/>

<tk:date-picker
    name="disabled_date"
    label="Disabled"
    disabled
/>

<tk:date-picker
    name="read_only_date"
    value="2026-11-20"
    label="Read-only"
    readonly
/>
```

`size` scales the field, and `:clearable="false"` hides the Clear button. A disabled field is greyed out and does not open; a read-only one shows its value but does not open.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | string \| array \| date | `null` | The initial selection, as `Y-m-d`. With `multiple`, an array or a comma-separated string; with `range`, `start/end`, `['start' => ..., 'end' => ...]` or a `DateRange`. Dates and Carbon instances are accepted. Old input from a failed submit takes precedence. Inside Livewire use `wire:model` instead. |
| `multiple` | bool | `false` | Lets the user select several days. The popover stays open while they pick, and the field lists the dates separated by commas. |
| `range` | bool | `false` | Selects a range: the first click sets the start, the second the end. |
| `trigger` | string | button | `input` replaces the button with a text input where the date can be typed. With `multiple` the input is read-only. |
| `format` | string | `medium` | How the date is shown in the field: `full`, `long`, `medium` or `short`, as the browser's date styles. Any other value falls back to `medium` with a console warning. |
| `presets` | bool \| string | `false` | With `range`, adds a column of preset ranges. `true` shows Today, Yesterday, This week, Last 7 days, Last 14 days, Last 30 days, This month, Last month, This year and Last year. A string lists the presets to show, separated by spaces (`"today last7Days thisMonth"`); unknown names are ignored. |
| `inputs` | bool | `false` | Adds native date inputs under the calendar: one, or start and end with `range`. Not shown with `multiple`. |
| `confirm` | bool | `false` | Adds Cancel and Apply buttons: the selection is written only on Apply. |
| `clearable` | bool | `true` | Shows the Clear button at the bottom of the popover; `false` hides it. `clearable:label` changes its text (a string in `clearable` is still read as the text, deprecated). |
| `months` | int | `1` | How many consecutive months the popover shows side by side. |
| `min` | string \| date | `null` | The earliest day that can be picked. |
| `max` | string \| date | `null` | The latest day that can be picked. |
| `unavailable` | string \| array | `null` | Days that cannot be picked, as an array or a comma-separated string. A range cannot include them. |
| `minRange` | int | `null` | With `range`, the fewest days a range may span, counting both ends. |
| `maxRange` | int | `null` | With `range`, the most days a range may span, counting both ends. |
| `today` | bool | `false` | Adds a button that moves to the current month, or selects and focuses today when it is already shown (a second click keeps it selected). |
| `selectableHeader` | bool | `false` | Replaces the month title with a month and a year select. Only with one month. |
| `fixedWeeks` | bool | `false` | Always shows six weeks, so the popover does not change height between months. |
| `startDay` | int | from the locale | The first day of the week, `0` (Sunday) to `6` (Saturday). By default the locale's, from the CLDR week data: Sunday for `en`, `en-US`, `pt-BR`, `ja`..., Monday for `en-GB`, `de`, `fr`...; a language without a region takes the day of its most likely region (`en` is `en-US`, `pt` is `pt-BR`). The server and the script read the same table. |
| `openTo` | string \| date | the current month | The month shown when nothing is selected. |
| `forceOpenTo` | bool | `false` | Opens on the `openTo` month every time, even when a date is selected. |
| `weekNumbers` | bool | `false` | Adds a column with the ISO week number of each week, as on the [calendar](calendar.md#props) (the week of the row's Thursday). |
| `locale` | string | the app locale | The language of the field text, the month and weekday names and the typing mask. Also sets the first day of the week. |

Also accepts the [field props](../guides/shared-props.md#field-props) and the [field control props](../guides/shared-props.md#field-control-props). The default `placeholder` is "Select date" ("Select dates" with `range` or `multiple`; with `trigger="input"`, the typing pattern of the locale: `mm/dd/yyyy`, `dd/mm/aaaa` in Portuguese), the default `icon` is a calendar, and `color` also colors the selected days and the Apply button. `disabled` disables the field; with `readonly` it shows the value but does not open.

`wire:model` and `x-model` bind the selection as a string: `2026-10-14`, `2026-10-01,2026-10-03` with `multiple`, or `2026-10-12/2026-10-15` with `range`; an empty selection is `''`. Inside a Livewire component the picker is bound by itself to the public property named by `name`. A property typed as `TALLKit\Livewire\DateRange` receives the range as a date range object, and a chosen preset is kept in it too (`$period->preset()`). Its methods are listed in [DateRange properties](#daterange-properties).

## Events

`picked` is dispatched on the hidden input that holds the value, which receives the tag's attributes, and does not bubble: listen on the tag itself.

| Event | Detail | When |
|-------|--------|------|
| `picked` | `{ value }`, the new selection | The user clicked a day, chose a preset, typed a complete date, emptied the typed input (`trigger="input"`) or changed a native date input. The value is the date, or `null` when the selected day was clicked again or the typed input was emptied; the sorted array of dates with `multiple`; `{ start, end }` with `range`, fired only when the range is complete. With `confirm` it fires on the click, before Apply. Not fired by Clear, nor when the value changes through `wire:model` or `x-model`. |

With Alpine:

```blade
<div x-data="{ day: null }">
    <tk:date-picker
        name="day"
        @picked="day = $event.detail.value"
    />

    <p x-text="day"></p>
</div>
```

Calling a Livewire action:

```blade
<tk:date-picker
    name="period"
    range
    presets
    @picked="$wire.loadReport($event.detail.value)"
/>
```

## Customization

`class` goes to the box around the button or the input; the other attributes go to the hidden input that holds the value. To reach an inner element, prefix the attribute:

| Prefix | Goes to |
|--------|---------|
| `picker:` | The element that holds the picker's state, around the field and the popover. |
| `trigger:` | The button, or the text input with `trigger="input"`. |
| `placeholder:` | The placeholder text inside the button. |
| `formatted:` | The formatted date inside the button. |
| `popover:` | The popover panel. |
| `layout:` | The element holding the presets and the calendar. |
| `presets:` | The column of presets. |
| `preset:` | Each preset button. |
| `calendar:` | The calendar. Its own prefixes work behind this one: `calendar:day:class`. See [Calendar](calendar.md#customization). |
| `inputs:` | The bar with the native date inputs. |
| `single-date:` | The native date input. |
| `start-date:` | The native start date input, with `range`. |
| `divider:` | The dash between the start and end inputs. |
| `end-date:` | The native end date input, with `range`. |
| `footer:` | The bar with the Clear, Cancel and Apply buttons. |
| `clearable:` | The Clear button. |
| `cancel:` | The Cancel button. `cancel:label` changes its text. |
| `apply:` | The Apply button. `apply:label` changes its text. |

```blade
<tk:date-picker
    name="date"
    class="max-w-60"
    trigger:class="font-semibold"
    calendar:day:class="rounded-full"
    confirm
    apply:label="Done"
/>
```

## Accessibility

The button is labelled by the field label and the shown date, or the placeholder while empty (without a label, give it `trigger:aria-label`), and has `aria-haspopup="dialog"`, `aria-expanded` and `aria-controls` pointing to the popover, a `role="dialog"` named by the label (or "Calendar"). The active preset has `aria-pressed`. With `trigger="input"` the input has `role="combobox"`. Inside the popover the calendar is a `role="grid"` per month, with each day named by its full date; see [Calendar](calendar.md#accessibility). Opening the popover moves focus to the selected day, else today.

| Key | Action |
|-----|--------|
| Enter, Space, Arrow Down, Arrow Up | On the button, opens the popover. |
| Arrow Down, Arrow Up | In the text input, opens the popover, or moves focus into it when it is already open. |
| Arrow keys, Home / End, Page Up / Page Down | Inside the calendar, move focus between days and months as in the calendar. |
| Enter, Space | Selects the focused day. |
| Enter | In the text input, selects the typed date and closes the popover. |
| Escape | Closes the popover and returns focus to the field. |
| Tab | Moves through the popover's buttons; leaving the popover closes it. In the text input, closes the popover and moves to the next field (with `confirm`, into the popover). |

## Behavior notes

- The calendar grid is built the first time the picker opens, so pickers that are never opened cost little on the page; its day buttons are not in the DOM before that.
- `required` blocks the submit while no date is picked: the text box (`trigger="input"`) shows the browser's message; for the button, the browser shows its message over the button (even when a later field is invalid too), which is marked invalid and announces "Fill in this field."; a key pressed then goes to the button (Enter, Space or ArrowDown open it). The box the browser focuses under its message takes the field's name and is marked required and invalid; the button itself takes no `aria-required` or `aria-readonly`, which a button does not support. Inside Livewire, `:required` follows each update.
- The text typed in `trigger="input"` always uses Gregorian years and Latin digits, so in locales such as `th` or `fa` the field shows 2026 while the calendar title keeps the local year.
- A date object, or a value with a time and a `Z` or an offset (Eloquent's `toJson()` sends UTC), is read as the day in `app.timezone`, the same as on the server; a plain `2026-10-20` is taken as it is.
- Inside Livewire, the trigger follows each update: its icon, its placeholder, its classes and the `trigger:` attributes change with the component's state (a date that turns red when it is late needs no `wire:key`), while an open calendar stays open and a date being typed is kept. `min`, `max`, `unavailable` and `disabled` follow too: a new `min` sent by the server applies on the next update. The popover's content (presets, `months`, the footer's labels) and the `picker:` attributes keep the values of the first render; change the component's `wire:key` to render them again.
- Only a complete range is written to the bound value: the first click writes nothing, and closing the popover with only the first day picked goes back to the saved range. With `confirm`, nothing is written until Apply.
- A single date closes the popover when picked, a range when its second day is picked; with `multiple` it stays open until Escape, a click outside or Tab leaves it. With `confirm` it only closes on Apply, Cancel, Escape or a click outside.
- With `range`, a second click that would break `minRange`, `maxRange` or cross an unavailable day starts a new range from that day.
- Presets that fall outside `min` / `max` or break `minRange`, `maxRange` or `unavailable` are disabled.
- The popover opens on the month of the selection, then on `openTo`, then on the current month; `forceOpenTo` always uses `openTo`.
- With `trigger="input"`, the input opens a number keyboard on phones (`inputmode="numeric"`). A typed date that does not exist (02/31) or that cannot be picked (outside `min` / `max`, unavailable) stays in the field when it is left, marked invalid with "Enter a valid date." or "This date is not available." (announced, and shown by the browser on submit, which it blocks); the value keeps the last valid date until it is fixed. A form reset, Clear, or a value set from outside (`$wire.$set('date', null)`, even when it already was `null`) drops the typed text and its message.
- With `trigger="input"`, clicking the input opens the popover and keeps the focus in the input, so the date can still be typed; Arrow Down moves it to the calendar. Focusing the input with Tab does not open it.
- A value longer than the button, such as several dates with `multiple`, is cut with an ellipsis; the field does not grow with it.
- The selection survives Livewire updates of the page, and a value changed on the server through `wire:model` is shown.
- A form reset brings back the value the picker started with.

## DateRange properties

A Livewire property typed as `TALLKit\Livewire\DateRange` holds the range as an object. `DateRange` extends `Carbon\CarbonPeriod`, so it can be iterated day by day.

The dates come from the browser, which can send any day from `0000-01-01` to `9999-12-31`: validate `period.start` and `period.end` before iterating the range or querying with it.

```php
$this->validate([
    'period.start' => ['required', 'date', 'after_or_equal:2000-01-01'],
    'period.end' => ['nullable', 'date', 'before_or_equal:today'],
]);
```

```php
use TALLKit\Livewire\DateRange;

public ?DateRange $period = null;

public function mount()
{
    $this->period = DateRange::last7Days();
}

public function orders()
{
    return Order::whereBetween('created_at', $this->period->bounds())->get();
}
```

Constructors:

| Method | Returns |
|--------|---------|
| `DateRange::between($start, $end = null)` | The range from the start of `$start` to the end of `$end`, swapping them when reversed. Without `$end`, a single-day range. `null` when `$start` is empty or unreadable. |
| `DateRange::custom($start, $end = null)` | The same as `between()`, with the `custom` preset. |
| `DateRange::fromPreset(DateRangePreset $preset)` | The dates of a preset, with the preset kept. Throws for `AllTime` and `Custom`. |
| `DateRange::allTime($start)` | From `$start` (at most today) to the end of today, with the `allTime` preset. |
| `DateRange::today()`, `yesterday()`, `tomorrow()`, `thisWeek()`, `lastWeek()`, `nextWeek()`, `last7Days()`, `last14Days()`, `last30Days()`, `next7Days()`, `next14Days()`, `next30Days()`, `thisMonth()`, `lastMonth()`, `nextMonth()`, `last3Months()`, `last6Months()`, `next3Months()`, `next6Months()`, `thisQuarter()`, `lastQuarter()`, `nextQuarter()`, `thisYear()`, `lastYear()`, `nextYear()`, `yearToDate()` | `fromPreset()` with that preset. Weeks start on the locale's first day. |

Methods:

| Method | Returns |
|--------|---------|
| `start()`, `end()` | The start and end as Carbon, or `null`. A single-day range has no end. |
| `bounds()` | `[start, end]`, with the end of the start day when there is no end; ready for `whereBetween()`. |
| `preset()` | The `TALLKit\Livewire\DateRangePreset` the range came from, or `null`. |
| `withPreset(?DateRangePreset $preset)` | The same range with that preset. |
| `setStartDate($date)`, `setEndDate($date)` | Change a date and drop the preset, since the dates are no longer the preset's. |
| `hasStart()`, `hasEnd()`, `hasPreset()`, `isAllTime()` | Whether the range has a start, an end, a preset, or the `allTime` preset. |

Cast to a string, a range is `2026-10-12/2026-10-15` (`2026-10-12` without an end), the same format the picker binds; as JSON it is `{"start": "2026-10-12", "end": "2026-10-15", "preset": "last7Days"}`, without the keys that are `null`.

When the browser sends a preset with its dates, the browser's dates win, so the range does not move when the server's day differs or at midnight. Setting the preset to `allTime` from the browser (`$wire.set('period.preset', 'allTime')`) takes its start from a `dateRangeAllTimeStart($property)` method on the component when there is one, else from the current start:

```php
public function dateRangeAllTimeStart(string $property)
{
    return Order::min('created_at');
}
```

## Related

- [Calendar](calendar.md): the same month grid always visible on the page, without a field or popover.
- [Time picker](time-picker.md): a field for a time of day.
