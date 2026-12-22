<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('a collapsible sidebar passes the option to its script, and the collapse button targets it', function () {
    $html = Blade::render('<tk:sidebar collapsible><tk:sidebar.collapse /></tk:sidebar>');

    $this->assertStringContainsString('\u0022collapsible\u0022:true', $html);
    $this->assertStringContainsString('aria-controls="tallkit-sidebar-main"', $html);
    $this->assertStringContainsString('data-tallkit-sidebar-collapse', $html);
});

test('unnamed sidebar toggle and backdrop have their data key', function () {
    $toggle = Blade::render('<tk:sidebar.toggle />');
    $backdrop = Blade::render('<tk:sidebar.backdrop />');

    $this->assertMatchesRegularExpression('/\s'.TALLKit::dataKey('sidebar-toggle').'[\s=>]/', $toggle);
    $this->assertMatchesRegularExpression('/\s'.TALLKit::dataKey('sidebar-backdrop').'[\s=>]/', $backdrop);
    $this->assertStringContainsString(TALLKit::dataKey('sidebar-toggle').'="nav"', Blade::render('<tk:sidebar.toggle name="nav" />'));
});

test('sidebar persist keeps it across navigations', function () {
    $this->assertStringNotContainsString('x-persist=', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));

    $html = Blade::render('<tk:sidebar name="docs" persist>Menu</tk:sidebar>');

    $this->assertStringContainsString('x-persist="sidebar-docs"', $html);
    $this->assertStringContainsString('x-persist="menu"', Blade::render('<tk:sidebar persist="menu">Menu</tk:sidebar>'));
});

test('sidebar scrolls to the current link unless turned off', function () {
    $this->assertStringContainsString('\u0022scrollToCurrent\u0022:true', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));
    $this->assertStringContainsString('\u0022scrollToCurrent\u0022:false', Blade::render('<tk:sidebar :scroll-to-current="false">Menu</tk:sidebar>'));
});

test('sidebar takes the grid area only in the layout grid', function () {
    $html = Blade::render('<tk:sidebar>Menu</tk:sidebar>');

    $this->assertStringContainsString('[*:has(>[data-tallkit-main])>&]:[grid-area:sidebar]', $html);
    $this->assertDoesNotMatchRegularExpression('/[\s"]\[grid-area:sidebar\]/', $html);
});

test('ghost sidebar has no background or border until it is a drawer', function () {
    $html = Blade::render('<tk:sidebar variant="ghost" stashable>Menu</tk:sidebar>');

    $this->assertStringNotContainsString('bg-zinc-50', $html);
    $this->assertStringNotContainsString('border-e', $html);
    $this->assertStringContainsString('data-stashed:bg-white', $html);
    $this->assertStringContainsString('bg-zinc-50', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));
});
