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
