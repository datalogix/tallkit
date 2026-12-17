<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('tab and panel ids pair up across groups with the same names', function () {
    $group = '<tk:tab.group><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs><tk:tab.panels><tk:tab.panel name="a">Panel</tk:tab.panel></tk:tab.panels></tk:tab.group>';

    $html = Blade::render($group.$group);

    preg_match_all('/role="tab"[^>]*|<[^>]*role="tab"/', preg_replace('/\sclass="[^"]*"/', '', $html), $tabs);
    preg_match_all('/aria-controls="([^"]+)"/', $html, $controls);
    preg_match_all('/aria-labelledby="([^"]+)"/', $html, $labelledBy);

    $this->assertCount(2, array_unique($controls[1]));
    $this->assertCount(2, array_unique($labelledBy[1]));

    foreach ($controls[1] as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }

    foreach ($labelledBy[1] as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }
});

test('tab without a selection keeps the first tab reachable', function () {
    $html = Blade::render('<tk:tab label="A" />');

    $this->assertStringContainsString('! tabs().some((tab) => isSelected(tab.dataset.name))', $html);
});

test('accordion level and region can be turned off', function () {
    $default = Blade::render('<tk:accordion><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');
    $plain = Blade::render('<tk:accordion :level="false" :region="false"><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');

    $this->assertStringContainsString('role="heading"', $default);
    $this->assertStringContainsString('role="region"', $default);
    $this->assertStringNotContainsString('role="heading"', $plain);
    $this->assertStringNotContainsString('role="region"', $plain);
});

test('label zero is rendered', function () {
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:accordion.item label="0">Body</tk:accordion.item>'));
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:tab label="0" />'));
    $this->assertStringContainsString('role="region"', Blade::render('<tk:carousel label="0" :slides="[[\'src\' => \'/a.jpg\']]" />'));
});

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

test('step and tick data beat their prefix', function () {
    $stepper = Blade::render('<tk:stepper step:title="generic" :items="[[\'label\' => \'A\', \'title\' => \'specific\'], [\'label\' => \'B\']]" />');

    $this->assertStringContainsString('title="specific"', $stepper);
    $this->assertStringContainsString('title="generic"', $stepper);
});

test('calendar hidden attributes are escaped once', function () {
    $html = Blade::render('<tk:calendar :hidden:data-x="$v" />', ['v' => 'A & B']);

    $this->assertStringContainsString('data-x="A &amp; B"', $html);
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

test('tab group color reaches the selected tab in every variant', function () {
    $tab = fn (string $variant, string $color) => Blade::render('<tk:tab.group variant="'.$variant.'" color="'.$color.'"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $line = $tab('line', 'blue');
    $this->assertStringContainsString('tallkit-color-blue', $line);
    $this->assertStringContainsString('[&[data-selected]]:border-(--tallkit-solid)', $line);
    $this->assertStringNotContainsString('[&[data-selected]]:border-zinc-800', $line);

    $pills = $tab('pills', 'blue');
    $this->assertStringContainsString('[&[data-selected]]:bg-(--tallkit-solid)', $pills);
    $this->assertStringNotContainsString('[&[data-selected]]:bg-zinc-800', $pills);

    $this->assertStringContainsString('[&[data-selected]]:text-(--tallkit-text)', $tab('segmented', 'blue'));
    $this->assertStringContainsString('[&[data-selected]]:bg-[var(--color-accent)]', $tab('default', 'accent'));
    $this->assertStringContainsString('[&[data-selected]]:bg-zinc-800', $tab('default', 'nope'));
});
