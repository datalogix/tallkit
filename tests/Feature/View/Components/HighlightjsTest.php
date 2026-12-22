<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('highlightjs code gets the theme class', function () {
    $html = Blade::render('<tk:highlightjs class="rounded" code="x" />');

    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\bhljs\\b[^"]*"/', $html);
    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\brounded\\b/', $html);
});
