<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('pretty print json decodes its slot and has a single x html', function () {
    $html = Blade::render('<tk:pretty-print-json>{{ $json }}</tk:pretty-print-json>', ['json' => json_encode(['a' => '<b>'])]);

    $this->assertStringNotContainsString('&amp;quot;', $html);
    $this->assertStringNotContainsString('&quot;', $html);
    $this->assertSame(1, substr_count($html, 'x-html='));

    $this->assertSame(1, substr_count(Blade::render('<tk:fetchable :data="[\'a\' => 1]" />'), 'x-html='));
});
