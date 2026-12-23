<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('text clamp cuts the text to its lines and adds a button that shows the rest', function () {
    $html = Blade::render('<tk:text clamp="8" class="whitespace-pre-line" more:label="Read on" more:class="read-on">Long text</tk:text>');

    $this->assertMatchesRegularExpression('/<div x-data="textClamp">\s*<p\s+class="[^"]*\bline-clamp-8\b[^"]*whitespace-pre-line/', $html);
    $this->assertMatchesRegularExpression('/id="(tallkit-text-\d+)" x-ref="text" x-bind:class="\{ &#039;line-clamp-8&#039;: ! expanded \}" x-on:focusin="expand" wire:ignore\.self/', $html);
    preg_match('/<p[^>]*\sid="([^"]+)"/', $html, $id);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*\bread-on"[^>]*x-show="long"[^>]*aria-expanded="false" aria-controls="'.$id[1].'"/', $html);
    $this->assertStringContainsString('x-text="expanded ? \'Show less\' : \'Read on\'">Read on</span>', $html);
    $this->assertStringNotContainsString('more:', $html);

    $this->assertStringNotContainsString('x-data', Blade::render('<tk:text clamp="11">Short</tk:text>'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:text>Short</tk:text>'));
    $this->assertSame('', trim(Blade::render('<tk:text clamp="3"></tk:text>')));

    $label = Blade::render('<tk:text clamp="2" :label="$text" />', ['text' => "One\nTwo\nThree"]);

    $this->assertStringContainsString('x-data="textClamp"', $label);
    $this->assertStringContainsString('One<br />', $label);
});

test('text takes the accent and inverse palettes as color', function () {
    $this->assertStringContainsString('tallkit-color-accent text-(--tallkit-text)', Blade::render('<tk:text color="accent">Hi</tk:text>'));
    $this->assertStringContainsString('tallkit-color-inverse text-(--tallkit-text)', Blade::render('<tk:text color="inverse">Hi</tk:text>'));
    $this->assertStringContainsString('text-[var(--color-accent-content)]', Blade::render('<tk:text variant="accent">Hi</tk:text>'));
});
