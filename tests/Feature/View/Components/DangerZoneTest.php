<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('danger zone shows the default delete with a markers only slot', function () {
    $this->assertStringContainsString('Delete', Blade::render('<tk:danger-zone title="Remove">'.MARKERS.'</tk:danger-zone>'));
});
