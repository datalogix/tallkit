<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('a range binds each end to its own key', function () {
    $html = Blade::render('<tk:range wire:model.live="price" label="Price" min="0" />');

    $this->assertStringContainsString('wire:model.live="price.from"', $html);
    $this->assertStringContainsString('wire:model.live="price.to"', $html);
    $this->assertSame(2, substr_count($html, 'min="0"'));
    $this->assertMatchesRegularExpression('/<legend[^>]*>\s*Price\s*<\/legend>/', $html);

    $plain = Blade::render('<tk:range name="age" :value="[\'from\' => 18]" to:max="120" />');
    $this->assertMatchesRegularExpression('/name="age\[from\]"[^>]*value="18"/', $plain);
    $this->assertMatchesRegularExpression('/name="age\[to\]"[^>]*max="120"/', $plain);
    $this->assertStringContainsString('x-data="money(', Blade::render('<tk:range wire:model="price" type="money" />'));
});
