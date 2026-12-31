<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use TALLKit\Facades\TALLKit;

test('appearance puts the nonce on its style and script', function () {
    $html = Blade::render('<tk:appearance nonce="abc" />');

    $this->assertMatchesRegularExpression('/<style[^>]*nonce="abc"/', $html);
    $this->assertMatchesRegularExpression('/<script[^>]*nonce="abc"/', $html);
});

test('appearance opens in the configured initial appearance', function () {
    expect(Blade::render('<tk:appearance />'))
        ->toContain("var mode = 'system';")
        ->toContain("appearance.init('system')");

    config(['tallkit.appearance' => 'light']);

    expect(Blade::render('<tk:appearance />'))
        ->toContain("var mode = 'light';")
        ->toContain("appearance.init('light')");

    expect(Blade::render('<tk:appearance initial="dark" />'))->toContain("var mode = 'dark';");
    expect(Blade::render('<tk:appearance initial="sepia" />'))->toContain("var mode = 'system';");
    expect(Blade::render('<tk:html appearance:initial="dark">x</tk:html>'))
        ->toContain("var mode = 'dark';")
        ->not->toContain('appearance:initial');
});

test('appearance selector is a radio group with the three modes', function () {
    $html = Blade::render('<tk:appearance.selector dark:class="xx-dark" />');

    $this->assertMatchesRegularExpression('/<div(?=[^>]*\brole="radiogroup")(?=[^>]*\baria-label="Theme")[^>]*\bx-data="appearanceSelector"/', $html);
    $this->assertSame(3, substr_count($html, 'role="radio"'));
    $this->assertMatchesRegularExpression('/xx-dark[^<]*data-mode="dark"/', $html);
    $this->assertStringContainsString('data-mode="system"', $html);
    $this->assertStringContainsString('data-mode="light"', $html);
});

test('appearance view renders the slot in a dark and a light half', function () {
    $html = Blade::render('<tk:appearance.view><span>Preview</span></tk:appearance.view>');

    $this->assertStringContainsString('<html', $html);
    $this->assertSame(2, substr_count($html, '<span>Preview</span>'));
    $this->assertMatchesRegularExpression('/class="dark [^"]*".*Dark.*Light/s', $html);
    $this->assertStringNotContainsString(TALLKit::storageKey('appearance'), $html);
});

test('appearance menu without items gives its attributes to the toggle', function () {
    $html = Blade::render('<tk:appearance.menu class="xx-root" toggle:class="xx-toggle" />');

    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*xx-root[^"]*xx-toggle/', $html);
});

test('appearance menu with items keeps its attributes on the menu', function () {
    $html = Blade::render('<tk:appearance.menu class="xx-root" control="toggle" toggle:class="xx-toggle" :items="[[\'label\' => \'Profile\']]" />');

    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*xx-toggle/', $html);
    $this->assertDoesNotMatchRegularExpression('/class="[^"]*xx-root[^"]*xx-toggle/', $html);
    $this->assertStringContainsString('xx-root', $html);
});

test('appearance menu item keeps the menu open and holds the selector', function () {
    $html = Blade::render('<tk:menu><tk:appearance.menu-item selector:class="xx-selector" /></tk:menu>');

    $this->assertMatchesRegularExpression('/<div[^<]*role="menuitem"[^<]*data-keep-open/', $html);
    $this->assertMatchesRegularExpression('/Theme\s*<\/span>\s*<div\s(?=[^<]*'.TALLKit::dataKey('button-group').')/', $html);
    $this->assertMatchesRegularExpression('/<div(?=[^<]*role="radiogroup")[^<]*xx-selector/', $html);
});

test('appearance falls back to the vite nonce', function () {
    Vite::useCspNonce('vite-nonce');

    $html = Blade::render('<tk:appearance />');

    $this->assertMatchesRegularExpression('/<style[^>]*nonce="vite-nonce"/', $html);
    $this->assertMatchesRegularExpression('/<script[^>]*nonce="vite-nonce"/', $html);
});

test('the appearance toggle is pressed while the page is dark', function () {
    $html = Blade::render('<tk:appearance.toggle />');

    $this->assertStringContainsString('x-bind:aria-pressed="$tallkit.appearance.dark ? \'true\' : \'false\'"', $html);
    $this->assertStringContainsString('aria-label="Toggle light and dark mode"', $html);
});
