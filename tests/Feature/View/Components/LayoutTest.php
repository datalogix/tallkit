<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('auth layout card attributes do not leak to the root', function () {
    $html = Blade::render('<tk:layout.auth card:class="card-x">Form</tk:layout.auth>');

    $this->assertStringNotContainsString('card:class', $html);
    $this->assertStringContainsString('card-x', $html);
});

test('sidebar layout persists its sidebar unless turned off', function () {
    $this->assertStringContainsString('x-persist="sidebar-main"', Blade::render('<tk:layout.sidebar>Body</tk:layout.sidebar>'));
    $this->assertStringNotContainsString('x-persist="sidebar', Blade::render('<tk:layout.sidebar :sidebar:persist="false">Body</tk:layout.sidebar>'));
});

test('sidebar layout renders aside only with content', function () {
    $this->assertStringNotContainsString('<aside', Blade::render('<tk:layout.sidebar>Body</tk:layout.sidebar>'));

    $html = Blade::render('<tk:layout.sidebar>Body<x-slot:aside>Side</x-slot:aside></tk:layout.sidebar>');

    $this->assertStringContainsString('<aside', $html);
    $this->assertStringContainsString('Side', $html);
});

test('error layout shows the brand above the content', function () {
    $html = Blade::render('<tk:layout.error class="xx-error">Oops</tk:layout.error>');

    $this->assertMatchesRegularExpression('/<main[^>]*xx-error/', $html);
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('brand').'.*'.TALLKit::dataKey('container').'[^>]*>\s*Oops/s', $html);
});

test('error layout brand slot replaces the default brand', function () {
    $html = Blade::render('<tk:layout.error>Oops<x-slot:brand><span>Mine</span></x-slot:brand></tk:layout.error>');

    $this->assertStringContainsString('<span>Mine</span>', $html);
    $this->assertStringNotContainsString(TALLKit::dataKey('brand'), $html);
});

test('header layout renders the menu in the header and in the sidebar', function () {
    $html = Blade::render('<tk:layout.header :menu="[[\'label\' => \'Home\', \'href\' => \'/home\']]">Body</tk:layout.header>');

    $this->assertMatchesRegularExpression('/<header[^>]*\s'.TALLKit::dataKey('header').'[\s=>]/', $html);
    $this->assertSame(2, substr_count($html, 'aria-label="Main menu"'));
    $this->assertSame(2, substr_count($html, 'href="/home"'));
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('sidebar').'[\s=>]/', $html);
    $this->assertMatchesRegularExpression('/<main[^>]*>.*Body/s', $html);
});

test('sidebar and header layouts start with a skip link to the main content', function () {
    foreach (['sidebar', 'header'] as $layout) {
        $html = Blade::render('<tk:layout.'.$layout.' skip-link:class="s-x">Body</tk:layout.'.$layout.'>');

        $this->assertMatchesRegularExpression('/^\s*<div[^>]*>\s*<a\s+href="#main-content"[^>]*class="[^"]*sr-only focus:not-sr-only[^"]*s-x[^"]*"\s*>Skip to content<\/a>/', $html);
        $this->assertStringContainsString('id="main-content"', $html);
    }

    $html = Blade::render('<tk:layout.sidebar main:id="content">Body</tk:layout.sidebar>');
    $this->assertStringContainsString('href="#content"', $html);
    $this->assertStringContainsString('<main id="content"', preg_replace('/\s+/', ' ', $html));

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('>Pular para o conteúdo</a>', Blade::render('<tk:layout.header>Body</tk:layout.header>'));
});

test('layout drawer buttons are named open and close menu, and the names can be replaced', function (string $layout) {
    $html = Blade::render('<tk:layout.'.$layout.'>Body</tk:layout.'.$layout.'>');

    $this->assertSame(1, substr_count($html, 'aria-label="Open menu"'));
    $this->assertSame(1, substr_count($html, 'aria-label="Close menu"'));
    $this->assertStringNotContainsString('Toggle sidebar', $html);

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('aria-label="Fechar menu"', Blade::render('<tk:layout.'.$layout.'>Body</tk:layout.'.$layout.'>'));
    app()->setLocale('en');

    $custom = Blade::render('<tk:layout.'.$layout.' sidebar-open:tooltip="Navigation">Body</tk:layout.'.$layout.'>');
    $this->assertStringContainsString('aria-label="Navigation"', $custom);
})->with(['sidebar', 'header']);
