@props([
    'value' => null,
    'format' => 'LLL',
    'fallback' => null,
    'elapsed' => null,
    'end' => null,
])
@php
    $time = TALLKit::parseDate($value)?->locale(TALLKit::dateLocale());
    $live = $elapsed && $time && blank($end) && ! TALLKit::hasContent($slot);
    // Signed: before the start the script counts up from below zero, and formatElapsed() shows 00:00:00 until then.
    $seconds = $elapsed && $time ? (int) $time->diffInSeconds(TALLKit::parseDate($end) ?? now(), false) : null;
@endphp
@if ($time)
    <time
        {{
            $attributes
                ->merge(['datetime' => $time->toIso8601String(), 'title' => $time->isoFormat($format)])
                ->merge($elapsed ? ['role' => 'timer'] : [])
                ->merge($live ? ['x-data' => 'timeElapsed', TALLKit::dataKey('time-elapsed') => $seconds] : [])
                ->when($elapsed, fn ($attributes) => $attributes->classes('tabular-nums'))
        }}
    >{{ TALLKit::hasContent($slot) ? $slot : ($elapsed ? TALLKit::formatElapsed($seconds) : TALLKit::relativeTime($time)) }}</time>
@elseif (TALLKit::hasContent($fallback))
    <span {{ $attributes }}>{{ TALLKit::translate($fallback) }}</span>
@endif
