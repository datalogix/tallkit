<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('has intl tells whether the extension is loaded', function () {
    $this->assertSame(extension_loaded('intl'), TALLKit::hasIntl());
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

test('number formatter is shared by the calls that ask for the same one', function () {
    app()->setLocale('pt_BR');
    $formatter = TALLKit::numberFormatter();

    $this->assertSame($formatter, TALLKit::numberFormatter());
    $this->assertNotSame($formatter, TALLKit::numberFormatter(maxFractionDigits: 2));

    config(['tallkit.number.decimal_separator' => '#']);

    $this->assertNotSame($formatter, TALLKit::numberFormatter());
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
