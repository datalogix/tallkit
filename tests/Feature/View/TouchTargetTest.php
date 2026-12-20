<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;

test('touch targets are off by default', function () {
    $html = Blade::render('<tk:button label="Save" /><tk:input name="email" /><tk:select name="s" :options="[1, 2]" />');

    $this->assertStringNotContainsString('data-tallkit-touch', $html);
});

test('touch targets mark buttons, menu items and field triggers', function () {
    config(['tallkit.touch_target' => true]);

    $this->assertStringContainsString('data-tallkit-touch="data-tallkit-touch"', Blade::render('<tk:button label="Save" />'));
    $this->assertMatchesRegularExpression('/<a\s[\s\S]*data-tallkit-touch="data-tallkit-touch"/', tags(Blade::render('<tk:button href="/home" label="Home" />')));
    $this->assertStringContainsString('data-tallkit-touch="square"', Blade::render('<tk:button tooltip="Alerts" />'));
    $this->assertMatchesRegularExpression('/data-tallkit-menu-item[^>]*data-tallkit-touch|data-tallkit-touch[^>]*data-tallkit-menu-item/', tags(Blade::render('<tk:menu><tk:menu.item label="Edit" /></tk:menu>')));
    $this->assertMatchesRegularExpression('/<input[^>]*data-tallkit-touch/', tags(Blade::render('<tk:input name="email" />')));
    $this->assertMatchesRegularExpression('/<select[^>]*data-tallkit-touch/', tags(Blade::render('<tk:select name="s" :options="[1, 2]" />')));
    $this->assertStringContainsString('data-tallkit-touch', Blade::render('<tk:combobox name="c" :options="[1, 2]" />'));
    $this->assertStringContainsString('data-tallkit-touch', Blade::render('<tk:combobox name="c" :options="[1, 2]" multiple />'));
    $this->assertMatchesRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:date-picker name="d" />')));
    $this->assertMatchesRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:date-picker name="d" trigger="input" />')));
    $this->assertMatchesRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:time-picker name="t" />')));
    $this->assertMatchesRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:time-picker name="t" trigger="input" />')));
});

test('touch targets skip checkable inputs and multiple selects', function () {
    config(['tallkit.touch_target' => true]);

    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:input type="checkbox" name="agree" />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:select name="s" :options="[1, 2]" multiple />'));
});

test('a component opts out of touch targets or in without the config', function () {
    config(['tallkit.touch_target' => true]);

    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:button label="Save" :touch="false" />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:button label="Save" touch="false" />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:menu.item label="Edit" :touch="false" />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:input name="email" :touch="false" />'));
    $this->assertDoesNotMatchRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:date-picker name="d" :touch="false" />')));
    $this->assertDoesNotMatchRegularExpression('/<(?=[^>]*data-tallkit-control)[^>]*data-tallkit-touch/', tags(Blade::render('<tk:time-picker name="t" trigger="input" :touch="false" />')));
    $this->assertStringNotContainsString('touch="', Blade::render('<tk:button label="Save" :touch="false" />'));

    config(['tallkit.touch_target' => false, 'tallkit.defaults' => []]);

    $this->assertStringContainsString('data-tallkit-touch', Blade::render('<tk:button label="Save" touch />'));
});

test('the defaults config opts a component out of touch targets', function () {
    config(['tallkit.touch_target' => true, 'tallkit.defaults' => ['menu.item' => ['touch' => false]]]);

    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:menu.item label="Edit" />'));
    $this->assertStringContainsString('data-tallkit-touch', Blade::render('<tk:button label="Save" />'));
});

test('buttons inside other components keep their size', function () {
    config(['tallkit.touch_target' => true]);

    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:badge label="New" dismissible />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:copyable content="abc" />'));
    $this->assertMatchesRegularExpression('/<button(?=[^>]*data-day-probe)(?![^>]*data-tallkit-touch)/', tags(Blade::render('<tk:calendar day:data-day-probe />')));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:clearable />'));
    $this->assertStringNotContainsString('data-tallkit-touch', Blade::render('<tk:input.viewable />'));
    $this->assertMatchesRegularExpression('/<button(?=[^>]*data-day-probe)(?=[^>]*data-tallkit-touch)/', tags(Blade::render('<tk:calendar day:data-day-probe day:touch="true" />')));
});
