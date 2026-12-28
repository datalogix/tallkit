<?php

namespace TALLKit\Concerns;

trait InteractsWithNumber
{
    /** @var array<string, \NumberFormatter> */
    protected static array $numberFormatters = [];

    /** @var array{currencies: array<string, array<string, mixed>>, locales: array<string, string>, languages: array<string, string>, default: string}|null */
    protected static ?array $currencies = null;

    public function hasIntl(): bool
    {
        return extension_loaded('intl');
    }

    public function formatNumber(int|float $number, int $decimals = 0): string
    {
        // round() keeps the sign of a tiny negative number: -0.001 would show as "-0".
        $number = round($number, $decimals) == 0 ? 0 : $number;

        if ($formatter = $this->sharedNumberFormatter(maxFractionDigits: $decimals)) {
            return (string) $formatter->format($number);
        }

        // Up to $decimals: the trailing zeros are left out, as the formatter does.
        $fraction = rtrim(explode('.', number_format(abs($number), $decimals, '.', ''))[1] ?? '', '0');

        return number_format($number, strlen($fraction), ...$this->numberSeparators());
    }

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

    /** @return array{code: string, symbol: string, delimiter: string, thousands: string, position: string, placeholder: string, precision: int}|null */
    public function currencyFormat(?string $currency = null): ?array
    {
        $data = static::$currencies ??= json_decode((string) file_get_contents(__DIR__.'/../../resources/js/utils/currencies.json'), true);
        $locale = $this->resolveLocale();
        $code = strtoupper($currency ?? $data['locales'][$locale] ?? $data['languages'][explode('-', $locale)[0]] ?? $data['default']);

        return isset($data['currencies'][$code]) ? ['code' => $code] + $data['currencies'][$code] : null;
    }

    public function formatMoney(mixed $amount, ?string $currency = null, bool $cents = false): string
    {
        if (! is_numeric($amount) || ! is_finite((float) $amount)) {
            return '';
        }

        [$decimalSeparator, $thousandsSeparator] = $this->numberSeparators();
        // A currency the table doesn't have: its code before the number, the locale's separators and two decimals.
        $fallback = ['symbol' => strtoupper((string) $currency), 'delimiter' => $decimalSeparator, 'thousands' => $thousandsSeparator, 'position' => 'prepend', 'precision' => 2];
        $format = $this->currencyFormat($currency) ?? $fallback;

        $precision = (int) $format['precision'];
        $value = $cents ? $amount / 10 ** $precision : (float) $amount;
        // A value that rounds to zero has no sign: -0.004 is "R$ 0,00".
        $value = round($value, $precision) == 0 ? 0.0 : $value;
        $number = number_format(abs($value), $precision, $format['delimiter'] !== '' ? $format['delimiter'] : '.', $format['thousands']);
        // A no-break space keeps the symbol with the number.
        $text = $format['position'] === 'append' ? $number."\u{00A0}".$format['symbol'] : $format['symbol']."\u{00A0}".$number;

        return ($value < 0 ? '-' : '').$text;
    }

    public function numberFormatter(int $style = \NumberFormatter::DECIMAL, ?int $fractionDigits = null, ?int $maxFractionDigits = null, ?string $currency = null): ?\NumberFormatter
    {
        $formatter = $this->sharedNumberFormatter($style, $fractionDigits, $maxFractionDigits, $currency);

        return $formatter ? clone $formatter : null;
    }

    protected function sharedNumberFormatter(int $style = \NumberFormatter::DECIMAL, ?int $fractionDigits = null, ?int $maxFractionDigits = null, ?string $currency = null): ?\NumberFormatter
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
        if ($formatter = $this->sharedNumberFormatter()) {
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
