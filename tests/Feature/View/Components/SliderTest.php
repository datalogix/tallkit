<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('slider ticks carry their value and a mark without a label', function () {
    $html = withoutClasses(Blade::render('<tk:slider name="v"><tk:slider.tick value="0" label="Min" /><tk:slider.tick value="50" /></tk:slider>'));

    $this->assertMatchesRegularExpression('/data-value="0" '.TALLKit::dataKey('slider-tick').'[^>]*>\s*Min\s*</', $html);
    $this->assertMatchesRegularExpression('/data-value="50" '.TALLKit::dataKey('slider-tick').'[^>]*>\s*<span><\/span>/', $html);
});

test('the slider thumb outline gets a style of its own over the input outline-none', function () {
    $html = Blade::render('<tk:slider name="v" />');

    $this->assertStringContainsString('focus-visible:[&::-webkit-slider-thumb]:outline-solid', $html);
    $this->assertStringContainsString('focus-visible:[&::-moz-range-thumb]:outline-solid', $html);
});

test('a readonly slider is marked with aria-readonly, not the readonly attribute a range input does not take', function () {
    $html = Blade::render('<tk:slider name="level" readonly />');

    $this->assertMatchesRegularExpression('/<input[^>]*type="range"/s', $html);
    preg_match('/<input\s+type="range".*?>/s', $html, $input);
    $this->assertStringContainsString('aria-readonly="true"', $input[0]);
    $this->assertDoesNotMatchRegularExpression('/\sreadonly(="[^"]*")?[\s>]/', $input[0]);
});
