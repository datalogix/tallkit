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

test('sidebar variants take the frame background, the neutral ones keeping the border', function () {
    $classOf = fn (string $html) => preg_match('/class="([^"]*\[grid-area:sidebar\][^"]*)"/', $html, $m) ? $m[1] : '';

    $default = $classOf(Blade::render('<tk:sidebar>A</tk:sidebar>'));
    $this->assertStringContainsString('[:where(&)]:bg-zinc-50 dark:[:where(&)]:bg-zinc-800 [:where(&)]:border-e', $default);
    $this->assertSame($default, $classOf(Blade::render('<tk:sidebar variant="other">A</tk:sidebar>')));

    $ghost = $classOf(Blade::render('<tk:sidebar variant="ghost">A</tk:sidebar>'));
    $this->assertStringContainsString('data-stashed:bg-white', $ghost);
    $this->assertStringNotContainsString('border-e', $ghost);
    $this->assertSame($ghost, $classOf(Blade::render('<tk:sidebar variant="none">A</tk:sidebar>')));

    $subtle = $classOf(Blade::render('<tk:sidebar variant="subtle">A</tk:sidebar>'));
    $this->assertStringContainsString('bg-white dark:bg-zinc-900', $subtle);
    $this->assertStringContainsString('[:where(&)]:border-e', $subtle);

    foreach (['inverse' => 'bg-zinc-800', 'accent' => 'bg-[var(--color-accent)]', 'blue' => 'tallkit-color-blue'] as $variant => $class) {
        $html = $classOf(Blade::render('<tk:sidebar :$variant>A</tk:sidebar>', ['variant' => $variant]));
        $this->assertStringContainsString($class, $html);
        $this->assertMatchesRegularExpression('/tallkit-(frame|scheme-inverse)/', $html);
        $this->assertStringNotContainsString('border-e', $html);
    }
});

test('sidebar takes its frame palette as color, with the same frame as variant', function () {
    foreach (['accent', 'inverse', 'blue'] as $value) {
        $html = Blade::render('<tk:sidebar color="'.$value.'">A</tk:sidebar>');

        $this->assertMatchesRegularExpression('/tallkit-(frame|scheme-inverse)/', $html);
        $this->assertSame(Blade::render('<tk:sidebar variant="'.$value.'">A</tk:sidebar>'), $html);
    }
});

test('the current nav item of a sidebar frame takes the frame text color', function () {
    $html = Blade::render('<tk:sidebar color="accent"><tk:nav list><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav></tk:sidebar>');

    $this->assertStringContainsString('[.tallkit-frame_&]:bg-current/20', $html);
    $this->assertStringContainsString('[.tallkit-frame_&:is(a,button):not([data-current])]:hover:bg-current/10', $html);
});

test('sidebar scheme forces the color scheme of its content, whatever the variant', function () {
    foreach ([null, 'ghost', 'subtle', 'blue'] as $variant) {
        $this->assertSame(1, substr_count(Blade::render('<tk:sidebar :$variant scheme="dark">A</tk:sidebar>', ['variant' => $variant]), 'tallkit-scheme-dark'), (string) $variant);
    }

    $this->assertStringNotContainsString('tallkit-scheme-dark', Blade::render('<tk:sidebar variant="inverse" scheme="dark">A</tk:sidebar>'));
});

test('a stashable sidebar passes the translated name of its drawer dialog', function () {
    $this->assertStringContainsString('\u0022label\u0022:\u0022Sidebar\u0022', Blade::render('<tk:sidebar stashable>Menu</tk:sidebar>'));
    $this->assertStringContainsString('\u0022label\u0022:null', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('Barra lateral', Blade::render('<tk:sidebar stashable>Menu</tk:sidebar>'));
});
