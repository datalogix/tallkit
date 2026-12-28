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

    /** @return array<string, array{dial: string, name: string}> */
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
            ];
        }

        return $countries;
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
