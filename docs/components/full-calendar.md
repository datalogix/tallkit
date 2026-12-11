# Full Calendar

An event calendar drawn by [FullCalendar](https://fullcalendar.io) 7, with month, week and day views, configured with the library's own options. It loads the library on demand in the app's language, follows the light and dark color scheme and redraws when Livewire sends new options. For picking a date in a form, use the calendar or date picker instead.

## Usage

```blade
<tk:full-calendar
    :options="[
        'initialView' => 'dayGridMonth',
        'headerToolbar' => ['start' => 'prev,next', 'center' => 'title'],
        'events' => [
            ['title' => 'Kick-off', 'start' => '2026-10-12'],
            ['title' => 'Review', 'start' => '2026-10-20T14:00:00', 'end' => '2026-10-20T15:30:00'],
        ],
    ]"
/>
```

A spinner shows while the library loads, then a month grid with the two events on their days, under a toolbar with the previous and next buttons and the month name in the app's language; FullCalendar 7 shows no toolbar without `headerToolbar`. `options` is what FullCalendar takes in `new FullCalendar.Calendar(element, options)`, as a PHP array.

### Events from Livewire

```blade
<tk:button
    wire:click="addReview"
    label="Add review"
/>

<tk:full-calendar :options="['initialView' => 'timeGridWeek', 'initialDate' => '2026-10-20', 'events' => $events]" />
```

```php live
public array $events = [
    ['title' => 'Kick-off', 'start' => '2026-10-19'],
];

public function addReview(): void
{
    $this->events[] = ['title' => 'Review', 'start' => '2026-10-20T14:00:00'];
}
```

After `addReview()` the calendar is drawn again with the new event, staying on the week and view the user was looking at.

### Events from a URL

```blade static
<tk:full-calendar :options="['events' => '/calendar/feed']" />
```

FullCalendar requests the URL with `start` and `end` query parameters for the range on screen, and again when the user moves to another month or week.

### Callbacks written in JavaScript

```blade
<tk:full-calendar
    :options="['initialDate' => '2026-10-12', 'events' => $events]"
    data-options="{ eventClick: (info) => $wire.open(info.event.id), dateClick: (info) => $wire.create(info.dateStr) }"
/>
```

```php live
public array $events = [
    ['id' => 1, 'title' => 'Kick-off', 'start' => '2026-10-12'],
    ['id' => 2, 'title' => 'Review', 'start' => '2026-10-20T14:00:00'],
];

public ?string $opened = null;

public ?string $newEventDate = null;

public function open(string $id): void
{
    $this->opened = collect($this->events)->firstWhere('id', (int) $id)['title'] ?? null;
}

public function create(string $date): void
{
    $this->newEventDate = $date;
}
```

`data-options` is a JavaScript object merged over `options`, for what a PHP array cannot carry: here clicking an event calls `open()` with its id, and clicking a day calls `create()` with the date.

### Week view and toolbar

```blade
<tk:full-calendar
    :options="[
        'initialView' => 'timeGridWeek',
        'height' => 500,
        'headerToolbar' => ['left' => 'prev,next today', 'center' => 'title', 'right' => 'dayGridMonth,timeGridWeek,timeGridDay'],
        'events' => $schedule,
    ]"
/>
```

```php live
public array $schedule = [];

public function mount(): void
{
    $this->schedule = [
        ['title' => 'Kick-off', 'start' => now()->startOfWeek()->toDateString()],
        ['title' => 'Design review', 'start' => now()->startOfWeek()->addDays(2)->setTime(14, 0)->toDateTimeLocalString(), 'end' => now()->startOfWeek()->addDays(2)->setTime(15, 30)->toDateTimeLocalString()],
        ['title' => 'Release', 'start' => now()->addDays(10)->toDateString(), 'color' => '#16a34a'],
    ];
}
```

Any FullCalendar option works: here `initialView` opens the week grid on the current week, and `headerToolbar` adds the buttons that switch between the month, week and day views.

### Locale and palette

```blade
<tk:full-calendar
    locale="pt_BR"
    palette="green"
    :options="[
        'initialDate' => '2026-10-01',
        'height' => 'auto',
        'headerToolbar' => ['start' => 'prev,next', 'center' => 'title'],
        'events' => [
            ['title' => 'Kick-off', 'start' => '2026-10-12'],
            ['title' => 'Review', 'start' => '2026-10-20T14:00:00', 'end' => '2026-10-20T15:30:00'],
        ],
    ]"
/>
```

`locale` sets the language of the calendar, here Brazilian Portuguese for the month name and the days of the week, and `palette` the colors of the theme.

## Props

### `tk:full-calendar`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `options` | array | `null` | The FullCalendar options: `initialView`, `events`, `headerToolbar`, `initialDate`... |
| `locale` | string | the app's locale | The language of the calendar (`pt_BR`, `en`, `es`...). Its translation file is loaded with the library. |
| `theme` | string | `monarch` | The FullCalendar 7 theme to load. |
| `palette` | string | `blue` | The color palette of the theme. |

`data-options` is an attribute, not a prop: a JavaScript expression that returns an object of options.

## Events

`rendered` is dispatched on the calendar element, the `<div>` the tag's attributes go to, and does not bubble: listen on the tag itself. `started`, `completed` and `failed` are dispatched on the wrapper around it and do not bubble either, so they are listened to with the `loadable:` prefix.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:full-calendar` | `rendered` | `{ fullCalendar }`, the FullCalendar instance | The calendar was drawn: the first time and on each update of the options. |
| `tk:full-calendar` | `started` | | The library started loading. Not fired with `loadable:silent`. |
| `tk:full-calendar` | `completed` | | The library is loaded; the calendar is drawn right after. |
| `tk:full-calendar` | `failed` | | The library could not be loaded, or FullCalendar threw while drawing. |

With Alpine:

```blade
<tk:full-calendar
    :options="['events' => $events]"
    @rendered="calendar = $event.detail.fullCalendar"
/>
```

Calling a Livewire action:

```blade
<tk:full-calendar
    :options="['events' => $events]"
    @rendered="$wire.calendarReady()"
/>
```

## Customization

Classes and attributes on the tag go to the calendar `<div>`, which is `w-full h-full` by default. To reach the elements around it, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `loadable:` | `tk:full-calendar` | The wrapper around the calendar, the spinner and the error. `loadable:silent` hides the spinner. |
| `loadable:loading:` | `tk:full-calendar` | The spinner shown while the library loads. |
| `loadable:error:` | `tk:full-calendar` | The error message. |

```blade
<tk:full-calendar
    :options="['events' => $events, 'height' => 'auto']"
    class="max-w-4xl"
    loadable:class="rounded-lg border p-4"
/>
```

The height follows FullCalendar's `height` and `aspectRatio` options.

## Accessibility

FullCalendar renders the grid with its own roles and labels, and its toolbar buttons are real buttons with accessible names in the calendar's language. The spinner and the error message are `role="status"` regions.

## Behavior notes

- The library, the `theme` and its `palette` are loaded from `https://cdn.jsdelivr.net/npm/fullcalendar@7` by the first calendar on the page. When `window.FullCalendar` already exists, as when the app bundles it, none of them is requested: `theme` and `palette` have no effect and the app loads the theme and its CSS itself. The locale file is still requested from jsDelivr.
- The locale file is loaded for any locale other than `en` and `en-US`. A regional code with no file of its own (`pt-xx`) falls back to the language (`pt`); a language with no file leaves the calendar in English.
- The color scheme follows the `dark` class of `<html>`: the wrapper's `data-color-scheme` switches between `light` and `dark`, which the themes use, without redrawing.
- A Livewire update that changes `options` updates the same calendar (`resetOptions`), so the date, the view, the scroll and the focus stay; new `events` show at once. When an option the previous options had is missing (a `weekends` the server stopped sending), the calendar is created again at the same date and view, so that option goes back to its default and `rendered` brings the new instance. `getCalendar()`, callable from Alpine expressions on the tag, returns the current instance.
- `data-options` is merged deeply over `options`: nested objects are combined key by key (`{ headerToolbar: { end: 'today prev,next' } }` keeps the PHP `headerToolbar.start`), while arrays and other values are taken whole from `data-options`.

## Related

- [Calendar](calendar.md): a month grid for picking dates in a form.
- [Date picker](date-picker.md): a date field with a calendar in a popover.
