<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('footer pads itself without a container', function () {
    $html = Blade::render('<tk:footer>Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer\s'.TALLKit::dataKey('footer').'[\s=>]/', $html);
    $this->assertStringContainsString('p-6 lg:p-8', $html);
    $this->assertStringNotContainsString(TALLKit::dataKey('container'), $html);
    $this->assertStringContainsString('Foot', $html);
});

test('sticky footer wraps its content in a container', function () {
    $html = Blade::render('<tk:footer sticky container container:class="xx-inner">Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer[^>]*class="[^"]*sticky bottom-0/', $html);
    $this->assertMatchesRegularExpression('/<div\s'.TALLKit::dataKey('container').'[^>]*xx-inner[^>]*>\s*Foot/', $html);
});
