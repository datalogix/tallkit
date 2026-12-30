<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('loading shows a still frame that pulses under reduced motion', function (?string $variant) {
    $html = Blade::render('<tk:loading :$variant />', ['variant' => $variant]);

    preg_match("/--tallkit-loading-mask: (url\\('.*?'\\)); --tallkit-loading-still: (url\\('.*?'\\));/", html_entity_decode($html), $masks);

    $this->assertStringContainsString('motion-reduce:[mask-image:var(--tallkit-loading-still)]', $html);
    $this->assertStringContainsString('motion-reduce:animate-pulse', $html);
    $this->assertStringContainsString('%3Canimate', $masks[1]);
    $this->assertStringNotContainsString('animate', $masks[2]);
    $this->assertStringContainsString('%3C/svg%3E', $masks[2]);
})->with([null, 'infinity', 'bar', 'dots', 'ring', 'ball']);

test('loading ring keeps a visible circle in its still frame', function () {
    $html = html_entity_decode(Blade::render('<tk:loading variant="ring" />'));

    $this->assertMatchesRegularExpression("/--tallkit-loading-still: url\([^;]*r=\\\\'16\\\\'/", $html);
});
