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

test('locale region is the region of the locale, in lower case', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('br', TALLKit::localeRegion());
    $this->assertSame('us', TALLKit::localeRegion('en-US'));
    $this->assertSame('tw', TALLKit::localeRegion('zh_Hant_TW'));
    $this->assertSame('419', TALLKit::localeRegion('es-419'));
    $this->assertNull(TALLKit::localeRegion('en'));
    $this->assertNull(TALLKit::localeRegion('zh-Hant'));
});

test('result count messages', function () {
    $this->assertSame(['none', 'one', 'other'], array_keys(TALLKit::resultCountMessages()));
    $this->assertSame(':count results available', TALLKit::resultCountMessages()['other']);
});
