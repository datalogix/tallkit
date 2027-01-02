<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('copyable keeps its name with a markers only slot', function () {
    $html = Blade::render('<tk:copyable value="x">'.MARKERS.'</tk:copyable>');

    $this->assertStringContainsString('x-bind:aria-label', $html);
    $this->assertStringContainsString('aria-label="Copy"', $html);
});
