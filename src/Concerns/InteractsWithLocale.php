<?php

namespace TALLKit\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Str;

trait InteractsWithLocale
{
    public function locale(): string
    {
        return app()->getLocale();
    }

    public function resolveLocale(?string $locale = null): string
    {
        return str_replace('_', '-', $locale ?: $this->locale());
    }

    public function localeRegion(?string $locale = null): ?string
    {
        $parts = explode('-', $this->resolveLocale($locale));

        // The region is the two letters or three digits after the language (and the script, as in zh-Hant-TW).
        foreach (array_slice($parts, 1) as $part) {
            if (preg_match('/^([a-z]{2}|\d{3})$/i', $part)) {
                return strtolower($part);
            }
        }

        return null;
    }

    public function localeFirstDayOfWeek(?string $locale = null): int
    {
        $locale = str_replace('-', '_', $locale ?: $this->locale());
        $firstDay = Carbon::now()->locale($locale)->getTranslationMessage('first_day_of_week');

        // Carbon has no first day for these languages; their countries start the week on Sunday.
        return is_numeric($firstDay) ? (int) $firstDay % 7 : (in_array(Str::before($locale, '_'), ['he', 'ja', 'ko', 'lo', 'ml', 'or', 'th'], true) ? 0 : 1);
    }

    /** @return array<string, array{dial: string, name: string, main: bool}> */
    public function countries(?string $locale = null): array
    {
        static $table = null;
        $table ??= require __DIR__.'/../../resources/data/countries.php';
        $locale = $this->resolveLocale($locale);

        $countries = [];

        foreach ($table as $code => [$dial, $name]) {
            $countries[$code] = [
                'dial' => $dial,
                'name' => $this->hasIntl() ? (\Locale::getDisplayRegion('-'.strtoupper($code), $locale) ?: $name) : $name,
                'main' => $table[$code][2] ?? false,
            ];
        }

        return $countries;
    }

    /**
     * @param  array<string, string>  $dials
     * @param  array<string, string>  $mains
     * @return array{0: string, 1: string}
     */
    public function phoneParts(mixed $number, array $dials, string $country, array $mains = []): array
    {
        $text = trim((string) $number);
        $digits = preg_replace('/\D/', '', $text);

        if (! str_starts_with($text, '+')) {
            return [$country, $digits];
        }

        $match = $this->phoneCountry($digits, $dials, $country, $mains);

        return $match === null ? [$country, $digits] : [$match, substr($digits, strlen($dials[$match]))];
    }

    /**
     * @param  array<string, string>  $dials
     * @param  array<string, string>  $mains
     */
    public function phoneCountry(string $digits, array $dials, string $country, array $mains = []): ?string
    {
        // The current country first, then the longest calling code, then the main country of a shared one (+1, +44).
        if (isset($dials[$country]) && str_starts_with($digits, $dials[$country])) {
            return $country;
        }

        $found = array_keys(array_filter($dials, fn ($dial) => str_starts_with($digits, $dial)));

        if ($found === []) {
            return null;
        }

        $longest = max(array_map(fn ($code) => strlen($dials[$code]), $found));
        $found = array_values(array_filter($found, fn ($code) => strlen($dials[$code]) === $longest));

        return in_array($mains[$dials[$found[0]]] ?? null, $found, true) ? $mains[$dials[$found[0]]] : $found[0];
    }

    /** @return array{none: string, one: string, other: string} */
    public function resultCountMessages(): array
    {
        return [
            'none' => __('No records found'),
            'one' => __(':count result available'),
            'other' => __(':count results available'),
        ];
    }
}
