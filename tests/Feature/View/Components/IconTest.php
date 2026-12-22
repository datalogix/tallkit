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
