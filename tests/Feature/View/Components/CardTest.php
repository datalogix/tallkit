<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

test('divided card draws lines between the body rows in place of the gap', function () {
    $content = fn (string $html) => preg_match('/<div[^>]*data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = $content(Blade::render('<tk:card title="T" divided><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('divide-y', $html);
    $this->assertStringNotContainsString('space-y', $html);

    $html = $content(Blade::render('<tk:card title="T"><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('space-y-6', $html);
    $this->assertStringNotContainsString('divide-y', $html);
});

test('flush card pads only its header and marks its body for an edge to edge item group', function () {
    $section = fn (string $html) => preg_match('/<section[^>]*?class="([^"]*)"/', $html, $m) ? $m[1] : '';
    $content = fn (string $html) => preg_match('/<div data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = Blade::render('<tk:card title="T" flush size="lg" section:header:class="head-x" section:content:class="body-x"><tk:item.group><tk:item href="/a" title="A" /></tk:item.group></tk:card>');

    $this->assertStringNotContainsString('[:where(&)]:p-', $section($html));
    $this->assertStringContainsString('[--tallkit-card-padding:calc(var(--spacing)*5)]', $section($html));
    $this->assertMatchesRegularExpression('/class="[^"]*px-\(--tallkit-card-padding\) pt-\(--tallkit-card-padding\) head-x"/', $html);
    $this->assertStringContainsString('data-tallkit-card-flush', $content($html));
    $this->assertStringContainsString('body-x', $content($html));
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:border-0', $html);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)', $html);

    foreach (['xs' => '3', 'sm' => '3.5', 'md' => '4', 'xl' => '6', '2xl' => '7', '3xl' => '8'] as $size => $value) {
        $this->assertStringContainsString("[--tallkit-card-padding:calc(var(--spacing)*{$value})]", Blade::render('<tk:card flush :$size>B</tk:card>', ['size' => $size]));
    }

    $plain = Blade::render('<tk:card title="T">B</tk:card>');

    $this->assertStringContainsString('[:where(&)]:p-4', $section($plain));
    $this->assertStringNotContainsString('tallkit-card-padding', $plain);
    $this->assertStringNotContainsString('data-tallkit-card-flush', $plain);
});

test('card variants change the box: outline, soft, ghost and a color', function () {
    $box = fn (string $html) => preg_match('/<div[^>]*data-tallkit-card[^>]*>/', $html, $m) ? $m[0] : '';

    $default = $box(Blade::render('<tk:card>B</tk:card>'));
    $this->assertStringContainsString('[:where(&)]:bg-white dark:[:where(&)]:bg-zinc-800 [:where(&)]:text-zinc-700 dark:[:where(&)]:text-white/70 border border-zinc-100 dark:border-white/10 shadow-sm overflow-hidden', $default);

    $outline = $box(Blade::render('<tk:card variant="outline">B</tk:card>'));
    $this->assertStringContainsString('border border-zinc-200 dark:border-white/10', $outline);
    $this->assertStringNotContainsString('shadow', $outline);
    $this->assertStringNotContainsString('bg-', $outline);

    $soft = $box(Blade::render('<tk:card variant="soft">B</tk:card>'));
    $this->assertStringContainsString('bg-zinc-50 dark:bg-white/5', $soft);
    $this->assertStringNotContainsString('border', $soft);
    $this->assertStringNotContainsString('shadow', $soft);

    $ghost = Blade::render('<tk:card variant="ghost" title="T">B</tk:card>');
    $this->assertStringNotContainsString('border', $box($ghost));
    $this->assertStringNotContainsString('bg-', $box($ghost));
    $this->assertStringContainsString('[:where(&)]:p-', $ghost);

    $this->assertStringContainsString('tallkit-color-blue border border-(--tallkit-border) bg-(--tallkit-soft)', $box(Blade::render('<tk:card color="blue">B</tk:card>')));
    $this->assertStringContainsString('tallkit-color-blue border border-(--tallkit-border)', $box(Blade::render('<tk:card variant="outline" color="blue">B</tk:card>')));
    $this->assertStringContainsString('tallkit-color-blue bg-(--tallkit-soft)', $box(Blade::render('<tk:card variant="soft" color="blue">B</tk:card>')));
    $this->assertStringContainsString('shadow-sm', $box(Blade::render('<tk:card color="unknown">B</tk:card>')));
    $this->assertStringNotContainsString('variant=', $box(Blade::render('<tk:card variant="outline">B</tk:card>')));
});

test('inverse card is an inverted surface, and its outline and ghost stay a border or nothing', function () {
    $box = fn (string $html) => preg_match('/<div[^>]*data-tallkit-card[^>]*>/', $html, $m) ? $m[0] : '';
    $surface = 'tallkit-scheme-inverse tallkit-color-inverse bg-(--tallkit-frame) text-(--tallkit-on-frame)';

    $this->assertStringContainsString($surface, $box(Blade::render('<tk:card color="inverse">B</tk:card>')));
    $this->assertStringContainsString($surface, $box(Blade::render('<tk:card color="inverse" variant="soft">B</tk:card>')));
    $this->assertStringNotContainsString('shadow', $box(Blade::render('<tk:card color="inverse">B</tk:card>')));
    $this->assertStringContainsString('tallkit-color-inverse border border-(--tallkit-border)', $box(Blade::render('<tk:card color="inverse" variant="outline">B</tk:card>')));
    $this->assertStringNotContainsString('tallkit-scheme', $box(Blade::render('<tk:card color="inverse" variant="outline">B</tk:card>')));
    $this->assertStringNotContainsString('tallkit-scheme', $box(Blade::render('<tk:card color="inverse" variant="ghost">B</tk:card>')));
    $this->assertStringContainsString('tallkit-color-accent border border-(--tallkit-border) bg-(--tallkit-soft)', $box(Blade::render('<tk:card color="accent">B</tk:card>')));
});

test('card scheme forces the color scheme of the card and its content', function () {
    $this->assertStringContainsString('tallkit-scheme-dark', Blade::render('<tk:card scheme="dark">B</tk:card>'));
    $this->assertStringContainsString('tallkit-scheme-light', Blade::render('<tk:card scheme="light" variant="soft">B</tk:card>'));
    $this->assertStringNotContainsString('tallkit-scheme-', Blade::render('<tk:card scheme="other">B</tk:card>'));
    $this->assertStringNotContainsString('scheme=', Blade::render('<tk:card scheme="dark">B</tk:card>'));
});

test('card with href is clickable through a stretched link named by its title', function () {
    $html = Blade::render('<tk:card href="/projects/1" title="Alpha" aria-label="ignored-on-div" target="_blank">B</tk:card>');
    $card = preg_match('/<div\s+data-tallkit-card.*?(?=<a\s)/s', $html, $m) ? $m[0] : '';
    $link = preg_match('/<a\s[^>]*data-tallkit-card-link[^>]*>/s', $html, $m) ? $m[0] : '';

    $this->assertStringContainsString('relative', $card);
    $this->assertStringContainsString('has-[>[data-tallkit-card-link]:focus-visible]:tallkit-focus-outline', $card);
    $this->assertStringNotContainsString('target=', $card);
    $this->assertStringNotContainsString('aria-label=', $card);
    $this->assertStringContainsString('href="/projects/1"', $link);
    $this->assertStringContainsString('aria-label="ignored-on-div (opens in a new tab)"', $link);
    $this->assertStringContainsString('target="_blank"', $link);
    $this->assertStringContainsString('rel="noopener noreferrer"', $link);
    $this->assertStringContainsString('absolute inset-0', $link);

    $link = Blade::render('<tk:card href="/projects/1" title="Alpha">B</tk:card>');
    $this->assertStringContainsString('aria-label="Alpha"', $link);
    $this->assertStringContainsString('wire:navigate', $link);
    $this->assertStringNotContainsString('wire:navigate', Blade::render('<tk:card href="/p" :navigate="false" title="A">B</tk:card>'));
    $this->assertStringContainsString('aria-label="Sub"', Blade::render('<tk:card href="/p" subtitle="Sub">B</tk:card>'));
    $this->assertStringContainsString('rel="me noopener noreferrer"', Blade::render('<tk:card href="/p" external rel="me" title="A">B</tk:card>'));
    $this->assertStringContainsString('link-class', Blade::render('<tk:card href="/p" link:class="link-class" title="A">B</tk:card>'));
    $this->assertStringNotContainsString('aria-label', Blade::render('<tk:card href="/p">B</tk:card>'));
    $this->assertStringNotContainsString('data-tallkit-card-link', Blade::render('<tk:card title="A">B</tk:card>'));
});

test('card route makes it clickable too', function () {
    Route::get('/cards/{id}', fn () => '')->name('cards.show');
    Route::getRoutes()->refreshNameLookups();

    $this->assertStringContainsString('/cards/7', Blade::render('<tk:card route="cards.show" :parameters="[7]" title="A">B</tk:card>'));
});
