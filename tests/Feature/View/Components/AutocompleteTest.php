<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('autocomplete list is named by the label', function () {
    $html = Blade::render('<tk:autocomplete name="city" label="City" :options="[\'Rio\', \'Recife\']" />');

    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);

    $this->assertNotEmpty($match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);
});

test('option labels are escaped', function () {
    $html = Blade::render('<tk:autocomplete name="x" :options="[\'<img src=x onerror=alert(1)>\']" />');

    $this->assertStringNotContainsString('<img src=x', $html);
});
