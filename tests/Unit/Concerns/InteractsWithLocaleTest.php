<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\HtmlString;
use Illuminate\View\Compilers\BladeCompiler;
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

test('locale region is the region of the locale, in lower case', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('br', TALLKit::localeRegion());
    $this->assertSame('us', TALLKit::localeRegion('en-US'));
    $this->assertSame('tw', TALLKit::localeRegion('zh_Hant_TW'));
    $this->assertSame('419', TALLKit::localeRegion('es-419'));
    $this->assertNull(TALLKit::localeRegion('en'));
    $this->assertNull(TALLKit::localeRegion('zh-Hant'));
});

test('relative time says how long ago a date is, in the app locale', function () {
    $this->travelTo('2024-01-05 10:00:00');

    $this->assertSame('just now', TALLKit::relativeTime('2024-01-05 10:00:00'));
    $this->assertSame('5 minutes ago', TALLKit::relativeTime(now()->subMinutes(5)));
    $this->assertSame('2 days from now', TALLKit::relativeTime('2024-01-07 10:00:00'));
    $this->assertNull(TALLKit::relativeTime(null));
    $this->assertNull(TALLKit::relativeTime('not a date'));

    app()->setLocale('pt_BR');

    $this->assertSame('há 5 minutos', TALLKit::relativeTime(now()->subMinutes(5)));
});

test('notification date reads created_at, then data.created_at, else now', function () {
    $this->travelTo('2024-01-05 10:00:00');

    $this->assertSame('2024-01-01', TALLKit::notificationDate(['created_at' => '2024-01-01'])->toDateString());
    $this->assertSame('2024-01-02', TALLKit::notificationDate(['data' => ['created_at' => '2024-01-02']])->toDateString());
    $this->assertSame('2024-01-05 10:00:00', TALLKit::notificationDate([])->toDateTimeString());
    $this->assertSame('2024-01-05 10:00:00', TALLKit::notificationDate(['created_at' => 'soon'])->toDateTimeString());
});

test('js translate translates and fills the placeholders in one pass', function () {
    app('translator')->addLines(['*.Remove :name' => 'Remover :name'], 'en');

    $this->assertSame(
        "((values) => 'Remover :name'.replace(/:([\\w-]+)/g, (match, key) => Object.hasOwn(values, key) && values[key] != null ? String(values[key]) : match))({ 'name': file.name })",
        TALLKit::jsTranslate('Remove :name', ['name' => 'file.name'])->toHtml(),
    );
});

test('result count messages', function () {
    $this->assertSame(['none', 'one', 'other'], array_keys(TALLKit::resultCountMessages()));
    $this->assertSame(':count results available', TALLKit::resultCountMessages()['other']);
});

test('translated keeps a translated text as escaped HTML that translate leaves as is', function () {
    app('translator')->addLines(['*.A & B' => 'TWICE'], 'en');

    $text = TALLKit::translated('A & B');

    $this->assertSame('A &amp; B', $text->toHtml());
    $this->assertSame('A &amp; B', (string) $text);
    // Blade escapes a bound attribute through this method: the object reaches the bag as is.
    $this->assertSame($text, BladeCompiler::sanitizeComponentAttribute($text));
    $this->assertSame($text, TALLKit::translate($text));
    $this->assertSame('A & B', TALLKit::plainText($text));
});

test('to text translates a string once and gives the text of an htmlable', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE', '*.1' => 'One'], 'en');
    $toText = fn (mixed $value) => (fn () => $this->toText($value))->call(app('tallkit'));

    $this->assertSame('B', $toText('A'));
    $this->assertSame('One', $toText(1));
    $this->assertSame("Tom's & co", $toText(TALLKit::translated("Tom's & co")));
    $this->assertSame('A b', $toText(new HtmlString('A <b>b</b>')));
    $this->assertNull($toText(null));
    $this->assertFalse($toText(false));
});

test('untranslated keeps data from being looked up as a key', function () {
    app('translator')->addLines(['*.Guest' => 'Visitante'], 'en');

    $this->assertSame('Guest', TALLKit::plainText(TALLKit::untranslated('Guest')));
    $this->assertSame('5', TALLKit::untranslated(5)->toHtml());
    $this->assertSame('', TALLKit::untranslated(''));
    $this->assertNull(TALLKit::untranslated(null));
});
