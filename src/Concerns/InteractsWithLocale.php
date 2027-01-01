<?php

namespace TALLKit\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Str;

trait InteractsWithLocale
{
    /** @var array<string, ?string> */
    protected static array $intlLocales = [];

    /** @var array<string, string> */
    protected static array $dateLocales = [];

    /** @var array<string, true>|null */
    protected static ?array $icuLanguages = null;

    /** @var array{regions: array<string, int>, languages: array<string, int>}|null */
    protected static ?array $weekInfo = null;

    public function locale(): string
    {
        return app()->getLocale();
    }

    public function intlLocale(?string $locale = null): ?string
    {
        if (! $this->hasIntl()) {
            return null;
        }

        $locale = $locale ?: $this->locale();
        $fallback = config('app.fallback_locale');
        $key = $locale.'|'.(is_string($fallback) ? $fallback : '');

        if (! array_key_exists($key, static::$intlLocales)) {
            static::$intlLocales[$key] = null;

            // ICU rejects some locales PHP accepts (jp, cn, C): NumberFormatter throws on them on PHP 8.4+,
            // before that it falls back to the root locale without an error.
            foreach ($this->localeCandidates($locale) as $candidate) {
                $candidate = \Locale::canonicalize($candidate) ?? $candidate;

                try {
                    $formatter = new \NumberFormatter($candidate, \NumberFormatter::DECIMAL);
                } catch (\Throwable) {
                    continue;
                }

                if ($this->isIcuLocale($candidate, $formatter->getLocale(\Locale::VALID_LOCALE))) {
                    static::$intlLocales[$key] = $candidate;

                    break;
                }
            }
        }

        return static::$intlLocales[$key];
    }

    protected function isIcuLocale(string $locale, string|false $validLocale): bool
    {
        if (! is_string($validLocale) || $validLocale === '' || $validLocale === 'root') {
            return false;
        }

        static::$icuLanguages ??= array_fill_keys(array_map(
            fn (string $available) => strtolower(\Locale::getPrimaryLanguage($available) ?? ''),
            \ResourceBundle::getLocales('') ?: [],
        ), true);

        return isset(static::$icuLanguages[strtolower(\Locale::getPrimaryLanguage($locale) ?? '')]);
    }

    // datefmt_create() returns null on failure, and throws only with intl.use_exceptions on.
    public function longDateFormatter(?string $timezone = null, ?string $locale = null): ?\IntlDateFormatter
    {
        if (($locale = $this->intlLocale($locale)) === null) {
            return null;
        }

        try {
            $formatter = datefmt_create($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, $timezone);
        } catch (\Throwable) {
            return null;
        }

        return $formatter instanceof \IntlDateFormatter && ! intl_is_failure(intl_get_error_code()) ? $formatter : null;
    }

    public function dateLocale(?string $locale = null): string
    {
        $locale = $locale ?: $this->locale();
        $fallback = config('app.fallback_locale');

        // Carbon takes any locale but has no texts for some (jp, C): "ago" and an empty isoFormat().
        return static::$dateLocales[$locale.'|'.(is_string($fallback) ? $fallback : '')] ??= collect($this->localeCandidates($locale))
            ->first(fn ($candidate) => filled(Carbon::now()->locale($candidate)->getTranslationMessage('year')), 'en');
    }

    /** @return list<string> */
    protected function localeCandidates(string $locale): array
    {
        $fallback = config('app.fallback_locale');

        return array_values(array_unique(array_filter([$locale, is_string($fallback) ? $fallback : null, 'en'])));
    }

    // The case Intl.getCanonicalLocales() writes, as the script's resolveLocale(): en-gb is en-GB.
    public function resolveLocale(?string $locale = null): string
    {
        $parts = explode('-', str_replace('_', '-', $locale ?: $this->locale()));
        $extension = false;

        foreach ($parts as $index => $part) {
            $extension = $extension || ($index > 0 && strlen($part) === 1);
            $parts[$index] = match (true) {
                $index === 0 || $extension => strtolower($part),
                strlen($part) === 4 && ctype_alpha($part) => ucfirst(strtolower($part)),
                strlen($part) === 2 && ctype_alpha($part) => strtoupper($part),
                default => strtolower($part),
            };
        }

        return implode('-', $parts);
    }

    public function localeRegion(?string $locale = null): ?string
    {
        $parts = explode('-', $this->resolveLocale($locale));

        // The region is the two letters or three digits after the language (and the script, as in zh-Hant-TW).
        foreach (array_slice($parts, 1) as $part) {
            if (strlen($part) === 1) {
                break;
            }

            if (preg_match('/^([a-z]{2}|\d{3})$/i', $part)) {
                return strtolower($part);
            }
        }

        return null;
    }

    // One table for PHP and JS (scripts/week-info.mjs), so the server and the script start the week on the same day.
    public function localeFirstDayOfWeek(?string $locale = null): int
    {
        static::$weekInfo ??= json_decode((string) file_get_contents(__DIR__.'/../../resources/js/utils/week-info.json'), true);
        $region = $this->localeRegion($locale);

        return $region !== null
            ? static::$weekInfo['regions'][strtoupper($region)] ?? 1
            : static::$weekInfo['languages'][Str::before($this->resolveLocale($locale), '-')] ?? 1;
    }

    /** @return array<string, array{dial: string, name: string, main: bool}> */
    public function countries(?string $locale = null): array
    {
        static $table = null;
        $table ??= require __DIR__.'/../../resources/data/countries.php';
        $locale = $this->intlLocale($this->resolveLocale($locale));

        $countries = [];

        foreach ($table as $code => [$dial, $name]) {
            $countries[$code] = [
                'dial' => $dial,
                'name' => $locale !== null ? (\Locale::getDisplayRegion('-'.strtoupper($code), $locale) ?: $name) : $name,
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
