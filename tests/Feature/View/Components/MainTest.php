<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('main uses a custom id', function () {
    $this->assertStringContainsString('id="main-content"', Blade::render('<tk:main>Body</tk:main>'));
    $this->assertStringContainsString('id="content"', Blade::render('<tk:main id="content">Body</tk:main>'));
});
