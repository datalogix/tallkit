<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('time picker without dropdown has no listbox', function () {
    $html = Blade::render('<tk:time-picker name="t" :dropdown="false" />');

    $this->assertStringNotContainsString('role="listbox"', $html);
    $this->assertStringNotContainsString('aria-haspopup', $html);
});
