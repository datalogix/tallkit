<?php

namespace TALLKit\Concerns;

use Carbon\Carbon;
use Carbon\CarbonInterface;

trait InteractsWithTime
{
    public function parseDate(mixed $value): ?Carbon
    {
        if (blank($value) || is_bool($value)) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function relativeTime(mixed $date): ?string
    {
        return $this->parseDate($date)?->locale($this->dateLocale())->diffForHumans(['options' => CarbonInterface::JUST_NOW]);
    }

    public function notificationDate(mixed $notification): Carbon
    {
        return $this->parseDate(data_get($notification, 'created_at') ?? data_get($notification, 'data.created_at')) ?? Carbon::now();
    }

    public function toMilliseconds(mixed $value, int|float|null $fallback = 0): int|float|null
    {
        // parseFloat(): the number at the start of the text, after any spaces.
        if (is_int($value) || is_float($value)) {
            $number = $value;
        } elseif (is_string($value) && preg_match('/^\s*([+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?)/i', $value, $matches)) {
            $number = (float) $matches[1];
        } else {
            return $fallback;
        }

        if (! is_finite($number)) {
            return $fallback;
        }

        $number = max(is_string($value) && preg_match('/\d\s*s$/i', trim($value)) ? $number * 1000 : $number, 0);

        return $number == (int) $number ? (int) $number : $number;
    }

    public function formatElapsed(int|float $seconds): string
    {
        $seconds = max(0, (int) floor($seconds));

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
