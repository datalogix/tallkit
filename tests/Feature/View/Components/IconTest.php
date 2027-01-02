<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('decorative and labelled icons', function () {
    $decorative = Blade::render('<tk:icon name="check" />');
    $labelled = Blade::render('<tk:icon name="check" tooltip="Done" />');

    $this->assertStringContainsString('aria-hidden="true"', $decorative);
    $this->assertStringNotContainsString('aria-hidden="true"', $labelled);
    $this->assertStringContainsString('role="img"', $labelled);
});

test('an svg given as a prop is rendered with its ids as written', function () {
    $html = Blade::render('<tk:icon :svg="$svg" />', ['svg' => '<svg viewBox="0 0 1 1"><mask id="m"/><g mask="url(#m)"/></svg>']);

    $this->assertStringContainsString('id="m"', $html);
    $this->assertStringContainsString('url(#m)', $html);
});
