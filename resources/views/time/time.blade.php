@props([
    'value' => null,
    'format' => 'LLL',
    'fallback' => null,
])
@php
    $time = filled($value) ? \Illuminate\Support\Carbon::parse($value)->locale(app()->getLocale()) : null;
@endphp
@if ($time)
    <time {{ $attributes->merge(['datetime' => $time->toIso8601String(), 'title' => $time->isoFormat($format)]) }}>{{ $slot->hasActualContent() ? $slot : $time->diffForHumans(['options' => \Carbon\CarbonInterface::JUST_NOW]) }}</time>
@elseif (TALLKit::hasContent($fallback))
    <span {{ $attributes }}>{{ TALLKit::translate($fallback) }}</span>
@endif
