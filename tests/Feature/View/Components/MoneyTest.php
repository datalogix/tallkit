<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('money picks the currency of the locale written with a hyphen or an underscore', function (string $locale, string $symbol) {
    app()->setLocale($locale);

    $this->assertStringContainsString($symbol, Blade::render('<tk:money name="price" />'));
})->with([
    ['pt_BR', 'R$'],
    ['pt-BR', 'R$'],
    ['en-US', '$'],
    ['en_GB', '£'],
    ['ja', '¥'],
]);

test('the currency symbol is isolated for right-to-left pages', function () {
    $this->assertStringContainsString('<bdi>R$</bdi>', Blade::render('<tk:money name="price" currency="BRL" />'));
    $this->assertStringContainsString('<bdi>&lt;b&gt;</bdi>', Blade::render('<tk:money name="price" symbol="<b>" />'));
});

test('the masked field is ignored by Livewire, so each update does not add mask listeners', function () {
    $this->assertMatchesRegularExpression('/<input[^>]*wire:ignore[^>]*x-mask:dynamic/s', Blade::render('<tk:money name="price" />'));
});
