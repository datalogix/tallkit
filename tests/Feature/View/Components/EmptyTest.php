<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('empty text kbd and heading render nothing', function () {
    foreach (['<tk:kbd />', '<tk:heading />', '<tk:text />'] as $tag) {
        $this->assertSame('', trim(Blade::render($tag)), $tag);
    }

    $this->assertStringContainsString('>K<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="K" />')));
});

test('empty shows the default title and icon, without a border', function () {
    $html = Blade::render('<tk:empty />');

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-empty/', $html);
    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*No records found/', $html);
    $this->assertMatchesRegularExpression('/<p[^>]*class="[^"]*text-base[^"]*"[^>]*data-tallkit-heading/', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-empty[^>]*class="[^"]*border-dashed/', Blade::render('<tk:empty border="dashed" />'));
    $this->assertStringContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/<svg[^>]*aria-hidden="true"/', $html);
});

test('empty takes its texts, actions and no border or icon', function () {
    $html = Blade::render('<tk:empty :icon="false" title="None" description="Try again"><x-slot:actions><tk:button>New</tk:button></x-slot:actions></tk:empty>');

    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertStringNotContainsString('<svg', $html);
    $this->assertStringNotContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*None\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-text[^>]*>\s*Try again\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-button="data-tallkit-button"[^>]*>\s*New\s*</', $html);
});

test('empty puts no size attribute on an icon given as a slot', function () {
    $html = Blade::render('<tk:empty><x-slot:icon><span>I</span></x-slot:icon></tk:empty>');

    $this->assertMatchesRegularExpression('/<div aria-hidden="true"[^>]*>\s*<span>I<\/span>/', $html);
    $this->assertStringNotContainsString(' size="', $html);
});
