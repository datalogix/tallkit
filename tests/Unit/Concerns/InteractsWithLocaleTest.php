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

test('phone parts pick the current country, the longest code, then the main country of a shared one', function () {
    $dials = ['as' => '1', 'gg' => '44', 'gb' => '44', 'pt' => '351', 'us' => '1', 'br' => '55'];
    $mains = ['1' => 'us', '44' => 'gb'];

    $this->assertSame(['us', '2025550123'], TALLKit::phoneParts('+1 202 555 0123', $dials, 'br', $mains));
    $this->assertSame(['gb', '7911123456'], TALLKit::phoneParts('+447911123456', $dials, 'br', $mains));
    $this->assertSame(['gg', '7911123456'], TALLKit::phoneParts('+447911123456', $dials, 'gg', $mains));
    $this->assertSame(['as', '2025550123'], TALLKit::phoneParts('+12025550123', $dials, 'br'));
    $this->assertSame(['pt', '912345678'], TALLKit::phoneParts('+351 912 345 678', $dials, 'br', $mains));
    $this->assertSame(['br', '999'], TALLKit::phoneParts('+999', $dials, 'br', $mains));
    $this->assertSame(['br', '11987654321'], TALLKit::phoneParts('(11) 98765-4321', $dials, 'br', $mains));
    $this->assertSame(['br', ''], TALLKit::phoneParts(null, $dials, 'br', $mains));
    $this->assertNull(TALLKit::phoneCountry('999', $dials, 'br'));
});

test('countries mark the main country of a shared calling code', function () {
    $countries = TALLKit::countries();

    foreach (collect($countries)->groupBy('dial')->filter(fn ($group) => $group->count() > 1) as $dial => $group) {
        $this->assertSame(1, $group->where('main', true)->count(), "+{$dial}");
    }

    $this->assertTrue($countries['us']['main']);
    $this->assertFalse($countries['ca']['main']);
});
