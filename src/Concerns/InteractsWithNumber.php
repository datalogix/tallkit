<?php

namespace TALLKit\Concerns;

/**
 * Numbers as the app's locale writes them, with the tallkit.number separators. The intl extension is optional: without
 * it, number_format() with those separators, else "." and ",".
 */
trait InteractsWithNumber
{
    /**
     * The formatters numberFormatter() made, by locale, options and separators: the same for every request.
     *
     * @var array<string, \NumberFormatter>
     */
    protected static array $numberFormatters = [];

    /**
     * Whether the intl extension is loaded: the locale's own number formats and country names.
     */
    public function hasIntl(): bool
    {
        return extension_loaded('intl');
    }

    /**
     * A number with up to $decimals decimals, as the app's locale writes it: 1.234,5 in pt_BR.
     */
    public function formatNumber(int|float $number, int $decimals = 0): string
    {
        // round() keeps the sign of a tiny negative number: -0.001 would show as "-0".
        $number = round($number, $decimals) == 0 ? 0 : $number;

        if ($formatter = $this->numberFormatter(maxFractionDigits: $decimals)) {
            return (string) $formatter->format($number);
        }

        // Up to $decimals: the trailing zeros are left out, as the formatter does.
        $fraction = rtrim(explode('.', number_format(abs($number), $decimals, '.', ''))[1] ?? '', '0');

        return number_format($number, strlen($fraction), ...$this->numberSeparators());
    }

    /**
     * A size in bytes, readable in units of 1024: "512 B", "15,3 MB" in pt_BR. Written as the upload's script writes
     * it (formatBytes()): $decimals above bytes, and the next unit once the rounding reaches 1024.
     */
    public function formatFileSize(int $bytes, int $decimals = 1): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max(0, $bytes);
        $exponent = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        if ($exponent < count($units) - 1 && round($bytes / 1024 ** $exponent, $exponent ? $decimals : 0) >= 1024) {
            $exponent++;
        }

        return $this->formatNumber($bytes / 1024 ** $exponent, $exponent === 0 ? 0 : $decimals).' '.$units[$exponent];
    }

    // The same format as formatElapsed() in resources/js/utils/number.js: hours, minutes and seconds, 01:23:45.
    public function formatElapsed(int|float $seconds): string
    {
        $seconds = max(0, (int) floor($seconds));

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    /**
     * A NumberFormatter for the app's locale with the tallkit.number separators, or null without intl. Shared by the
     * calls that ask for the same one (making one costs many times what formatting does): ask for the digits and the
     * currency through the arguments rather than changing it.
     */
    public function numberFormatter(int $style = \NumberFormatter::DECIMAL, ?int $fractionDigits = null, ?int $maxFractionDigits = null, ?string $currency = null): ?\NumberFormatter
    {
        if (! $this->hasIntl()) {
            return null;
        }

        [$decimalSeparator, $thousandsSeparator] = $this->configuredNumberSeparators();
        $key = implode('|', [$this->locale(), $style, $fractionDigits, $maxFractionDigits, $currency, $decimalSeparator, $thousandsSeparator]);

        return static::$numberFormatters[$key] ??= $this->newNumberFormatter($style, $fractionDigits, $maxFractionDigits, $currency, $decimalSeparator, $thousandsSeparator);
    }

    /**
     * @return array{0: string, 1: string} The decimal and the thousands separator.
     */
    public function numberSeparators(): array
    {
        if ($formatter = $this->numberFormatter()) {
            return [$formatter->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL), $formatter->getSymbol(\NumberFormatter::GROUPING_SEPARATOR_SYMBOL)];
        }

        [$decimalSeparator, $thousandsSeparator] = $this->configuredNumberSeparators();

        return [$decimalSeparator ?? '.', $thousandsSeparator ?? ','];
    }

    /**
     * @return array{0: ?string, 1: ?string} tallkit.number's decimal and thousands separator, null where unset.
     */
    protected function configuredNumberSeparators(): array
    {
        return array_map(
            fn ($separator) => $separator === null ? null : (string) $separator,
            [config('tallkit.number.decimal_separator'), config('tallkit.number.thousands_separator')],
        );
    }

    protected function newNumberFormatter(int $style, ?int $fractionDigits, ?int $maxFractionDigits, ?string $currency, ?string $decimalSeparator, ?string $thousandsSeparator): \NumberFormatter
    {
        $formatter = new \NumberFormatter($this->locale(), $style);
        // Half up, like round() and number_format() without intl: 2.5 is 3, not ICU's half-even 2.
        $formatter->setAttribute(\NumberFormatter::ROUNDING_MODE, \NumberFormatter::ROUND_HALFUP);

        $attributes = [\NumberFormatter::FRACTION_DIGITS => $fractionDigits, \NumberFormatter::MAX_FRACTION_DIGITS => $maxFractionDigits];
        $symbols = [
            \NumberFormatter::DECIMAL_SEPARATOR_SYMBOL => $decimalSeparator,
            \NumberFormatter::MONETARY_SEPARATOR_SYMBOL => $decimalSeparator,
            \NumberFormatter::GROUPING_SEPARATOR_SYMBOL => $thousandsSeparator,
            \NumberFormatter::MONETARY_GROUPING_SEPARATOR_SYMBOL => $thousandsSeparator,
        ];

        foreach (array_filter($attributes, fn ($value) => $value !== null) as $attribute => $value) {
            $formatter->setAttribute($attribute, $value);
        }

        foreach (array_filter($symbols, fn ($value) => $value !== null) as $symbol => $value) {
            $formatter->setSymbol($symbol, $value);
        }

        if ($currency !== null) {
            $formatter->setTextAttribute(\NumberFormatter::CURRENCY_CODE, $currency);
        }

        return $formatter;
    }
}
