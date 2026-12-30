<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('sparkline draws the values scaled between their low and high', function () {
    $html = Blade::render('<tk:sparkline :values="[3, 5, 1, 7]" />');

    $this->assertStringContainsString(TALLKit::dataKey('sparkline'), $html);
    $this->assertStringContainsString('viewBox="0 0 100 32"', $html);
    $this->assertStringContainsString('preserveAspectRatio="none"', $html);
    $this->assertStringContainsString('points="0,20.67 33.33,11.33 66.67,30 100,2"', $html);
    $this->assertStringContainsString('vector-effect="non-scaling-stroke"', $html);
    $this->assertStringNotContainsString('<polygon', $html);
    $this->assertStringContainsString('h-8', $html);
});

test('sparkline is an image named by its first and last values', function () {
    $html = Blade::render('<tk:sparkline :values="[3, 5, 2.5, 6]" />');

    $this->assertStringContainsString('role="img"', $html);
    $this->assertStringContainsString('aria-label="Trend: from 3 to 6"', $html);
    $this->assertStringNotContainsString('aria-hidden', $html);

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('aria-label="Tendência: de 1,5 a 6"', Blade::render('<tk:sparkline :values="[1.5, 6]" />'));
});

test('sparkline label replaces the summary and false hides it', function () {
    $this->assertStringContainsString('aria-label="Sales this week"', Blade::render('<tk:sparkline :values="[1, 2]" label="Sales this week" />'));

    $hidden = Blade::render('<tk:sparkline :values="[1, 2]" :label="false" />');
    $this->assertStringContainsString('aria-hidden="true"', $hidden);
    $this->assertStringNotContainsString('role="img"', $hidden);
    $this->assertStringNotContainsString('aria-label', $hidden);
});

test('sparkline area fills under the line', function () {
    $html = Blade::render('<tk:sparkline :values="[0, 10]" area />');

    $this->assertStringContainsString('<polygon', $html);
    $this->assertStringContainsString('points="0,32 0,30 100,2 100,32"', $html);
    $this->assertStringContainsString('fill-opacity="0.15"', $html);
});

test('sparkline area reads string booleans', function () {
    $this->assertStringNotContainsString('<polygon', Blade::render('<tk:sparkline :values="[0, 10]" area="false" />'));
    $this->assertStringNotContainsString('<polygon', Blade::render('<tk:sparkline :values="[0, 10]" area="0" />'));
    $this->assertStringContainsString('<polygon', Blade::render('<tk:sparkline :values="[0, 10]" area="true" />'));
});

test('sparkline min and max fix the scale and clamp what falls outside', function () {
    $this->assertStringContainsString('points="0,30 50,16 100,2"', Blade::render('<tk:sparkline :values="[-5, 50, 200]" min="0" max="100" />'));
});

test('sparkline draws a flat line for a single value or values that never change', function () {
    $this->assertStringContainsString('points="0,16 100,16"', Blade::render('<tk:sparkline :values="[4]" />'));
    $this->assertStringContainsString('points="0,16 50,16 100,16"', Blade::render('<tk:sparkline :values="[4, 4, 4]" />'));
});

test('sparkline leaves out what is not a number and renders nothing without numbers', function () {
    $this->assertStringContainsString('points="0,30 100,2"', Blade::render('<tk:sparkline :values="[1, \'x\', null, \'3\']" />'));
    $this->assertSame('', trim(Blade::render('<tk:sparkline :values="[]" />')));
    $this->assertSame('', trim(Blade::render('<tk:sparkline :values="null" />')));
    $this->assertSame('', trim(Blade::render('<tk:sparkline :values="[\'a\']" />')));
});

test('sparkline takes the color of its palette text and the size of its height', function () {
    $html = Blade::render('<tk:sparkline :values="[1, 2]" color="green" size="lg" />');

    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('text-(--tallkit-text)', $html);
    $this->assertStringContainsString('h-10', $html);
    $this->assertStringContainsString('stroke="currentColor"', $html);
    $this->assertStringNotContainsString('tallkit-color', Blade::render('<tk:sparkline :values="[1, 2]" />'));
});

test('sparkline attributes reach the svg', function () {
    $html = Blade::render('<tk:sparkline :values="[1, 2]" stroke-width="1" class="h-20" />');

    $this->assertStringContainsString('stroke-width="1"', $html);
    $this->assertStringContainsString('h-20', $html);
    $this->assertStringNotContainsString('h-8', $html);
});

test('sparkline leaves out values and a scale that are not finite', function () {
    $html = Blade::render('<tk:sparkline :values="[1, NAN, INF, -INF, 3]" />');

    $this->assertStringContainsString('points="0,30 100,2"', $html);
    $this->assertStringContainsString('aria-label="Trend: from 1 to 3"', $html);
    $this->assertStringNotContainsString('NAN', $html);
    $this->assertStringContainsString('points="0,30 100,2"', Blade::render('<tk:sparkline :values="[1, 3]" :min="-INF" :max="INF" />'));
    $this->assertSame('', trim(Blade::render('<tk:sparkline :values="[NAN]" />')));
});
