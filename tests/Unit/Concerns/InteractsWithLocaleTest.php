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
