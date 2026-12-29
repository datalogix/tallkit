<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('aside variants take the frame background, the neutral ones keeping the border', function () {
    $aside = fn (string $html) => preg_match('/<aside[^>]*>/', $html, $m) ? $m[0] : '';

    $default = $aside(Blade::render('<tk:aside>A</tk:aside>'));
    $this->assertStringContainsString('border-l', $default);
    $this->assertStringContainsString('border-zinc-300', $default);
    $this->assertStringNotContainsString('bg-', $default);
    $this->assertSame($default, $aside(Blade::render('<tk:aside variant="other">A</tk:aside>')));

    $subtle = $aside(Blade::render('<tk:aside variant="subtle">A</tk:aside>'));
    $this->assertStringContainsString('bg-white dark:bg-zinc-900', $subtle);
    $this->assertStringContainsString('border-zinc-300', $subtle);
    $this->assertStringContainsString('bg-zinc-200', $aside(Blade::render('<tk:aside variant="strong">A</tk:aside>')));

    foreach (['inverse' => 'bg-zinc-800', 'accent' => 'bg-[var(--color-accent)]', 'blue' => 'tallkit-color-blue', 'ghost' => 'bg-transparent'] as $variant => $class) {
        $html = $aside(Blade::render('<tk:aside :$variant>A</tk:aside>', ['variant' => $variant]));
        $this->assertStringContainsString($class, $html);
        $this->assertStringNotContainsString('border-l', $html);
        $this->assertStringNotContainsString('variant=', $html);
    }

    $this->assertStringContainsString('tallkit-scheme-inverse', $aside(Blade::render('<tk:aside variant="inverse">A</tk:aside>')));
    $none = $aside(Blade::render('<tk:aside variant="none">A</tk:aside>'));
    $this->assertStringNotContainsString('bg-', $none);
    $this->assertStringNotContainsString('border-l', $none);
});

test('aside takes its frame palette as color, with the same frame as variant', function () {
    foreach (['accent', 'inverse', 'blue'] as $value) {
        $this->assertSame(
            Blade::render('<tk:aside variant="'.$value.'">A</tk:aside>'),
            Blade::render('<tk:aside color="'.$value.'">A</tk:aside>'),
        );
    }

    $this->assertSame(Blade::render('<tk:aside variant="blue">A</tk:aside>'), Blade::render('<tk:aside variant="subtle" color="blue">A</tk:aside>'));
    $this->assertSame(Blade::render('<tk:aside variant="subtle">A</tk:aside>'), Blade::render('<tk:aside variant="subtle" color="unknown">A</tk:aside>'));
});

test('aside scheme forces the color scheme of its content, whatever the variant', function () {
    foreach ([null, 'subtle', 'accent'] as $variant) {
        $this->assertSame(1, substr_count(Blade::render('<tk:aside :$variant scheme="light">A</tk:aside>', ['variant' => $variant]), 'tallkit-scheme-light'), (string) $variant);
    }
});
