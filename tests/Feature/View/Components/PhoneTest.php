<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('a phone field has a country select and a tel input bound through its own model', function () {
    $html = Blade::render('<tk:phone wire:model="phone" label="Phone" country="br" :countries="[\'br\', \'pt\']" />');

    $this->assertStringContainsString('x-modelable="value"', $html);
    $this->assertStringContainsString('wire:model="phone"', $html);
    $this->assertStringContainsString('type="tel"', $html);
    $this->assertSame(2, preg_match_all('/<option\s/', $html));
    $this->assertMatchesRegularExpression('/<option\s+value="br"\s+selected/', $html);
    $this->assertStringContainsString('aria-label="Country"', $html);
    $this->assertMatchesRegularExpression('/<select[^>]*\sdisabled[\s>]/', Blade::render('<tk:phone name="p" readonly />'));
    $this->assertDoesNotMatchRegularExpression('/<select[^>]*\sdisabled[\s>]/', $html);
});
