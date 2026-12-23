<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('popover panel is focusable by script', function () {
    $this->assertStringContainsString('tabindex="-1"', Blade::render('<tk:popover>Panel</tk:popover>'));
});
