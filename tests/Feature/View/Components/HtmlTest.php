<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('html sets the direction from the locale', function () {
    app()->setLocale('ar');

    $this->assertStringContainsString('dir="rtl"', Blade::render('<tk:html>x</tk:html>'));
});

test('html passes consent attributes to the consent tag and not the body', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:html consent:region="FR" />');

    $this->assertStringContainsString("region: JSON.parse('[\\u0022FR\\u0022]')", $html);
    $this->assertDoesNotMatchRegularExpression('/<body[^>]*region/', $html);
});

test('html meta fills the open graph and twitter tags', function () {
    $html = tags(Blade::render('<tk:html.meta title="A & B" description="Desc" />'));

    $this->assertStringContainsString('<meta name="title" content="A &amp; B" />', $html);
    $this->assertStringContainsString('<meta property="og:title" content="A &amp; B" />', $html);
    $this->assertStringContainsString('<meta name="twitter:description" content="Desc" />', $html);
    $this->assertStringContainsString('<link rel="canonical" href="'.url()->current().'" />', $html);
    $this->assertStringContainsString('<meta name="robots" content="index, follow" />', $html);
});

test('html meta leaves out tags without a value', function () {
    $html = Blade::render('<tk:html.meta :canonical="false" :robots="false" />');

    $this->assertStringNotContainsString('rel="canonical"', $html);
    $this->assertStringNotContainsString('name="robots"', $html);
    $this->assertStringNotContainsString('name="description"', $html);
});

test('html takes the google fonts props as an array', function () {
    $html = Blade::render('<tk:html :google-fonts="[\'families\' => [\'Inter:wght@400;700\', \'Roboto\'], \'display\' => \'swap\']">x</tk:html>');

    $this->assertStringContainsString('family=Inter:wght@400;700\\u0026family=Roboto', $html);
    $this->assertStringContainsString('family=Inter:wght@400;700&amp;family=Roboto&amp;display=swap', $html);
});

test('html takes the google fonts families as a string', function () {
    $html = Blade::render('<tk:html google-fonts="Inter">x</tk:html>');

    $this->assertStringContainsString('family=Inter', $html);
});

test('html renders the confirm dialog unless turned off', function () {
    $html = Blade::render('<tk:html confirm:size="sm">x</tk:html>');

    $this->assertStringContainsString('data-tallkit-confirm', $html);
    $this->assertStringContainsString('x-data="confirmDialog(', $html);
    $this->assertStringContainsString('role="alertdialog"', $html);
    $this->assertStringNotContainsString('confirm:size', $html);
    $this->assertStringNotContainsString('data-tallkit-confirm', Blade::render('<tk:html :confirm="false">x</tk:html>'));
});

test('html meta takes 0 as a title', function () {
    $html = tags(Blade::render('<tk:html.meta :title="0" />'));

    $this->assertStringContainsString('<meta name="title" content="0" />', $html);
});
