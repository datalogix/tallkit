<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('a rating is a group of radios, one per star', function () {
    $html = Blade::render('<tk:rating name="score" label="Score" value="3" clearable />');

    $this->assertSame(5, substr_count($html, 'type="radio"'));
    $this->assertMatchesRegularExpression('/value="3"[^>]*checked|checked[^>]*value="3"/', $html);
    $this->assertStringContainsString('aria-label="1 of 5"', $html);
    $this->assertStringContainsString('rating(', $html);
    $this->assertStringContainsString('tallkit-color-yellow text-(--tallkit-400)', $html);
    $this->assertSame(5, preg_match_all('/<input[^>]*type="radio"[^>]*required/', Blade::render('<tk:rating name="s" required />')));

    $readonly = Blade::render('<tk:rating :value="3.5" readonly />');
    $this->assertStringContainsString('role="img"', $readonly);
    $this->assertStringContainsString('aria-label="3.5 of 5"', $readonly);
    $this->assertStringNotContainsString('type="radio"', $readonly);
});

test('a rating takes the old input over its value', function () {
    withOldInput(['score' => '4']);

    $html = Blade::render('<tk:rating name="score" value="2" />');

    $this->assertMatchesRegularExpression('/value="4"[^>]*checked/', $html);
    $this->assertDoesNotMatchRegularExpression('/value="2"[^>]*checked/', $html);
});

test('empty stars keep 3:1 against the page', function () {
    foreach (['<tk:rating readonly :value="1" />', '<tk:rating name="r" />'] as $tag) {
        $html = Blade::render($tag);

        $this->assertStringNotContainsString('text-zinc-300', $html);
        $this->assertStringContainsString('text-zinc-500', $html);
    }
});

test('rating clearable takes the string booleans', function () {
    $clearable = fn (string $value) => html_entity_decode(Blade::render('<tk:rating name="score" clearable="'.$value.'" />'));

    $this->assertStringContainsString('"clearable":false', withoutUnicodeEscapes($clearable('false')));
    $this->assertStringContainsString('"clearable":true', withoutUnicodeEscapes($clearable('true')));
});
