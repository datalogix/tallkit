<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('skeleton is hidden from screen readers and animates', function () {
    $html = Blade::render('<tk:skeleton animate="shimmer" />');

    $this->assertMatchesRegularExpression('/<div\s+aria-hidden="true"/', $html);
    $this->assertStringContainsString('before:animate-[tallkit-shimmer_2s_infinite]', $html);
    $this->assertStringNotContainsString('animate-pulse', $html);
});

test('skeleton group announces loading and passes its animation to the shapes', function () {
    $html = Blade::render('<tk:skeleton.group animate="pulse"><tk:skeleton.line /><tk:skeleton.circle /><tk:skeleton.box /></tk:skeleton.group>');

    $this->assertMatchesRegularExpression('/<div\s+role="status"[^>]*>\s*<span class="sr-only">Loading...<\/span>/', $html);
    $this->assertSame(3, substr_count($html, 'aria-hidden="true"'));
    $this->assertSame(3, substr_count($html, 'animate-pulse'));
});

test('skeleton shapes size themselves', function () {
    $this->assertStringContainsString('[:where(&)]:h-3', Blade::render('<tk:skeleton.line />'));
    $this->assertStringContainsString('[:where(&)]:rounded-full', Blade::render('<tk:skeleton.circle />'));
    $this->assertStringContainsString('[:where(&)]:size-9', Blade::render('<tk:skeleton.box size="md" />'));
});

test('skeleton box without a size fills its container, so a height class alone sizes it', function () {
    $html = Blade::render('<tk:skeleton.box class="h-48" />');

    $this->assertStringNotContainsString('size-', $html);
    $this->assertStringContainsString('[:where(&)]:w-full', $html);
    $this->assertStringContainsString('h-48', $html);
    $this->assertStringContainsString('[:where(&)]:h-9', Blade::render('<tk:skeleton.box />'));
    $this->assertStringContainsString('[:where(&)]:size-10', Blade::render('<tk:skeleton.box size="lg" />'));
});
