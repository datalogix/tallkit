<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('terms drop unsafe urls', function () {
    $html = Blade::render('<tk:terms.acceptance name="terms" terms-of-service="javascript:alert(1)" privacy-policy="/privacy" />');

    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringContainsString('href="/privacy"', $html);
});
