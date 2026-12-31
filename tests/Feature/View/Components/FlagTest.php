<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('flag shows a country flag icon, or an image', function () {
    $this->assertSame('', trim(Blade::render('<tk:flag country="xyz" />')));
    $this->assertMatchesRegularExpression('/<img[^>]*src="\/x.png"[^>]*alt="X"/', Blade::render('<tk:flag src="/x.png" alt="X" />'));
});

test('the same flag twice on a page has its own mask ids each time', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><mask id="SVGabc"><circle r="256" fill="#fff"/></mask><g mask="url(#SVGabc)"><use href="#SVGabc" xlink:href="#SVGabc"/></g></svg>';
    app('tallkit')->state('icons')['circle-flags:br'] = $svg;

    $html = Blade::render('<tk:flag country="br" circle /><tk:flag country="br" circle />');

    preg_match_all('/\sid="([^"]+)"/', $html, $ids);
    preg_match_all('/url\(#([^)]+)\)/', $html, $urls);
    preg_match_all('/href="#([^"]+)"/', $html, $hrefs);

    $this->assertCount(2, $ids[1]);
    $this->assertCount(2, array_unique($ids[1]));
    $this->assertSame($ids[1], $urls[1]);
    $this->assertSame([$ids[1][0], $ids[1][0], $ids[1][1], $ids[1][1]], $hrefs[1]);
    $this->assertStringStartsWith('SVGabc', $ids[1][0]);
});
