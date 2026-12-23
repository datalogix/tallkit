<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('dropdown button leaves popup aria to the script', function () {
    $html = Blade::render('<tk:dropdown.button :arrow="false" label="Open" />');

    $this->assertStringNotContainsString('aria-haspopup', $html);
    $this->assertStringNotContainsString('<svg', $html);
});
