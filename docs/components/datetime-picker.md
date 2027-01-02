# Datetime picker

A date and a time in one field, bound to a single value: when an event starts, a deadline, an appointment. It puts a [Date picker](date-picker.md) and a [Time picker](time-picker.md) side by side.

## Usage

```blade
<tk:datetime-picker
    wire:model="startsAt"
    label="Starts at"
/>
```

```php live
public ?string $startsAt = null;
```

"Starts at" over two fields: a date with a calendar and a time with a list of times. Picking December 1st and 9:30 sets `$startsAt` to `'2026-12-01 09:30'`. A date without a time is at `00:00`.

### A default time

```blade
<tk:datetime-picker
    wire:model="dueAt"
    label="Due"
    default-time="18:00"
    time:interval="15"
/>
```

```php live
public ?string $dueAt = null;
```

Picking a date fills the time with 18:00, which can be changed; the list of times goes in 15-minute steps.

### A range

```blade
<tk:datetime-picker
    wire:model="stay"
    range
    label="Stay"
    default-time="12:00"
/>
```

```php live
public ?string $stay = null;
```

A date range picker on its own row, with the check-in and check-out times side by side under it. Picking December 1st to 5th sets `$stay` to `'2026-12-01 12:00/2026-12-05 12:00'`; changing the times changes each end. The date picker's range options work through `date:` (`date:min-range="2"`, `date:presets`).

### Options for each picker

```blade
<tk:datetime-picker
    name="published_at"
    label="Published at"
    date:today
    date:week-numbers
    time:format="24-hour"
/>
```

`date:` reaches the date picker and `time:` the time picker: a Today button and week numbers in the calendar, and times in the 24-hour format.

### In a classic form

```blade
<tk:datetime-picker
    name="starts_at"
    value="2026-12-01 09:30"
/>
```

The form sends `starts_at` as `2026-12-01 09:30`. A `Carbon` value or the old input after a failed submit fills it too.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The title of the field, translated. |
| `description` | string \| slot | `null` | Text under the title. |
| `name` | string | `null` | The name the form sends the value under. |
| `value` | string \| DateTimeInterface | `null` | `Y-m-d H:i`, without `wire:model` or `x-model`. |
| `defaultTime` | string | `null` | The time (`HH:MM`) filled in when a date is picked with no time yet (both times with `range`). |
| `readonly`, `disabled` | bool | `false` | Lock both pickers (all three with `range`). |
| `range` | bool | `false` | Picks a start and an end: a date range and two times. The value is `start/end`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |

`wire:model` and `x-model` bind `'Y-m-d H:i'`, or with `range` `'Y-m-d H:i/Y-m-d H:i'`; `null` until the date (or both dates) is picked. A value with seconds or a `T` (`2026-12-01T09:30:00`) is read too.

## Customization

Classes go to the `<fieldset>`. The two pickers take prefixes, with their own props:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `date:` | `tk:datetime-picker` | The [Date picker](date-picker.md) (`date:min="2026-01-01"`, `date:today`). |
| `time:` | `tk:datetime-picker` | The [Time picker](time-picker.md), both with `range` (`time:interval="15"`, `time:min="08:00"`). |
| `end-time:` | `tk:datetime-picker` | The end time's picker, with `range`, over what `time:` gives. |
| `error:` | `tk:datetime-picker` | The validation error. |

## Accessibility

A `<fieldset>` whose legend is the label, with the pickers labelled "Date" and "Time" ("Dates", "Start time" and "End time" with `range`) for screen readers. A click on the legend focuses the date picker. A validation error for the field marks both pickers invalid and describes them, so `tk:form`'s `focus-error` moves focus to the date picker. Each picker keeps its own keyboard: see [Date picker](date-picker.md#accessibility) and [Time picker](time-picker.md#accessibility).

## Behavior notes

- `required` makes the date picker required (the time falls back to `default-time`, else 00:00).
- With `range`, each end's time is independent: a stay from 14:00 on the first day to 11:00 on the last.
- The value carries no time zone: it is the date and time as picked.

## Related

- [Date picker](date-picker.md): only a date, or a range of dates.
- [Time picker](time-picker.md): only a time.
