<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('time picker without dropdown has no listbox', function () {
    $html = Blade::render('<tk:time-picker name="t" :dropdown="false" />');

    $this->assertStringNotContainsString('role="listbox"', $html);
    $this->assertStringNotContainsString('aria-haspopup', $html);
});

test('a required time picker moves the check to the visible control', function () {
    $html = withoutClasses(Blade::render('<tk:time-picker name="t" required />'));

    $this->assertMatchesRegularExpression('/type="hidden"[^>]*data-tallkit-required-message="Fill in this field."/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-required="true"/', $html);
    $this->assertStringContainsString('data-tallkit-required-proxy', $html);

    $input = withoutClasses(Blade::render('<tk:time-picker name="t" required :dropdown="false" />'));

    $this->assertMatchesRegularExpression('/type="text"[^>]*aria-required="true"/', $input);
    $this->assertStringNotContainsString('data-tallkit-required-proxy', $input);
});
