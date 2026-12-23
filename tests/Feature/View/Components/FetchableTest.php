<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('fetchable falls back to the json view with a markers only slot', function () {
    $this->assertStringContainsString('<pre', Blade::render('<tk:fetchable url="/x">'.MARKERS.'</tk:fetchable>'));
});
