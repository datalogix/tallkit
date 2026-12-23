<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('clearable label zero has no tooltip', function () {
    $this->assertStringNotContainsString('Clear input', Blade::render('<tk:clearable label="0" />'));
});
