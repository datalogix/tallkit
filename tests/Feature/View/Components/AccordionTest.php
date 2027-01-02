<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('accordion level and region can be turned off', function () {
    $default = Blade::render('<tk:accordion><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');
    $plain = Blade::render('<tk:accordion :level="false" :region="false"><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');

    $this->assertStringContainsString('role="heading"', $default);
    $this->assertStringContainsString('role="region"', $default);
    $this->assertStringNotContainsString('role="heading"', $plain);
    $this->assertStringNotContainsString('role="region"', $plain);
});

test('label zero is rendered', function () {
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:accordion.item label="0">Body</tk:accordion.item>'));
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:tab label="0" />'));
    $this->assertStringContainsString('role="region"', Blade::render('<tk:carousel label="0" :slides="[[\'src\' => \'/a.jpg\']]" />'));
});

test('a nested accordion puts its headings one level below the outer ones', function () {
    $levels = fn (string $html) => preg_match_all('/aria-level="(\d)"/', $html, $m) ? $m[1] : [];
    $tree = fn (string $outer, string $inner) => '<tk:accordion'.$outer.'><tk:accordion.item label="A"><tk:accordion'.$inner.'><tk:accordion.item label="B"><tk:accordion><tk:accordion.item label="C">x</tk:accordion.item></tk:accordion></tk:accordion.item></tk:accordion></tk:accordion.item></tk:accordion>';

    expect($levels(Blade::render($tree('', ''))))->toBe(['2', '3', '4'])
        ->and($levels(Blade::render($tree(' level="5"', ''))))->toBe(['5', '6', '6'])
        ->and($levels(Blade::render($tree('', ' level="2"'))))->toBe(['2', '2', '3'])
        ->and($levels(Blade::render($tree(' :level="false"', ''))))->toBe([]);
});

test('a nested accordion inherits the props of the item that holds it, an unrelated parent gives none', function () {
    $nested = fn (string $inner) => '<tk:accordion size="sm"><tk:accordion.item label="A" reversed level="4"><tk:accordion><tk:accordion.item label="B"'.$inner.'>x</tk:accordion.item></tk:accordion></tk:accordion.item></tk:accordion>';

    expect(Blade::render($nested('')))->toBe(Blade::render($nested(' size="sm" reversed level="5"')))
        ->and(Blade::render($nested('')))->toContain('aria-level="4"')->toContain('aria-level="5"');

    $alone = Blade::render('<tk:accordion><tk:accordion.item label="B">x</tk:accordion.item></tk:accordion>');
    app()->forgetScopedInstances();

    expect(Blade::render('<tk:card size="lg" level="5" reversed><tk:accordion><tk:accordion.item label="B">x</tk:accordion.item></tk:accordion></tk:card>'))->toContain(trim($alone));
});
