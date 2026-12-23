<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('display renders the value in an output labelled by the field', function () {
    $html = Blade::render('<tk:display label="Total" value="A & B" id="total" display:class="xx-output" />');

    $this->assertMatchesRegularExpression('/<label[^>]*for="total"[^>]*>\s*<span[^>]*>\s*Total/', $html);
    $this->assertMatchesRegularExpression('/<output\s+tabindex="0"\s+id="total"[^>]*'.TALLKit::dataKey('display').'[^>]*class="[^"]*xx-output[^"]*"[^>]*>A &amp; B<\/output>/', $html);
});

test('display falls back to the slot without a value', function () {
    $this->assertMatchesRegularExpression('/<output[^>]*>Slot<\/output>/', Blade::render('<tk:display label="Status">Slot</tk:display>'));
});

test('display with a class moves the box to a wrapper', function () {
    $html = Blade::render('<tk:display value="1" class="xx-box" />');

    $this->assertMatchesRegularExpression('/<div[^>]*xx-box[^>]*>.*<output[^>]*>1<\/output>/s', $html);
    $this->assertDoesNotMatchRegularExpression('/<output[^>]*xx-box/', $html);
});
