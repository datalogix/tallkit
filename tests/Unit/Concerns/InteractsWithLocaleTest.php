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
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('en_GB'));
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('de'));
    $this->assertSame(6, TALLKit::localeFirstDayOfWeek('ar_EG'));
});

test('locale first day defaults to monday when unknown', function () {
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('zz_unknown'));
    $this->assertSame(1, TALLKit::localeFirstDayOfWeek('gsw'));
});

test('locale first day of a language is the one of its likely region', function () {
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
    $this->assertNull(TALLKit::localeRegion('en-u-ca-gregory'));
    $this->assertSame('us', TALLKit::localeRegion('en-US-u-ca-gregory'));
    $this->assertNull(TALLKit::localeRegion('zh-Hant'));
});

test('result count messages', function () {
    $this->assertSame(['none', 'one', 'other'], array_keys(TALLKit::resultCountMessages()));
    $this->assertSame(':count results available', TALLKit::resultCountMessages()['other']);
});

test('intl locale is the first of the locale, the fallback locale and english that ICU takes', function () {
    config(['app.fallback_locale' => 'pt_BR']);

    $this->assertSame('de_DE', TALLKit::intlLocale('de-de'));
    $this->assertSame('en_GB', TALLKit::intlLocale('en-gb'));
    $this->assertSame('pt_BR', TALLKit::intlLocale('jp'));

    config(['app.fallback_locale' => 'C']);

    $this->assertSame('en', TALLKit::intlLocale('xx'));

    TALLKit::partialMock()->shouldReceive('hasIntl')->andReturn(false);

    $this->assertNull(TALLKit::intlLocale('de'));
});

test('intl locale rejects what ICU before PHP 8.4 builds from the root locale without an error', function () {
    $isIcuLocale = fn (string $locale, string|false $valid) => (fn () => $this->isIcuLocale($locale, $valid))->call(app('tallkit'));

    $this->assertFalse($isIcuLocale('jp', 'root'));
    $this->assertFalse($isIcuLocale('jp', ''));
    $this->assertFalse($isIcuLocale('jp', false));
    $this->assertFalse($isIcuLocale('jp', 'jp'));
    $this->assertFalse($isIcuLocale('C', 'c'));
    $this->assertFalse($isIcuLocale('cn', 'cn'));
    $this->assertTrue($isIcuLocale('pt_BR', 'pt_BR'));
    $this->assertTrue($isIcuLocale('en_US_POSIX', 'en_US_POSIX'));
    $this->assertTrue($isIcuLocale('sr_Latn', 'sr'));
});

test('long date formatter is null when intl or the formatter fails', function () {
    $this->assertSame('December 1, 2026', TALLKit::longDateFormatter('UTC', 'en')?->format(1796083200));
    $this->assertNull(TALLKit::longDateFormatter('Nope/Zone', 'en'));

    ini_set('intl.use_exceptions', '1');

    try {
        $this->assertNull(TALLKit::longDateFormatter('Nope/Zone', 'en'));
    } finally {
        ini_set('intl.use_exceptions', '0');
    }

    TALLKit::partialMock()->shouldReceive('hasIntl')->andReturn(false);

    $this->assertNull(TALLKit::longDateFormatter('UTC', 'en'));
});

test('date locale is the first of the locale, the fallback locale and english that carbon translates', function () {
    config(['app.fallback_locale' => 'pt_BR']);

    $this->assertSame('de_AT', TALLKit::dateLocale('de_AT'));
    $this->assertSame('pt_BR', TALLKit::dateLocale('jp'));

    config(['app.fallback_locale' => 'xx']);

    $this->assertSame('en', TALLKit::dateLocale('C'));

    app()->setLocale('pt_BR');

    $this->assertSame('pt_BR', TALLKit::dateLocale());
});

test('locale first day matches the shared fixture the script is tested with', function () {
    $fixture = json_decode((string) file_get_contents(__DIR__.'/../../fixtures/first-day-of-week.json'), true);

    foreach ($fixture as $locale => $day) {
        $this->assertSame($day, TALLKit::localeFirstDayOfWeek($locale), $locale);
    }
});

test('resolve locale writes the case the script writes', function () {
    $this->assertSame('en-GB', TALLKit::resolveLocale('en-gb'));
    $this->assertSame('en-US', TALLKit::resolveLocale('EN_us'));
    $this->assertSame('zh-Hant-TW', TALLKit::resolveLocale('zh_hant_tw'));
    $this->assertSame('es-419', TALLKit::resolveLocale('ES-419'));
    $this->assertSame('en-US-u-ca-gregory', TALLKit::resolveLocale('en-us-u-CA-gregory'));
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
