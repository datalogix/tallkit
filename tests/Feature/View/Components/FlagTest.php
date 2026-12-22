<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('flag shows a country flag icon, or an image', function () {
    $this->assertSame('', trim(Blade::render('<tk:flag country="xyz" />')));
    $this->assertMatchesRegularExpression('/<img[^>]*src="\/x.png"[^>]*alt="X"/', Blade::render('<tk:flag src="/x.png" alt="X" />'));
});
