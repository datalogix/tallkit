<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use TALLKit\Facades\TALLKit;

test('carousel without slides renders nothing', function () {
    $this->assertSame('', trim(Blade::render('<tk:carousel />')));
    $this->assertSame('', trim(Blade::render('<tk:carousel :slides="[]" />')));
});

test('carousel container attributes are escaped once', function () {
    $html = Blade::render('<tk:carousel :container:data-x="$v" :slides="[[\'src\' => \'/a.jpg\']]" />', ['v' => 'A & B']);

    $this->assertStringContainsString('data-x="A &amp; B"', $html);
});

test('slide data beats the slide prefix', function () {
    $html = Blade::render('<tk:carousel slide:title="generic" slide:class="ring-1" :slides="[[\'src\' => \'/a.jpg\', \'title\' => \'specific\', \'class\' => \'p-2\'], [\'src\' => \'/b.jpg\']]" />');

    $this->assertStringContainsString('title="specific"', $html);
    $this->assertStringContainsString('title="generic"', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*ring-1[^"]*p-2/', $html);
});

test('slide with false content has no overlay', function () {
    $this->assertStringNotContainsString('bg-black/40', Blade::render('<tk:carousel.slide src="/a.jpg" :content="false" />'));
});

test('carousel controls render arrows and dots linked by name', function () {
    $html = Blade::render('<tk:carousel.controls name="gallery" />');

    $this->assertStringContainsString('x-data="carouselControls(JSON.parse(\'{\\u0022name\\u0022:\\u0022gallery\\u0022}\'))"', $html);
    $this->assertStringContainsString('aria-label="Previous slide"', $html);
    $this->assertStringContainsString('aria-label="Next slide"', $html);
    $this->assertStringContainsString(TALLKit::dataKey('carousel-indicators'), $html);
});

test('carousel controls can show a counter or nothing', function () {
    $counter = Blade::render('<tk:carousel.controls name="gallery" indicators="counter" />');
    $empty = Blade::render('<tk:carousel.controls name="gallery" :arrows="false" :indicators="false" />');

    $this->assertStringContainsString('x-text="`${currentPage() + 1} / ${pageCount()}`"', $counter);
    $this->assertStringNotContainsString('aria-label="Previous slide"', $empty);
    $this->assertStringNotContainsString(TALLKit::dataKey('carousel-indicators'), $empty);
});

test('carousel thumbnails are a group of buttons per slide', function () {
    $html = Blade::render('<tk:carousel thumbnails thumbnails:thumbnail:class="xx-thumb" :slides="[[\'src\' => \'/a.jpg\'], [\'src\' => \'/b.jpg\']]" />');

    $this->assertMatchesRegularExpression('/<div aria-label="Slides" '.TALLKit::dataKey('carousel-thumbnails').'="[^"]*" role="group"/', tags($html));
    $this->assertMatchesRegularExpression('/<template\s+x-for="\(slide, index\) in slides\(\)"\s+:key="index"\s*>\s*<button[^>]*xx-thumb/', $html);
    $this->assertStringContainsString(':aria-current="index === current ? \'true\' : null"', $html);
});

test('carousel interval reads a duration, five seconds by default', function () {
    $interval = fn (string $attribute) => (int) Str::match(
        '/\\\\u0022interval\\\\u0022:(\d+)/',
        Blade::render('<tk:carousel autoplay '.$attribute.' :slides="[[\'src\' => \'/a.jpg\']]" />'),
    );

    $this->assertSame(5000, $interval(''));
    $this->assertSame(5000, $interval('interval="5s"'));
    $this->assertSame(800, $interval('interval="800ms"'));
    $this->assertSame(3000, $interval(':interval="3000"'));
    $this->assertSame(5000, $interval(':interval="0"'));
});

test('carousel pause button comes first in tab order and is shown last', function () {
    $html = Blade::render('<tk:carousel autoplay arrows:class="xx-arrows" pause-area:class="xx-pause" :slides="[[\'src\' => \'/a.jpg\'], [\'src\' => \'/b.jpg\']]" />');

    $this->assertLessThan(strpos($html, (string) TALLKit::dataKey('carousel-viewport')), strpos($html, 'togglePause()'));
    $this->assertMatchesRegularExpression('/class="[^"]*order-last[^"]*xx-pause/', $html);
});
