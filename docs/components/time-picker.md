# Time picker

A time field: a button that opens a list of times in steps (every 30 minutes by default), or a text input where the time can also be typed. The value is `HH:MM`, shown in the app's locale (`14:30` or `2:30 PM`).

## Usage

```blade
<tk:time-picker
    wire:model="startsAt"
    label="Starts at"
/>
```

```php live
public ?string $startsAt = '09:00';
```

A button showing "9:00 AM" with a chevron: times are shown in the app's locale, in 12 hours with the default `en` and in 24 hours, without AM or PM, in locales such as `pt_BR`. Clicking it opens a list from 12:00 AM to 11:30 PM (to 23:30 in 24 hours), scrolled to the chosen time; picking one closes the list and sets `$startsAt`, e.g. `'14:30'`. Arrow keys move through the list and Enter picks.

### Typing the time

```blade
<tk:time-picker
    wire:model="startsAt"
    trigger="input"
/>
<tk:time-picker
    wire:model="startsAt"
    :dropdown="false"
/>
```

```php live
public ?string $startsAt = '09:00';
```

The first is a text input that also opens the list. It is masked as `99:99 AM` in 12-hour locales such as the default `en` (typing `0230PM` gives `02:30 PM`) and as `99:99` in 24-hour ones (typing `1430` gives `14:30`). A complete time is set as it is typed (in 12-hour locales only once AM or PM is typed, or when the user leaves the field or presses Enter, where it counts as AM); an incomplete or invalid time puts the previous one back, and an emptied input clears it. The second is the input alone, with no list.

### Limits and steps

```blade
<tk:time-picker
    name="slot"
    interval="15"
    min="08:00"
    max="18:00"
    unavailable="12:00-13:30, 16:45"
    format="12-hour"
/>
```

Times every 15 minutes between 8 AM and 6 PM, in 12-hour format; the lunch break (12:00 PM to 1:30 PM, both included) and 4:45 PM are disabled.

### Several times

```blade
<tk:time-picker
    wire:model="reminders"
    multiple
/>
```

```php live
public string $reminders = '08:00,20:00';
```

The list stays open and each time is toggled on and off. The value is a comma-separated string of the picked times, sorted, e.g. `'08:00,12:00,20:00'`; an array is also accepted as the initial value.

### Sizes and states

```blade
<tk:time-picker
    name="small_time"
    label="Small"
    size="sm"
    help="Every 30 minutes."
/>

<tk:time-picker
    name="large_time"
    label="Large"
    size="lg"
    icon="mdi:alarm"
/>

<tk:time-picker
    name="disabled_time"
    label="Disabled"
    disabled
/>
```

`size` scales the field, and the field props work as usual: `help` adds a hint under it and `icon` shows an alarm clock in the field. A disabled field is greyed out and does not open.

## Props

### `tk:time-picker`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `trigger` | string | button | `input` uses a text input that can be typed in, instead of a button. |
| `dropdown` | bool | `true` | `false` removes the list, leaving only the text input. |
| `interval` | int | `30` | Minutes between the times in the list. |
| `min`, `max` | string \| date | `null` | The earliest and latest times that can be picked (`08:00`). A date object is read as its time in `app.timezone`. A `min` later than `max` spans midnight: `min="22:00" max="02:00"` allows 22:00 to 02:00. |
| `unavailable` | string \| array | `null` | Times or ranges that cannot be picked: `12:00-13:30, 16:45`. A range includes both ends: `12:00-13:00` also makes 13:00 unavailable. |
| `multiple` | bool | `false` | Lets several times be picked. |
| `format` | string | the locale's | `12-hour` or `24-hour`. |
| `openTo` | string | the value | The time the list scrolls to, and focuses when opened from the keyboard, when it opens with no value. A value between steps opens on the nearest step. |
| `locale` | string | the app's | The locale used to show the times. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `placeholder` — "Select time" by default, the typing pattern `hh:mm` with `trigger="input"` —, `value`, `help`...) and the [field control props](../guides/shared-props.md#field-control-props). `wire:model` and `x-model` bind `HH:MM`, or with `multiple` a comma-separated string of them.

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:time-picker` | `picked` | `{ value }` | The user picked or typed a time. `value` is `HH:MM`, `null` when the picked time is clicked again (or the typed text is emptied), and an array of times with `multiple`. |

`picked` is dispatched on the hidden field, the element the tag's attributes go to, and does not bubble: listen on the tag itself.

```blade
<tk:time-picker
    name="at"
    @picked="$wire.check($event.detail.value)"
/>
```

## Customization

Classes and attributes go to the field; the parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `picker:` | `tk:time-picker` | The element around the trigger and the list. |
| `trigger:` | `tk:time-picker` | The button or the text input. |
| `popover:`, `list:` | `tk:time-picker` | The dropdown panel and the list of times. |
| `slot:` | `tk:time-picker` | Each time in the list. |
| `placeholder:`, `formatted:` | `tk:time-picker` | The placeholder and the shown value, on the button. |

```blade
<tk:time-picker
    name="at"
    class="max-w-40"
    list:class="max-h-60"
/>
```

## Accessibility

Follows the WAI-ARIA combobox pattern with a listbox popup: the trigger has `aria-haspopup="listbox"` and `aria-expanded`, the times are options with `aria-selected`, and the times that cannot be picked are disabled and skipped. Opening the list moves the focus to the selected time. The trigger is labelled by the field label and the shown time, or the placeholder while empty. Without a label, give the trigger a name with `trigger:aria-label`.

| Key | Action |
|-----|--------|
| Enter, Space, Arrow Down | Opens the list (on the button trigger). |
| Arrow Up | Opens the list on the last time. |
| Arrow Down / Arrow Up | Moves through the times. In the text input, moves the focus into the list when it is open. |
| Home / End | Moves to the first or the last time. |
| Enter | Picks the focused time. In the text input, confirms the typed time and closes the list. |
| Escape | Closes the list. |
| Tab | In the text input, closes the list and moves to the next field. |

## Behavior notes

- The list of times is built the first time the picker opens, so pickers that are never opened cost little on the page; its time buttons are not in the DOM before that.
- `required` blocks the submit while no time is picked: the text box (`trigger="input"` or `:dropdown="false"`) shows the browser's message; for the button, the browser shows its message over the button (even when a later field is invalid too), which is marked invalid and announces "Fill in this field."; a key pressed then goes to the button (Enter, Space or ArrowDown open it). The box the browser focuses under its message takes the field's name and is marked required and invalid; the button itself takes no `aria-required` or `aria-readonly`, which a button does not support. Inside Livewire, `:required` follows each update.
- Inside Livewire, `min`, `max`, `unavailable` and `disabled` follow the component: a new `min` sent by the server applies on the next update.
- With `trigger="input"`, the input opens a number keyboard on phones, except in 12-hour locales, where AM and PM are typed. A typed time that does not exist (25:00) or that cannot be picked (outside `min` / `max`, unavailable) stays in the field when it is left, marked invalid with "Enter a valid time." or "This time is not available." (announced, and shown by the browser on submit, which it blocks); the value keeps the last valid time until it is fixed. A form reset or a value set from outside (`$wire.$set('time', null)`, even when it already was `null`) drops the typed text and its message.
- With `trigger="input"`, clicking the input opens the list and keeps the focus in the input, so the time can still be typed.
- A value longer than the button, such as many times with `multiple`, is cut with an ellipsis, and so is a long placeholder; the field does not grow with it.
- In a right-to-left page the shown and typed times keep their order (1:45 PM, not PM 1:45).

## Related

- [Date picker](date-picker.md): picking a date, or a date range.
- [Calendar](calendar.md): an inline month grid.
- [Input](input.md): `type="time"` for the browser's own time field.
