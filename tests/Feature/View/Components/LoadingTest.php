<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

function loadingMasks(string $selector): array
{
    $css = File::get(__DIR__.'/../../../../resources/css/loading.css');

    preg_match('/'.preg_quote($selector, '/').' \{\s*--tallkit-loading-mask: (url\(".*?"\));\s*--tallkit-loading-still: (url\(".*?"\));/', $css, $masks);

    return array_slice($masks, 1);
}

test('loading shows a still frame that pulses under reduced motion', function (?string $variant) {
    $html = Blade::render('<tk:loading :$variant />', ['variant' => $variant]);
    [$mask, $still] = loadingMasks($variant ? "[data-tallkit-loading='{$variant}']" : '[data-tallkit-loading]');

    $this->assertStringContainsString($variant ? "data-tallkit-loading=\"{$variant}\"" : 'data-tallkit-loading="data-tallkit-loading"', $html);
    $this->assertStringNotContainsString('style=', $html);
    $this->assertStringContainsString('motion-reduce:[mask-image:var(--tallkit-loading-still)]', $html);
    $this->assertStringContainsString('motion-reduce:animate-pulse', $html);
    $this->assertStringContainsString('%3Canimate', $mask);
    $this->assertStringNotContainsString('animate', $still);
    $this->assertStringContainsString('%3C/svg%3E', $still);
})->with([null, 'infinity', 'bar', 'dots', 'ring', 'ball']);

test('loading with an unknown variant shows the default spinner', function () {
    $html = Blade::render('<tk:loading variant="spin" />');

    $this->assertStringContainsString('data-tallkit-loading="data-tallkit-loading"', $html);
    $this->assertStringNotContainsString('spin', $html);
});

test('loading ring keeps a visible circle in its still frame', function () {
    $this->assertStringContainsString("r='16'", loadingMasks("[data-tallkit-loading='ring']")[1]);
});
