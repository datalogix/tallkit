# Time

A date shown as relative time ("5 minutes ago", "in 2 days") in the app's language, inside a `<time>` element that carries the exact moment for machines and, on hover, for people.

## Usage

```blade
<tk:time :value="$comment->created_at" />
```

```php live
public function with(): array
{
    return [
        'comment' => (object) ['created_at' => now()->subMinutes(5)],
    ];
}
```

"5 minutes ago" (translated), in a `<time datetime="2026-10-14T10:25:00-03:00">`. Hovering it shows the full date and time as a tooltip, such as "October 14, 2026 10:25 AM", in the app's locale.

### A fallback for empty dates

```blade
<tk:time
    :value="$user->last_login_at"
    fallback="Never"
/>
```

```php live
public function with(): array
{
    return [
        'user' => (object) ['last_login_at' => null],
    ];
}
```

With no date, or a value that isn't a date, "Never" (translated) in a `<span>`; without `fallback`, nothing is rendered.

### Your own text

```blade
<tk:time
    :value="$order->shipped_at"
    format="LL"
>
    {{ $order->shipped_at->isoFormat('LL') }}
</tk:time>
```

```php live
public function with(): array
{
    return [
        'order' => (object) ['shipped_at' => now()->subWeek()],
    ];
}
```

The slot replaces the relative text, here the date alone, while the element keeps the machine-readable `datetime` and the tooltip in the `format` given.

### Past and future

```blade
<tk:time :value="now()->subDays(3)" />
<tk:time :value="now()->addDays(2)" />
```

Past dates read as "3 days ago", future dates as "2 days from now" and the current moment as "just now".

### Live relative time

```blade
<tk:time
    :value="now()->subSeconds(50)"
    live
/>
```

With `live`, the relative text keeps up while the page stays open: "50 seconds ago" becomes "1 minute ago" ten seconds later, then "2 minutes ago", and so on. The server's text stays until the number or the unit changes, so the page does not move when it loads.

### A running timer

```blade
<tk:time
    :value="$startedAt"
    elapsed
/>
<tk:time
    :value="$startedAt"
    :end="$startedAt->copy()->addMinutes(95)"
    elapsed
/>
```

```php live
public function with(): array
{
    return [
        'startedAt' => now()->subMinutes(83)->subSeconds(45),
    ];
}
```

With `elapsed`, the text is the time since `value` as hours, minutes and seconds: the first reads "01:23:45" and goes up every second while the page is open. With `end`, the second shows the time between the two, "01:35:00", and stays still. Both keep the start in `datetime` and the tooltip.

### Tooltip format

```blade
<tk:time
    :value="now()->subMonth()"
    format="LL"
/>
<tk:time
    :value="now()->subHours(2)"
    format="dddd, LT"
/>
```

`format` is the ISO format of the tooltip, `LLL` by default: on hover, the first shows the date alone ("September 10, 2026") and the second the weekday and the time ("Thursday, 8:30 AM").

## Props

### `tk:time`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | string \| DateTimeInterface \| int | `null` | The date: anything `Carbon::parse()` reads. |
| `format` | string | `LLL` | The [ISO format](https://carbon.nesbot.com/docs/#iso-format-available-replacements) of the tooltip. |
| `fallback` | string | `null` | Text shown when `value` is empty or isn't a date, translated. |
| `elapsed` | bool | `false` | Shows the time since `value` as `01:23:45`, counting every second, in place of the relative time. |
| `end` | string \| DateTimeInterface \| int | `null` | With `elapsed`, the end of the time shown, which then stops counting. |
| `live` | bool | `false` | Updates the relative text in the browser as time goes by. Ignored with `elapsed` or a slot. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:time` | default | The visible text, in place of the relative time. |

## Customization

Classes and attributes go to the `<time>` (or to the fallback `<span>`).

```blade
<tk:time
    :value="$post->published_at"
    class="text-sm text-zinc-500"
/>
```

## Accessibility

A native `<time>` with an ISO 8601 `datetime`. A `live` time is not a live region, so its updates are not announced. With `elapsed` it has `role="timer"`, whose changes screen readers don't announce on their own, so the count does not interrupt them every second. The full date is in the `title`, which not every screen reader announces: when the exact date matters, show it in the text with the slot.

## Behavior notes

- Without `live`, the relative text is computed when the page renders and does not update while it stays open; a Livewire update renders it again.
- `live` is off by default: each live time is a small Alpine component, and the text the browser writes comes from `Intl.RelativeTimeFormat` in the page's locale (the script tag's `data-tallkit-locale`), whose wording can differ a little from the server's ("in 2 days" rather than "2 days from now", "now" rather than "just now"). To turn it on for every `tk:time`, set `'time' => ['live' => true]` in `tallkit.defaults` (see [Configuration](../getting-started/configuration.md)); `:live="false"` turns it off for one.
- A `live` time counts from the seconds computed on the server, as `elapsed` does, so a computer clock set wrong does not change it. A Livewire update brings the server's text again and counts on from it. The `datetime` and the `title` never change. Every live time and running timer on the page shares one timer, stopped when the last one leaves the page (`wire:navigate` included).
- An `elapsed` time counts in the browser from the seconds computed on the server, so a computer clock set wrong does not change it. A Livewire update that changes `value` (a timer started again) starts the count over, one that sets `end` stops it, and any other update leaves the count running as it was.
- `elapsed` with a slot shows the slot and does not count. A `value` after `end` shows `00:00:00`, and so does one in the future, until that moment comes and the count starts.
- The `elapsed` text uses `tabular-nums`, so its width stays the same as the digits change.
- The language is the app's locale at render time (the page's locale for the text a `live` time writes).

## Related

- [Date picker](date-picker.md): picking a date in a form.
- [Table](table.md): shows date columns in the locale's format.
