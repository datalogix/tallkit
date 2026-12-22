<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('modal title zero names the dialog', function () {
    $html = Blade::render('<tk:modal name="m" title="0" />');

    $this->assertMatchesRegularExpression('/aria-labelledby="([^"]+)"/', $html);
    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);
});

test('modal with an empty title slot has no dangling reference', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:modal name="m">
            <x-slot:title>
                @if (false)
                    x
                @endif
            </x-slot:title>
            <x-slot:subtitle>
                @if (false)
                    y
                @endif
            </x-slot:subtitle>
            Body
        </tk:modal>
        BLADE);

    $this->assertStringNotContainsString('aria-labelledby', $html);
    $this->assertStringNotContainsString('aria-describedby', $html);
});
