<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('locale follows the app locale', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('pt_BR', TALLKit::locale());
});

test('resolve locale uses dashes', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('pt-BR', TALLKit::resolveLocale());
    $this->assertSame('en-US', TALLKit::resolveLocale('en_US'));
    $this->assertSame('pt-BR', TALLKit::resolveLocale(''));
});

test('locale first day', function () {
    app()->setLocale('en_US');

    $this->assertSame(0, TALLKit::localeFirstDayOfWeek());
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('pt_PT'));
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('de'));
    $this->assertSame(6, TALLKit::localeFirstDayOfWeek('ar_EG'));
});

test('locale first day defaults to monday when unknown', function () {
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('zz_unknown'));
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('gsw'));
});

test('locale first day is sunday for languages carbon leaves without one', function () {
    $this->assertSame(0, TALLKit::localeFirstDayOfWeek('ja'));
    $this->assertSame(0, TALLKit::localeFirstDayOfWeek('ko-KR'));
    $this->assertSame(0, TALLKit::localeFirstDayOfWeek('he_IL'));
});

test('translate keeps a text that names a translation file', function () {
    app('translator')->addLines(['*.Save' => 'Salvar'], 'en');

    $this->assertSame('Salvar', TALLKit::translate('Save'));
    $this->assertSame('Pagination', TALLKit::translate('Pagination'));
    $this->assertSame('validation', TALLKit::translate('validation'));
    $this->assertNull(TALLKit::translate(null));
    $this->assertSame('', TALLKit::translate(''));
});

test('parse date reads a date or a string, and gives null for anything else', function () {
    $date = new \DateTimeImmutable('2024-01-05 10:00:00');

    $this->assertSame('2024-01-05 10:00:00', TALLKit::parseDate($date)->format('Y-m-d H:i:s'));
    $this->assertSame('2024-01-05 10:00:00', TALLKit::parseDate('2024-01-05 10:00:00')->format('Y-m-d H:i:s'));
    $this->assertNull(TALLKit::parseDate(null));
    $this->assertNull(TALLKit::parseDate('  '));
    $this->assertNull(TALLKit::parseDate(true));
    $this->assertNull(TALLKit::parseDate(false));
    $this->assertNull(TALLKit::parseDate('not a date'));
});
