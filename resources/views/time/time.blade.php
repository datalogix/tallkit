@props([
    'value' => null,
    'format' => 'LLL',
    'fallback' => null,
    'elapsed' => null,
    'end' => null,
])
@php
    $time = filled($value) ? \Illuminate\Support\Carbon::parse($value)->locale(app()->getLocale()) : null;
    // Elapsed: the time since `value` as 01:23:45, counting every second until `end` is given.
    $live = $elapsed && $time && blank($end) && ! $slot->hasActualContent();
    // Signed: before the start the script counts up from below zero, and formatElapsed() shows 00:00:00 until then.
    $seconds = $elapsed && $time ? (int) $time->diffInSeconds(filled($end) ? \Illuminate\Support\Carbon::parse($end) : now(), false) : null;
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
    >{{ $slot->hasActualContent() ? $slot : ($elapsed ? TALLKit::formatElapsed($seconds) : $time->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW])) }}</time>
@elseif (TALLKit::hasContent($fallback))
    <span {{ $attributes }}>{{ TALLKit::translate($fallback) }}</span>
@endif
