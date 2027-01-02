<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('switcher renders the title as a heading button that opens a searchable list', function () {
    $this->get('/clients/1');

    $html = Blade::render('<tk:switcher label="Acme Inc." :items="$items" />', [
        'items' => [
            ['label' => 'Acme Inc.', 'href' => '/clients/1'],
            ['label' => 'Globex', 'href' => '/clients/2'],
        ],
    ]);

    $this->assertMatchesRegularExpression('/<h1[^>]*>\s*<button[^>]*aria-label="Switch from Acme Inc\."/s', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*min-h-11[^>]*data-tallkit-control/s', $html);
    $this->assertStringContainsString(':aria-expanded="opened"', $html);
    $this->assertStringContainsString('data-keep-open', $html);
    $this->assertStringContainsString('x-on:selected="close()"', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*role="combobox"[^>]*autofocus/s', $html);
    $this->assertMatchesRegularExpression('/role="listbox"[^>]*>|aria-label="Acme Inc\."/', $html);
    $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
    $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    $this->assertMatchesRegularExpression('/<a[^>]*wire:navigate=""[^>]*href="\/clients\/2"/s', $html);
    $this->assertMatchesRegularExpression('/aria-selected="true".*href="\/clients\/1".*<svg.*href="\/clients\/2"/s', $html);
});

test('switcher takes its level, label, arrow and items written by hand', function () {
    $html = Blade::render('<tk:switcher label="Project" level="2" aria-label="Change project" :arrow="false" trigger:class="trigger-x" item:class="item-x"><tk:switcher.item href="/projects/9" current>Mine</tk:switcher.item><tk:switcher.item href="/projects/8" :current="false" /></tk:switcher>');

    $this->assertMatchesRegularExpression('/<h2[^>]*>\s*<button[^>]*aria-label="Change project"/s', $html);
    $this->assertStringContainsString('trigger-x', $html);
    $this->assertStringNotContainsString('item-x', $html);
    $this->assertStringNotContainsString('rotate-180', $html);
    $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
    $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    $this->assertStringContainsString('Mine', $html);
});

test('switcher item marks the current record whatever the query, unless asked to match it', function () {
    $this->get('/clients/1?tab=notes');

    $this->assertStringContainsString('aria-current="page"', Blade::render('<tk:switcher.item href="/clients/1?tab=invoices" label="Acme" />'));
    $this->assertStringNotContainsString('aria-current', Blade::render('<tk:switcher.item href="/clients/1?tab=invoices" match-query label="Acme" />'));
    $this->assertStringNotContainsString('aria-current', Blade::render('<tk:switcher.item href="/clients/12" label="Initech" />'));
});

test('two switchers with the same items never share option ids', function () {
    $items = [['label' => 'Acme', 'href' => '/clients/1'], ['label' => 'Globex', 'href' => '/clients/2']];
    $html = Blade::render('<tk:switcher label="A" :items="$items" /><tk:switcher label="B" :items="$items" /><tk:listbox><tk:listbox.item wire:key="same">One</tk:listbox.item></tk:listbox><tk:listbox><tk:listbox.item wire:key="same">Two</tk:listbox.item></tk:listbox>', ['items' => $items]);

    preg_match_all('/<li[^>]*\sid="([^"]+)"[^>]*role="option"/', $html, $ids);

    $this->assertCount(6, $ids[1]);
    $this->assertSame($ids[1], array_unique($ids[1]));
});

test('switcher option links stay out of the tab order', function () {
    $html = Blade::render('<tk:switcher label="A" :items="[[\'label\' => \'Acme\', \'href\' => \'/clients/1\']]" /><tk:listbox.item href="/home" label="Home" />');

    $this->assertSame(2, preg_match_all('/<a[^>]*tabindex="-1"/', $html));
});
