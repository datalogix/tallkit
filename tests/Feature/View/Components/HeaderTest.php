<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('header takes its frame palette as color, with the same frame as variant', function () {
    foreach (['accent', 'inverse', 'blue'] as $value) {
        $html = Blade::render('<tk:header color="'.$value.'">A</tk:header>');

        $this->assertMatchesRegularExpression('/tallkit-(frame|scheme-inverse)/', $html);
        $this->assertSame(Blade::render('<tk:header variant="'.$value.'">A</tk:header>'), $html);
    }

    $this->assertSame(Blade::render('<tk:header variant="subtle">A</tk:header>'), Blade::render('<tk:header variant="subtle" color="unknown">A</tk:header>'));
});

test('header scheme forces the color scheme of its content', function () {
    $this->assertStringContainsString('tallkit-scheme-dark', Blade::render('<tk:header scheme="dark">A</tk:header>'));
    $html = Blade::render('<tk:header variant="accent" scheme="light">A</tk:header>');
    $this->assertStringContainsString('tallkit-frame-accent tallkit-scheme-light', $html);
    $this->assertStringNotContainsString('tallkit-scheme-inverse', $html);
    $this->assertStringContainsString('tallkit-scheme-inverse', Blade::render('<tk:header variant="inverse" scheme="light">A</tk:header>'));
});
