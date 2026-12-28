<?php

namespace TALLKit\Concerns;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use TALLKit\View\TranslatedText;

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

    public function notificationDate(mixed $notification): Carbon
    {
        return $this->parseDate(data_get($notification, 'created_at') ?? data_get($notification, 'data.created_at')) ?? Carbon::now();
    }

    public function relativeTime(mixed $date): ?string
    {
        return $this->parseDate($date)?->locale($this->locale())->diffForHumans(['options' => CarbonInterface::JUST_NOW]);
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

    public function translate(mixed $text, array $replace = []): mixed
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }

        $translated = __($text, $replace);

        return is_string($translated) ? $translated : $text;
    }

    protected function toText(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Htmlable => html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5),
            is_string($value), is_int($value), is_float($value) => (string) $this->translate((string) $value),
            default => $value,
        };
    }

    public function translated(string $text): TranslatedText
    {
        return new TranslatedText($text);
    }

    public function untranslated(mixed $value): mixed
    {
        return (is_string($value) && $value !== '') || is_int($value) || is_float($value) ? $this->translated((string) $value) : $value;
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

    public function jsTranslate(string $text, array $replace): HtmlString
    {
        $values = collect($replace)
            ->map(fn (string $expression, string $key) => Js::from($key).': '.$expression)
            ->implode(', ');

        return new HtmlString('((values) => '.Js::from($this->translate($text)).'.replace(/:([\w-]+)/g, (match, key) => Object.hasOwn(values, key) && values[key] != null ? String(values[key]) : match))({ '.$values.' })');
    }
}
