<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('content as span keeps every wrapper phrasing content', function () {
    $html = Blade::render('<tk:content as="span" title="Ada" description="ada@example.com"><x-slot:icon><b>i</b></x-slot:icon><x-slot:actions>x</x-slot:actions></tk:content>');

    $this->assertDoesNotMatchRegularExpression('/<(div|p|h[1-6])[\s>]/', $html);
    $this->assertStringContainsString('ada@example.com', $html);
    $this->assertMatchesRegularExpression('/<div/', Blade::render('<tk:content title="Ada" />'));
});
