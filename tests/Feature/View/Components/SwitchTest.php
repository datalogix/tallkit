<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('state labels are hidden and the name stays', function () {
    $switch = Blade::render('<tk:switch label="Notify" label-on="On" label-off="Off" />');
    $toggle = Blade::render('<tk:toggle label="Favorite" label-on="Favorited" label-off="Favorite" />');

    $this->assertStringContainsString('aria-label="Notify"', $switch);
    $this->assertMatchesRegularExpression('/<label[^>]*aria-hidden="true"/', withoutClasses($switch));
    $this->assertStringContainsString('aria-label="Favorite"', $toggle);
    $this->assertSame(2, substr_count(withoutClasses($toggle), 'aria-hidden="true"') - substr_count(withoutClasses(Blade::render('<tk:toggle label="Favorite" />')), 'aria-hidden="true"'));
});

test('a switch with state labels names itself from the text of a label slot', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:switch label-on="On" label-off="Off">
            <x-slot:label>Notify <b>me</b></x-slot:label>
        </tk:switch>
        BLADE);

    $this->assertStringContainsString('aria-label="Notify me"', $html);
});

test('switch all is a switch bound to its group', function () {
    $html = Blade::render('<tk:switch.all group="perms" label="Everything" />');

    $this->assertMatchesRegularExpression('/<div\s+x-data="switchAll\(JSON.parse\(\'\{\\\\u0022group\\\\u0022:\\\\u0022perms\\\\u0022\}\'\)\)"\s+'.TALLKit::dataKey('check-all').'/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*role="switch"/', withoutClasses($html));
    $this->assertStringContainsString('Everything', $html);
    $this->assertStringNotContainsString('Mark all', $html);
});

test('switch translates a caller aria-label once', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render('<tk:switch name="s" aria-label="A" />');

    $this->assertStringContainsString('aria-label="B"', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('switch renders a slot label as HTML', function () {
    $html = Blade::render('<tk:switch name="s"><x-slot:label>Hi <b>there</b></x-slot:label></tk:switch>');

    $this->assertStringContainsString('Hi <b>there</b>', $html);
    $this->assertStringNotContainsString('&lt;b&gt;', $html);
});

test('an inverse switch has a dark thumb on its light dark-mode track', function () {
    $html = Blade::render('<tk:switch name="on" color="inverse" />');

    $this->assertStringContainsString('tallkit-color-inverse has-[input:checked]:bg-(--tallkit-fill)', $html);
    $this->assertStringContainsString('dark:has-[input:checked]:[&_span]:bg-zinc-800', $html);
});

test('an aria-label replaces the label from the name', function () {
    $html = withoutClasses(Blade::render('<tk:switch name="twoFactor" aria-label="Two-factor authentication" />'));

    $this->assertStringNotContainsString('Two Factor', $html);
    $this->assertStringNotContainsString('data-tallkit-label', $html);
    $this->assertMatchesRegularExpression('/role="switch"[^>]*aria-label="Two-factor authentication"/', $html);
    $this->assertStringContainsString('Shown', Blade::render('<tk:switch name="twoFactor" label="Shown" aria-label="Two-factor authentication" />'));
});

test('an aria-labelledby drops the fallback name', function () {
    $html = Blade::render('<tk:switch name="twoFactor" aria-labelledby="heading" />');

    $this->assertStringContainsString('aria-labelledby="heading"', $html);
    $this->assertStringNotContainsString('aria-label="Switch"', $html);
});

test('an empty aria-labelledby keeps the label from the name and does not render', function () {
    $html = Blade::render('<tk:switch name="terms" aria-labelledby="" />');

    $this->assertStringContainsString('>Terms<', withoutClasses($html));
    $this->assertStringNotContainsString('aria-labelledby=""', $html);
});
