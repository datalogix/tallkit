<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('has intl tells whether the extension is loaded', function () {
    $this->assertSame(extension_loaded('intl'), TALLKit::hasIntl());
});

test('to milliseconds reads a duration as the script does', function (mixed $value, int|float|null $expected) {
    $this->assertSame($expected, TALLKit::toMilliseconds($value, null));
})->with([
    [300, 300],
    [1.5, 1.5],
    ['500', 500],
    ['500ms', 500],
    ['5s', 5000],
    [' 1.5 s ', 1500],
    ['2S', 2000],
    ['.5s', 500],
    ['10m', 10],
    ['-5s', 0],
    ['soon', null],
    ['', null],
    [null, null],
    [true, null],
    [[], null],
]);

test('to milliseconds falls back without a number', function () {
    $this->assertSame(0, TALLKit::toMilliseconds(null));
    $this->assertSame(5000, TALLKit::toMilliseconds('soon', 5000));
    $this->assertSame(5000, TALLKit::toMilliseconds(INF, 5000));
});

test('format number writes the number as the locale does', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('1.234', TALLKit::formatNumber(1234));
    $this->assertSame('1.234,57', TALLKit::formatNumber(1234.567, 2));
    $this->assertSame('1.234,5', TALLKit::formatNumber(1234.5, 2));
    $this->assertSame('3', TALLKit::formatNumber(2.5));
    $this->assertSame('0', TALLKit::formatNumber(-0.001, 2));

    app()->setLocale('en');

    $this->assertSame('1,234.5', TALLKit::formatNumber(1234.5, 1));
});

test('format number takes the configured separators over the locale', function () {
    app()->setLocale('pt_BR');
    config(['tallkit.number.decimal_separator' => '|', 'tallkit.number.thousands_separator' => ' ']);

    $this->assertSame('1 234|5', TALLKit::formatNumber(1234.5, 2));
    $this->assertSame(['|', ' '], TALLKit::numberSeparators());
});

test('number separators are the locale ones without configuration', function () {
    app()->setLocale('pt_BR');

    $this->assertSame([',', '.'], TALLKit::numberSeparators());
});

test('number formatter is a copy the caller may change', function () {
    app()->setLocale('pt_BR');
    $formatter = TALLKit::numberFormatter();

    $this->assertNotSame($formatter, TALLKit::numberFormatter());

    $formatter->setSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL, '#');

    $this->assertSame([',', '.'], TALLKit::numberSeparators());
    $this->assertSame('1.234,5', TALLKit::formatNumber(1234.5, 2));
    $this->assertSame(',', TALLKit::numberFormatter()->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL));
});

test('the formatters are shared by the calls that ask for the same one', function () {
    app()->setLocale('pt_BR');
    $formatter = (fn () => $this->sharedNumberFormatter())->call(app('tallkit'));

    $this->assertSame($formatter, (fn () => $this->sharedNumberFormatter())->call(app('tallkit')));
    $this->assertNotSame($formatter, (fn () => $this->sharedNumberFormatter(maxFractionDigits: 2))->call(app('tallkit')));

    config(['tallkit.number.decimal_separator' => '#']);

    $this->assertNotSame($formatter, (fn () => $this->sharedNumberFormatter())->call(app('tallkit')));
});

test('number formatter takes the digits and the currency', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('1.234,50', TALLKit::numberFormatter(fractionDigits: 2)->format(1234.5));
    $this->assertMatchesRegularExpression('/^R\$\s1\.234,50$/u', TALLKit::numberFormatter(\NumberFormatter::CURRENCY, currency: 'BRL')->format(1234.5));
});

test('format file size in units of 1024', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('0 B', TALLKit::formatFileSize(-5));
    $this->assertSame('512 B', TALLKit::formatFileSize(512));
    $this->assertSame('1,5 KB', TALLKit::formatFileSize(1536));
    $this->assertSame('2 KB', TALLKit::formatFileSize(2048));
    $this->assertSame('15 MB', TALLKit::formatFileSize(15 * 1024 * 1024));
    $this->assertSame('15,3 MB', TALLKit::formatFileSize(16_000_000));
    $this->assertSame('1 MB', TALLKit::formatFileSize(1_048_575));
    $this->assertSame('1,46 KB', TALLKit::formatFileSize(1500, 2));
    $this->assertSame('2.048 TB', TALLKit::formatFileSize(2048 * 1024 ** 4));
});

test('without intl numbers take the configured separators or the plain ones', function () {
    TALLKit::partialMock()->shouldReceive('hasIntl')->andReturn(false);

    $this->assertNull(TALLKit::numberFormatter());
    $this->assertSame(['.', ','], TALLKit::numberSeparators());
    $this->assertSame('1,234.5', TALLKit::formatNumber(1234.5, 2));
    $this->assertSame('-1,234', TALLKit::formatNumber(-1234.4));

    config(['tallkit.number.decimal_separator' => ',', 'tallkit.number.thousands_separator' => '.']);

    $this->assertSame([',', '.'], TALLKit::numberSeparators());
    $this->assertSame('1.234,57', TALLKit::formatNumber(1234.567, 2));
    $this->assertSame('15,3 MB', TALLKit::formatFileSize(16_000_000));
});

test('format elapsed as hours, minutes and seconds', function () {
    $this->assertSame('00:00:00', TALLKit::formatElapsed(-5));
    $this->assertSame('00:00:59', TALLKit::formatElapsed(59.9));
    $this->assertSame('01:23:45', TALLKit::formatElapsed(5025));
    $this->assertSame('26:00:01', TALLKit::formatElapsed(93601));
});

test('currency format reads the shared table, with the currency of the locale by default', function () {
    app()->setLocale('pt_BR');
    $this->assertSame(['code' => 'BRL', 'symbol' => 'R$', 'delimiter' => ',', 'thousands' => '.', 'position' => 'prepend', 'placeholder' => '0,00', 'precision' => 2], TALLKit::currencyFormat());
    $this->assertSame('USD', TALLKit::currencyFormat('usd')['code']);
    $this->assertNull(TALLKit::currencyFormat('CHF'));

    app()->setLocale('pt_PT');
    $this->assertSame('EUR', TALLKit::currencyFormat()['code']);

    app()->setLocale('en_AU');
    $this->assertSame('USD', TALLKit::currencyFormat()['code']);

    app()->setLocale('de');
    $this->assertSame('EUR', TALLKit::currencyFormat()['code']);
});

test('format money writes an amount as tk:money does', function () {
    app()->setLocale('pt_BR');
    $nbsp = "\u{00A0}";

    $this->assertSame("R\${$nbsp}1.234,56", TALLKit::formatMoney(1234.56));
    $this->assertSame("R\${$nbsp}1.234,56", TALLKit::formatMoney(123456, cents: true));
    $this->assertSame("R\${$nbsp}1.234,56", TALLKit::formatMoney('1234.555'));
    $this->assertSame("-R\${$nbsp}10,00", TALLKit::formatMoney(-10));
    $this->assertSame("R\${$nbsp}0,00", TALLKit::formatMoney(-0.004));
    $this->assertSame("\${$nbsp}1,234.50", TALLKit::formatMoney(1234.5, 'USD'));
    $this->assertSame("¥{$nbsp}1,235", TALLKit::formatMoney(1234.5, 'JPY'));
    $this->assertSame("¥{$nbsp}1,234", TALLKit::formatMoney(1234, 'JPY', cents: true));
    $this->assertSame("CHF{$nbsp}1.234,50", TALLKit::formatMoney(1234.5, 'chf'));
    $this->assertSame('', TALLKit::formatMoney(null));
    $this->assertSame('', TALLKit::formatMoney('abc'));
});

test('format money takes the numbers is_numeric() takes, as the script does', function () {
    app()->setLocale('pt_BR');
    $nbsp = "\u{00A0}";

    $this->assertSame("R\${$nbsp}1.000,00", TALLKit::formatMoney('1e3'));
    $this->assertSame("R\${$nbsp}5,00", TALLKit::formatMoney('+5'));
    $this->assertSame("R\${$nbsp}0,50", TALLKit::formatMoney(' .5 '));
    $this->assertSame("R\${$nbsp}1.000.000.000.000.000.000.000,00", TALLKit::formatMoney(1e21));
    $this->assertSame("R\${$nbsp}10,00", TALLKit::formatMoney('1e3', cents: true));
    $this->assertSame('', TALLKit::formatMoney(true));
    $this->assertSame('', TALLKit::formatMoney(INF));
    $this->assertSame('', TALLKit::formatMoney('1e400'));
    $this->assertSame('', TALLKit::formatMoney('0x10'));
});
