<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('color picker input class does not leak', function () {
    $html = Blade::render('<tk:color-picker name="c" input:class="xx-in" />');

    $this->assertStringContainsString('xx-in', $html);
    $this->assertStringNotContainsString('input:class=', $html);
});

test('an aria-label on a button picker names the trigger', function () {
    $html = withoutClasses(Blade::render('<tk:color-picker trigger="button" name="brand" aria-label="Brand &amp; color" />'));

    $this->assertStringNotContainsString('>Brand<', $html);
    $this->assertDoesNotMatchRegularExpression('/type="hidden"[^>]*aria-label/', $html);
    $this->assertMatchesRegularExpression('/<button(?=[^>]*data-tallkit-control)[^>]*aria-label="Brand &amp; color"/', $html);
    $this->assertSame(1, substr_count($html, ' aria-label="Brand &amp; color"'));
});

test('an empty aria-label on a button picker keeps the label from the name', function () {
    $html = withoutClasses(Blade::render('<tk:color-picker trigger="button" name="brand" aria-label="" />'));

    $this->assertStringContainsString('>Brand<', $html);
    $this->assertStringNotContainsString('aria-label=""', $html);
});

test('the color text stays left to right in a right-to-left page', function () {
    $this->assertMatchesRegularExpression('/type="text"\s+dir="ltr"/', Blade::render('<tk:color-picker name="c" />'));
});

test('color picker swatches are marked for the forced colors outline of the picked one', function () {
    $this->assertStringContainsString('data-tallkit-color-picker-swatch', Blade::render('<tk:color-picker name="c" />'));
});

test('the native custom color input has an accessible name', function () {
    $this->assertMatchesRegularExpression('/<input[^>]*type="color"[^>]*aria-label="Custom color"/s', withoutClasses(Blade::render('<tk:color-picker name="c" trigger="button" />')));
});
