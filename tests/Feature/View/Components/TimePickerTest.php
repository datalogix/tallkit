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

    $this->assertDoesNotMatchRegularExpression('/type="hidden"[^>]*data-tallkit-required-message/', $html);
    $this->assertMatchesRegularExpression('/<button(?=[^>]*aria-required="true")(?=[^>]*data-tallkit-required-message="Fill in this field.")/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*>/', $html);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*disabled/', $html);
    $this->assertStringContainsString('data-tallkit-required-proxy', $html);

    $input = withoutClasses(Blade::render('<tk:time-picker name="t" required :dropdown="false" />'));

    $this->assertMatchesRegularExpression('/type="text"(?=[^>]*aria-required="true")(?=[^>]*data-tallkit-required-message)/', $input);
    $this->assertStringNotContainsString('data-tallkit-required-proxy', $input);
});

test('a typed time picker shows the typing pattern and has its messages', function () {
    $html = Blade::render('<tk:time-picker name="t" trigger="input" />');

    $this->assertStringContainsString('x-bind:inputmode', $html);
    $this->assertStringContainsString('x-bind:placeholder="typedPlaceholder()"', $html);
    $this->assertStringContainsString('Enter a valid time.', $html);
    $this->assertStringNotContainsString('typedPlaceholder', Blade::render('<tk:time-picker name="t" />'));
});

test('the shown time keeps its order in a right-to-left page', function () {
    $this->assertStringContainsString('<bdi x-text="formatted()"></bdi>', Blade::render('<tk:time-picker name="t" />'));
    $this->assertStringContainsString('[unicode-bidi:plaintext]', Blade::render('<tk:time-picker name="t" trigger="input" />'));
});
