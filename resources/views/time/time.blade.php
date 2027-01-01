@props([
    'value' => null,
    'format' => 'LLL',
    'fallback' => null,
    'elapsed' => null,
    'end' => null,
    'live' => false,
])
@php
    $time = TALLKit::parseDate($value)?->locale(TALLKit::dateLocale());
    $counting = $elapsed && $time && blank($end) && ! TALLKit::hasContent($slot);
    $relative = $live && ! $elapsed && $time && ! TALLKit::hasContent($slot);
    // Signed: before the start the script counts up from below zero, and formatElapsed() shows 00:00:00 until then.
    $seconds = ($elapsed || $relative) && $time ? (int) $time->diffInSeconds(TALLKit::parseDate($end) ?? now(), false) : null;
@endphp
@if ($time)
    <time
        {{
            $attributes
                ->merge(['datetime' => $time->toIso8601String(), 'title' => $time->isoFormat($format)])
                ->merge($elapsed ? ['role' => 'timer'] : [])
                ->merge($counting ? ['x-data' => 'timeElapsed', TALLKit::dataKey('time-elapsed') => $seconds] : [])
                ->merge($relative ? ['x-data' => 'timeRelative', TALLKit::dataKey('time-relative') => $seconds] : [])
                ->when($elapsed, fn ($attributes) => $attributes->classes('tabular-nums'))
        }}
    >{{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}{{ TALLKit::hasContent($slot) ? $slot : ($elapsed ? TALLKit::formatElapsed($seconds) : TALLKit::relativeTime($time)) }}{{ $slotMarkers[1] }}</time>
@elseif (TALLKit::hasContent($fallback))
    <span {{ $attributes }}>{{ TALLKit::translate($fallback) }}</span>
@endif
