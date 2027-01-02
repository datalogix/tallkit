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

test('modal confirm danger variant asks about a deletion with a red confirm, delete kept as its alias', function () {
    $danger = Blade::render('<tk:modal.confirm name="d" variant="danger" />');
    $this->assertStringContainsString('Do you really want to delete this record?', $danger);
    $this->assertStringContainsString('This action is permanent', $danger);
    $this->assertStringContainsString('tallkit-color-red', $danger);

    $delete = Blade::render('<tk:modal.confirm name="d" variant="delete" />');
    $this->assertSame(preg_replace('/tallkit-[a-z-]*\d+/', 'ID', $danger), preg_replace('/tallkit-[a-z-]*\d+/', 'ID', $delete));

    $default = Blade::render('<tk:modal.confirm name="d" />');
    $this->assertStringContainsString('Are you sure?', $default);
    $this->assertStringNotContainsString('tallkit-color-red', $default);
});

test('a default modal never gets wider than the viewport', function () {
    $html = Blade::render('<tk:modal name="m">Body</tk:modal>');

    $this->assertStringContainsString('[:where(&)]:min-w-[min(20rem,100%)]', $html);
    $this->assertStringNotContainsString('min-w-xs', $html);
});
