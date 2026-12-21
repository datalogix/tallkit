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
    $seconds = $elapsed && $time ? max(0, (int) $time->diffInSeconds(filled($end) ? \Illuminate\Support\Carbon::parse($end) : now(), false)) : null;
@endphp
@if ($time)
    <time
        {{
            $attributes
                ->merge(['datetime' => $time->toIso8601String(), 'title' => $time->isoFormat($format)])
                ->merge($elapsed ? ['role' => 'timer'] : [])
                ->merge($live ? [
                    'x-data' => 'timeElapsed',
                    TALLKit::dataKey('time-elapsed') => $seconds,
                    TALLKit::dataKey('time-rendered') => now()->getTimestamp(),
                ] : [])
        }}
    >{{ $slot->hasActualContent() ? $slot : ($elapsed ? TALLKit::formatElapsed($seconds) : $time->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW])) }}</time>
@elseif (TALLKit::hasContent($fallback))
    <span {{ $attributes }}>{{ TALLKit::translate($fallback) }}</span>
@endif
