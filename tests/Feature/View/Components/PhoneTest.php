<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('a phone field has a country select and a tel input bound through its own model', function () {
    $html = Blade::render('<tk:phone wire:model="phone" label="Phone" country="br" :countries="[\'br\', \'pt\']" />');

    $this->assertStringContainsString('x-modelable="value"', $html);
    $this->assertStringNotContainsString('wire:model', $html);
    $this->assertStringContainsString('\u0022model\u0022:\u0022phone\u0022', $html);
    $this->assertStringContainsString('type="tel"', $html);
    $this->assertSame(2, preg_match_all('/<option\s/', $html));
    $this->assertMatchesRegularExpression('/<option\s+value="br"\s+selected/', $html);
    $this->assertStringContainsString('aria-label="Country"', $html);
    $this->assertMatchesRegularExpression('/<select[^>]*\sdisabled[\s>]/', Blade::render('<tk:phone name="p" readonly />'));
    $this->assertDoesNotMatchRegularExpression('/<select[^>]*\sdisabled[\s>]/', $html);
});

test('a phone field starts on the country of the locale, else the US', function () {
    $country = fn () => str(Blade::render('<tk:phone name="phone" />'))->match('/\\\\u0022country\\\\u0022:\\\\u0022(\w+)\\\\u0022/')->toString();

    app()->setLocale('pt_BR');
    $this->assertSame('br', $country());

    app()->setLocale('en');
    $this->assertSame('us', $country());
});

test('a phone field renders the country and the local number of its value', function () {
    $html = Blade::render('<tk:phone name="phone" value="+447911123456" country="br" />');

    $this->assertMatchesRegularExpression('/<option\s+value="gb"\s+selected/', $html);
    $this->assertMatchesRegularExpression('/type="tel"[^>]*value="7911123456"/', withoutClasses($html));
    $this->assertStringContainsString('+44</span>', $html);
    $this->assertMatchesRegularExpression('/<option\s+value="us"\s+selected/', Blade::render('<tk:phone name="phone" value="+12025550123" country="br" />'));
    $this->assertMatchesRegularExpression('/<option\s+value="ru"\s+selected/', Blade::render('<tk:phone name="phone" value="+74951234567" country="br" />'));
});

test('a phone field takes the old input over its value', function () {
    withOldInput(['phone' => '+351912345678']);

    $html = withoutClasses(Blade::render('<tk:phone name="phone" value="+5511987654321" />'));

    $this->assertMatchesRegularExpression('/<option\s+value="pt"\s+selected/', $html);
    $this->assertMatchesRegularExpression('/type="tel"[^>]*value="912345678"/', $html);
    $this->assertStringContainsString('\u0022value\u0022:\u0022+351912345678\u0022', $html);
    $this->assertStringNotContainsString('5511987654321', $html);
});

test('a phone field leaves out the locale tel mask, which would cut other countries numbers', function () {
    app()->setLocale('pt_BR');

    $this->assertStringNotContainsString('x-mask', Blade::render('<tk:phone name="phone" />'));
    $this->assertStringNotContainsString('x-mask', Blade::render('<tk:phone name="phone" country="at" />'));
    $this->assertStringContainsString('x-mask="999 999 9999"', Blade::render('<tk:phone name="phone" mask="999 999 9999" />'));
});

test('a phone field starts on the configured country without a country prop', function () {
    config(['tallkit.phone.country' => 'PT']);
    app()->setLocale('pt_BR');

    $this->assertMatchesRegularExpression('/<option\s+value="pt"\s+selected/', Blade::render('<tk:phone name="phone" />'));
    $this->assertMatchesRegularExpression('/<option\s+value="br"\s+selected/', Blade::render('<tk:phone name="phone" country="br" />'));
});

test('a phone field hands its wire:model modifiers to the script and keeps x-model on its root', function () {
    $this->assertStringContainsString('\u0022modifiers\u0022:\u0022.live.blur\u0022', Blade::render('<tk:phone wire:model.live.blur="phone" />'));
    $this->assertMatchesRegularExpression('/<div\s+x-model="tel"/', Blade::render('<tk:phone x-model="tel" />'));
});

test('a phone field writes each country option on one line', function () {
    $html = Blade::render('<tk:phone name="phone" country="br" />');

    $this->assertMatchesRegularExpression('/<option value="br" selected>\S+ Brazil \(\+55\)<\/option><option /u', $html);
    $this->assertLessThan(30000, strlen($html));
});

test('the country select, drawn invisible over its label, outlines the label when focused', function () {
    $this->assertStringContainsString('has-[select:focus-visible]:tallkit-focus-outline', Blade::render('<tk:phone name="phone" />'));
});

test('the number box asks for the full number autofill, the only phone token valid on a tel input', function () {
    $html = withoutClasses(Blade::render('<tk:phone name="phone" />'));

    $this->assertMatchesRegularExpression('/type="tel"[^>]*autocomplete="tel"|autocomplete="tel"[^>]*type="tel"/s', $html);
    $this->assertStringNotContainsString('tel-national', $html);
});
