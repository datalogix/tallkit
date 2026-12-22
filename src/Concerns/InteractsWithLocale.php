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
    /**
     * The app's current locale (app()->getLocale()), as the app wrote it: 'pt_BR', 'en'.
     */
    public function locale(): string
    {
        return app()->getLocale();
    }

    /**
     * A locale as a BCP 47 tag for the browser and Intl ('pt_BR' => 'pt-BR'); the app's locale when none is given.
     */
    public function resolveLocale(?string $locale = null): string
    {
        return str_replace('_', '-', $locale ?: $this->locale());
    }

    /**
     * The region of a locale in lower case ('pt_BR' and 'pt-BR' => 'br'), null when it names none ('en'); the
     * app's locale when none is given.
     */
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

    /**
     * A date as Carbon, from a DateTimeInterface or anything Carbon reads (a read_at, '2024-01-05 10:00'); null when
     * it is blank, a boolean or can't be read.
     */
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

    /**
     * When a notification (a DatabaseNotification or an array) was created, from its created_at or its
     * data.created_at; now when it has none or it can't be read, as tk:notification shows it.
     */
    public function notificationDate(mixed $notification): Carbon
    {
        return $this->parseDate(data_get($notification, 'created_at') ?? data_get($notification, 'data.created_at')) ?? Carbon::now();
    }

    /**
     * How long ago (or from now) a date is, in the app's locale: '5 minutes ago', 'just now' under a second. A
     * value parseDate() can't read gives null.
     */
    public function relativeTime(mixed $date): ?string
    {
        return $this->parseDate($date)?->locale($this->locale())->diffForHumans(['options' => CarbonInterface::JUST_NOW]);
    }

    /**
     * The first day of the week of a locale, 0 (Sunday) to 6, as the JavaScript util of the same name; the app's
     * locale when none is given.
     */
    public function localeFirstDayOfWeek(?string $locale = null): int
    {
        $locale = str_replace('-', '_', $locale ?: $this->locale());
        $firstDay = Carbon::now()->locale($locale)->getTranslationMessage('first_day_of_week');

        // Carbon has no first day for these languages; their countries start the week on Sunday.
        return is_numeric($firstDay) ? (int) $firstDay % 7 : (in_array(Str::before($locale, '_'), ['he', 'ja', 'ko', 'lo', 'ml', 'or', 'th'], true) ? 0 : 1);
    }

    /**
     * Countries for tk:phone: ISO code => ['dial' => calling code, 'name' => name in the locale (with intl)].
     *
     * @return array<string, array{dial: string, name: string}>
     */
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

    /**
     * Translates a text the app wrote (a label, a placeholder). A text that is also the name of a
     * translation file (`Pagination`, `Validation`) would give that file's array: the text is kept instead.
     */
    public function translate(mixed $text, array $replace = []): mixed
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }

        $translated = __($text, $replace);

        return is_string($translated) ? $translated : $text;
    }

    /**
     * A text the app wrote, as the plain text to print, put in an attribute or hand to JavaScript: a string or
     * number is translated, an Htmlable (TALLKit::translated(), a slot) gives its text without tags or entities and
     * is not translated again. Anything else (null, a bool, an array) comes back unchanged. Not escaped: print it
     * with {{ }}.
     */
    public function toText(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Htmlable => html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5),
            is_string($value), is_int($value), is_float($value) => (string) $this->translate((string) $value),
            default => $value,
        };
    }

    /**
     * A text already translated with its replacements (__('Download :name', [...]), trans_choice()) for a prop or
     * attribute that the component receiving it translates (label, tooltip, aria-label): that component shows it
     * as is instead of looking the result up again.
     */
    public function translated(string $text): TranslatedText
    {
        return new TranslatedText($text);
    }

    /**
     * Data (a user's name, a file name) for a prop the receiving component translates: a non-empty string or a
     * number goes as TALLKit::translated(), so it is shown as written. Anything else comes back unchanged.
     */
    public function untranslated(mixed $value): mixed
    {
        return (is_string($value) && $value !== '') || is_int($value) || is_float($value) ? $this->translated((string) $value) : $value;
    }

    /**
     * Internal: the texts announced as a list filters (autocomplete, combobox and listbox), translated here, keyed
     * none, one and other for the script to pick by count.
     *
     * @return array{none: string, one: string, other: string}
     */
    public function resultCountMessages(): array
    {
        return [
            'none' => __('No records found'),
            'one' => __(':count result available'),
            'other' => __(':count results available'),
        ];
    }

    /**
     * A JavaScript expression that translates $text and fills its :placeholders in the browser, in one pass:
     * jsTranslate('Remove :name', ['name' => 'file.name']). The values are JavaScript expressions, never user input;
     * what they return is inserted as written ($& and the like stay as they are).
     */
    public function jsTranslate(string $text, array $replace): HtmlString
    {
        $values = collect($replace)
            ->map(fn (string $expression, string $key) => Js::from($key).': '.$expression)
            ->implode(', ');

        return new HtmlString('((values) => '.Js::from($this->translate($text)).'.replace(/:([\w-]+)/g, (match, key) => Object.hasOwn(values, key) && values[key] != null ? String(values[key]) : match))({ '.$values.' })');
    }
}
