<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('section content zero is rendered', function () {
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:section title="T" content="0" />'));
});

test('a space class of the app replaces the spacing of the card and section body', function () {
    $content = fn (string $html) => preg_match('/<div[^>]*data-tallkit-section-content[^>]*class="([^"]*)"/', $html, $m) ? $m[1] : '';
    $section = fn (string $html) => preg_match('/<section[^>]*?class="([^"]*)"/', $html, $m) ? $m[1] : '';

    foreach (['card', 'section'] as $tag) {
        $classes = explode(' ', $content(Blade::render("<tk:{$tag} title=\"T\"><div>A</div><div>B</div></tk:{$tag}>")));

        $this->assertContains('space-y-6', $classes);
        $this->assertEmpty(preg_grep('/where/', $classes));

        $classes = explode(' ', $content(Blade::render("<tk:{$tag} title=\"T\" content:class=\"space-y-2\"><div>A</div><div>B</div></tk:{$tag}>")));

        $this->assertContains('space-y-2', $classes);
        $this->assertCount(1, preg_grep('/space-y/', $classes));
    }

    $classes = explode(' ', $section(Blade::render('<tk:section title="T" class="space-y-2"><div>A</div></tk:section>')));

    $this->assertContains('space-y-2', $classes);
    $this->assertCount(1, preg_grep('/space-y/', $classes));
});
