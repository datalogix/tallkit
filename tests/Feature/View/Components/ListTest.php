<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('list renders nothing with a markers only slot', function () {
    $this->assertStringNotContainsString('<ul', Blade::render('<tk:list>'.MARKERS.'</tk:list>'));
});

test('list size reaches the item texts', function () {
    $html = Blade::render('<tk:list size="sm" :items="[\'a\']" />');

    $this->assertStringNotContainsString(' size="sm"', $html);
    $this->assertStringContainsString('text-xs', $html);
    $this->assertStringNotContainsString(' size="sm"', Blade::render('<tk:content size="sm" title="T" :description="[\'a\']" />'));
});
