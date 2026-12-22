<?php

namespace TALLKit\Livewire;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use TALLKit\Facades\TALLKit;

class DateRange extends CarbonPeriod
{
    protected $preset;

    /**
     * The first day, from its start of day.
     */
    public function start(): ?CarbonInterface
    {
        return $this->getStartDate();
    }

    /**
     * The end of the last day, or null for a single-day range.
     */
    public function end(): ?CarbonInterface
    {
        return $this->getEndDate();
    }

    /**
     * [start, end] for whereBetween(), with the end of the start day when the range has no end.
     */
    public function bounds(): array
    {
        return [$this->start(), $this->end() ?? $this->start()->copy()->endOfDay()];
    }

    /**
     * The preset the range came from; null for one built from dates or whose dates changed.
     */
    public function preset(): ?DateRangePreset
    {
        return $this->preset;
    }

    /**
     * Changes the start and drops the preset: kept, preset() would name dates the range no longer has.
     */
    public function setStartDate(mixed $date, ?bool $inclusive = null): static
    {
        $this->preset = null;

        return parent::setStartDate($date, $inclusive);
    }

    /**
     * Changes the end and drops the preset, as setStartDate() does.
     */
    public function setEndDate(mixed $date, ?bool $inclusive = null): static
    {
        $this->preset = null;

        return parent::setEndDate($date, $inclusive);
    }

    /**
     * Names the preset of these dates, which stay as they are; null clears it. Changes this range and returns it.
     */
    public function withPreset(?DateRangePreset $preset): static
    {
        $this->preset = $preset;

        return $this;
    }

    /**
     * {start, end, preset} as Y-m-d and the preset's value, without the keys that are null.
     */
    public function jsonSerialize(): array
    {
        return array_filter([
            'start' => $this->start()?->format('Y-m-d'),
            'end' => $this->end()?->format('Y-m-d'),
            'preset' => $this->preset?->value,
        ], fn ($value) => $value !== null);
    }

    // As the date-picker writes it: CarbonPeriod's would be "Every 1 day from …".
    public function __toString(): string
    {
        return implode('/', array_filter([$this->start()?->format('Y-m-d'), $this->end()?->format('Y-m-d')]));
    }

    /**
     * Whether the range has a start (always, once built by the constructors here).
     */
    public function hasStart(): bool
    {
        return $this->startDate !== null;
    }

    /**
     * Whether the range has an end: a single-day range has none.
     */
    public function hasEnd(): bool
    {
        return $this->getEndDate() !== null;
    }

    /**
     * Whether the range came from a preset (custom and allTime included).
     */
    public function hasPreset(): bool
    {
        return $this->preset !== null;
    }

    /**
     * Whether the range has the allTime preset.
     */
    public function isAllTime(): bool
    {
        return $this->preset === DateRangePreset::AllTime;
    }

    /**
     * The range from the start of $start's day to the end of $end's, swapped when reversed; a single day without $end.
     * Null when $start is empty or unreadable (see parseDate()).
     */
    public static function between($start, $end = null): ?static
    {
        $start = static::parseDate($start);
        $end = static::parseDate($end);

        if (! $start) {
            return null;
        }

        if ($end && $end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $start->startOfDay();
        $end?->endOfDay();

        return $end ? static::create($start, $end) : static::create($start, 1);
    }

    /**
     * A date as Carbon, as TALLKit::parseDate() reads it (a DateTimeInterface or anything Carbon parses); null when
     * blank, a boolean or unreadable.
     */
    public static function parseDate($value): ?Carbon
    {
        return TALLKit::parseDate($value);
    }

    /**
     * between() with the custom preset, as the picker's own dates.
     */
    public static function custom($start, $end = null): ?static
    {
        $instance = static::between($start, $end);

        if ($instance) {
            $instance->preset = DateRangePreset::Custom;
        }

        return $instance;
    }

    /**
     * The preset's dates around now, with the preset kept. Throws for AllTime (use allTime($start)) and Custom (use
     * custom()).
     */
    public static function fromPreset(DateRangePreset $preset): static
    {
        if ($preset === DateRangePreset::AllTime) {
            throw new \InvalidArgumentException('All time date range is not supported via this constructor because it requires a start date. Please use the ::allTime($start) constructor instead.');
        }

        if ($preset === DateRangePreset::Custom) {
            throw new \InvalidArgumentException('Custom date range is not supported via this constructor because it requires its dates. Please use the ::custom($start, $end) constructor instead.');
        }

        $instance = static::create(...$preset->dates());

        $instance->preset = $preset;

        return $instance;
    }

    /**
     * fromPreset() for today.
     */
    public static function today(): static
    {
        return static::fromPreset(DateRangePreset::Today);
    }

    /**
     * fromPreset() for yesterday.
     */
    public static function yesterday(): static
    {
        return static::fromPreset(DateRangePreset::Yesterday);
    }

    /**
     * fromPreset() for this week, which starts on the locale's first day.
     */
    public static function thisWeek(): static
    {
        return static::fromPreset(DateRangePreset::ThisWeek);
    }

    /**
     * fromPreset() for last week.
     */
    public static function lastWeek(): static
    {
        return static::fromPreset(DateRangePreset::LastWeek);
    }

    /**
     * fromPreset() for the last 7 days, today included.
     */
    public static function last7Days(): static
    {
        return static::fromPreset(DateRangePreset::Last7Days);
    }

    /**
     * fromPreset() for this month.
     */
    public static function thisMonth(): static
    {
        return static::fromPreset(DateRangePreset::ThisMonth);
    }

    /**
     * fromPreset() for last month.
     */
    public static function lastMonth(): static
    {
        return static::fromPreset(DateRangePreset::LastMonth);
    }

    /**
     * fromPreset() for this quarter.
     */
    public static function thisQuarter(): static
    {
        return static::fromPreset(DateRangePreset::ThisQuarter);
    }

    /**
     * fromPreset() for last quarter.
     */
    public static function lastQuarter(): static
    {
        return static::fromPreset(DateRangePreset::LastQuarter);
    }

    /**
     * fromPreset() for this year.
     */
    public static function thisYear(): static
    {
        return static::fromPreset(DateRangePreset::ThisYear);
    }

    /**
     * fromPreset() for last year.
     */
    public static function lastYear(): static
    {
        return static::fromPreset(DateRangePreset::LastYear);
    }

    /**
     * fromPreset() for the last 14 days, today included.
     */
    public static function last14Days(): static
    {
        return static::fromPreset(DateRangePreset::Last14Days);
    }

    /**
     * fromPreset() for the last 30 days, today included.
     */
    public static function last30Days(): static
    {
        return static::fromPreset(DateRangePreset::Last30Days);
    }

    /**
     * fromPreset() for the last 3 months up to today.
     */
    public static function last3Months(): static
    {
        return static::fromPreset(DateRangePreset::Last3Months);
    }

    /**
     * fromPreset() for the last 6 months up to today.
     */
    public static function last6Months(): static
    {
        return static::fromPreset(DateRangePreset::Last6Months);
    }

    /**
     * fromPreset() for the start of the year to today.
     */
    public static function yearToDate(): static
    {
        return static::fromPreset(DateRangePreset::YearToDate);
    }

    /**
     * fromPreset() for tomorrow.
     */
    public static function tomorrow(): static
    {
        return static::fromPreset(DateRangePreset::Tomorrow);
    }

    /**
     * fromPreset() for next week.
     */
    public static function nextWeek(): static
    {
        return static::fromPreset(DateRangePreset::NextWeek);
    }

    /**
     * fromPreset() for the next 7 days, from today.
     */
    public static function next7Days(): static
    {
        return static::fromPreset(DateRangePreset::Next7Days);
    }

    /**
     * fromPreset() for next month.
     */
    public static function nextMonth(): static
    {
        return static::fromPreset(DateRangePreset::NextMonth);
    }

    /**
     * fromPreset() for next quarter.
     */
    public static function nextQuarter(): static
    {
        return static::fromPreset(DateRangePreset::NextQuarter);
    }

    /**
     * fromPreset() for next year.
     */
    public static function nextYear(): static
    {
        return static::fromPreset(DateRangePreset::NextYear);
    }

    /**
     * fromPreset() for the next 14 days, from today.
     */
    public static function next14Days(): static
    {
        return static::fromPreset(DateRangePreset::Next14Days);
    }

    /**
     * fromPreset() for the next 30 days, from today.
     */
    public static function next30Days(): static
    {
        return static::fromPreset(DateRangePreset::Next30Days);
    }

    /**
     * fromPreset() for the next 3 months, from today.
     */
    public static function next3Months(): static
    {
        return static::fromPreset(DateRangePreset::Next3Months);
    }

    /**
     * fromPreset() for the next 6 months, from today.
     */
    public static function next6Months(): static
    {
        return static::fromPreset(DateRangePreset::Next6Months);
    }

    /**
     * From the start of $start's day (at most today; today when unreadable) to the end of today, with the allTime
     * preset.
     */
    public static function allTime($start): static
    {
        // A start in the future would make an empty range (start after end).
        $instance = static::create((static::parseDate($start)?->min(Carbon::now()) ?? Carbon::now())->startOfDay(), Carbon::now()->endOfDay());

        $instance->preset = DateRangePreset::AllTime;

        return $instance;
    }
}
