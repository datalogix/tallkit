<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('color picker input class does not leak', function () {
    $html = Blade::render('<tk:color-picker name="c" input:class="xx-in" />');

    $this->assertStringContainsString('xx-in', $html);
    $this->assertStringNotContainsString('input:class=', $html);
});
