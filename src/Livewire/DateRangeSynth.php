<?php

namespace TALLKit\Livewire;

use Livewire\Mechanisms\HandleComponents\Synthesizers\Synth;

class DateRangeSynth extends Synth
{
    public static $key = 'tallkit-date-range';

    /**
     * Internal: Livewire synthesizer hook: a DateRange value.
     */
    public static function match($target)
    {
        return $target instanceof DateRange;
    }

    /**
     * Internal: Livewire synthesizer hook: a property typed DateRange.
     */
    public static function matchByType($type)
    {
        return $type === DateRange::class;
    }

    /**
     * Internal: the range as ['start' => 'Y-m-d', 'end' => ..., 'preset' => ...], so rules on period.start and
     * period.end read it.
     */
    public static function unwrapForValidation($target)
    {
        return static::toArray($target);
    }

    /**
     * Internal: a typed property set from the browser: an array or a 'start/end' string; only real Y-m-d dates are
     * read, and a preset with dates keeps the browser's dates.
     */
    public static function hydrateFromType($type, $value)
    {
        return static::fromArray($value);
    }

    /**
     * Internal: the range as start, end and preset, for the browser.
     */
    public function dehydrate($target, $dehydrateChild)
    {
        return [static::toArray($target), []];
    }

    /**
     * Internal: the range back from what dehydrate() sent.
     */
    public function hydrate($value, $meta)
    {
        return static::fromArray($value);
    }

    /**
     * Internal: $wire.set('period.start' | 'period.end' | 'period.preset'): replaces the range with a new one; a date
     * that isn't a real Y-m-d is ignored, and the allTime preset takes its start from the component's
     * dateRangeAllTimeStart($property) when it has one.
     */
    public function set(&$target, $key, $value, $property = null)
    {
        $target = match ($key) {
            'start' => static::isUnreadable($value) ? $target : DateRange::between($value, $target->end()),
            'end' => static::isUnreadable($value) ? $target : DateRange::between($target->start(), $value),
            'preset' => $this->withPreset($target, $value, $property),
            default => $target,
        };
    }

    // From the browser only a real Y-m-d is a date: Carbon would also read "@0", 123, "+1000 years" or "2024-02-30".
    protected static function isUnreadable($value): bool
    {
        return filled($value) && (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            || DateRange::parseDate($value)?->format('Y-m-d') !== $value);
    }

    protected static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * Internal: unsetting start clears the range; end makes it a single day; preset keeps the dates without one.
     */
    public function unset(&$target, $key)
    {
        $target = match ($key) {
            'start' => null,
            'end' => DateRange::between($target->start()),
            'preset' => DateRange::between($target->start(), $target->end()),
            default => $target,
        };
    }

    protected static function toArray(DateRange $target): array
    {
        return ['start' => null, 'end' => null, ...$target->jsonSerialize()];
    }

    protected static function fromArray($value): ?DateRange
    {
        if (is_string($value)) {
            [$start, $end] = array_pad(explode('/', $value, 2), 2, null);
            $value = ['start' => $start, 'end' => $end];
        }

        if (! is_array($value)) {
            return null;
        }

        $start = static::isUnreadable($value['start'] ?? null) ? null : static::text($value['start'] ?? null);
        $end = static::isUnreadable($value['end'] ?? null) ? null : static::text($value['end'] ?? null);

        return match ($preset = DateRangePreset::tryFrom(static::text($value['preset'] ?? null) ?? '')) {
            null => DateRange::between($start, $end),
            DateRangePreset::Custom => DateRange::custom($start, $end),
            DateRangePreset::AllTime => blank($start) ? null : DateRange::allTime($start),
            // The browser's dates win: its "today" may not be the server's, and the range must not roll at midnight.
            default => filled($start) && filled($end) ? DateRange::between($start, $end)?->withPreset($preset) : DateRange::fromPreset($preset),
        };
    }

    protected function withPreset(DateRange $target, $value, $property): ?DateRange
    {
        return match ($preset = DateRangePreset::tryFrom(static::text($value) ?? '')) {
            null => $target,
            DateRangePreset::Custom => DateRange::custom($target->start(), $target->end()),
            DateRangePreset::AllTime => DateRange::allTime($this->allTimeStart($property) ?? $target->start()),
            default => DateRange::fromPreset($preset),
        };
    }

    protected function allTimeStart($property)
    {
        $component = $this->context->component;

        return method_exists($component, 'dateRangeAllTimeStart') ? $component->dateRangeAllTimeStart($property) : null;
    }
}
