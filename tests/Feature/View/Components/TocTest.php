<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\TALLKit;

function tocOptions(string $html): array
{
    preg_match('/x-data="toc\(JSON\.parse\(\'(.*?)\'\)\)"/', $html, $match);

    // The options are a JSON string inside a JS string literal, with quotes escaped as ".
    return json_decode(json_decode('"'.($match[1] ?? '').'"'), true) ?? [];
}

test('toc is a hidden nav named by its label with the default options', function () {
    $html = tags(Blade::render('<tk:toc id="contents" />'));

    $this->assertMatchesRegularExpression('/<nav wire:ignore.self x-data="toc\([^"]*\)" x-bind:hidden="! items.length" hidden aria-labelledby="contents-label" '.app(TALLKit::class)->dataKey('toc').'="[^"]*" id="contents"/', $html);
    $this->assertSame(['target' => 'main', 'levels' => [2, 3]], tocOptions($html));
    $this->assertMatchesRegularExpression('/<p[^>]*id="contents-label"[^>]*>On this page<\/p>/', $html);
    $this->assertMatchesRegularExpression('/<ul wire:ignore\s*>\s*<template x-for="item in items" x-bind:key="item.id"\s*>/', $html);
    $this->assertStringContainsString('x-bind:aria-current="current === item.id ? \'location\' : null"', $html);
    $this->assertStringContainsString('x-on:click="go($event, item.id)"', $html);
});

test('toc reads its target and levels', function (string $levels, array $expected) {
    $html = Blade::render('<tk:toc target="#article" levels="'.$levels.'" />');

    $this->assertSame(['target' => '#article', 'levels' => $expected], tocOptions($html));
})->with([
    'numbers' => ['4,5', [4, 5]],
    'tags, unordered' => ['h3, h2', [2, 3]],
    'one level' => ['4', [4]],
    'invalid falls back' => ['9', [2, 3]],
]);

test('toc takes levels as an array', function () {
    $html = Blade::render('<tk:toc :levels="[3, 2, 2]" />');

    $this->assertSame([2, 3], tocOptions($html)['levels']);
});

test('toc label is translated and false hides it but keeps the name', function () {
    app()->setLocale('pt_BR');

    $default = tags(Blade::render('<tk:toc />'));
    $hidden = tags(Blade::render('<tk:toc :label="false" />'));

    $this->assertStringContainsString('>Nesta página</p>', $default);
    $this->assertStringContainsString('aria-label="Nesta página"', $hidden);
    $this->assertStringNotContainsString('aria-labelledby', $hidden);
    $this->assertStringNotContainsString('<p', $hidden);
    $this->assertStringContainsString('>Contents</p>', tags(Blade::render('<tk:toc label="Contents" />')));
});

test('toc size and prefixed attributes reach their parts', function () {
    $html = Blade::render('<tk:toc size="sm" class="sticky top-20" heading:class="uppercase" list:class="border-s" item:class="text-sky-600" />');

    $this->assertMatchesRegularExpression('/<nav[^>]*class="[^"]*\btext-xs\b[^"]*\bsticky top-20\b/', $html);
    $this->assertMatchesRegularExpression('/<p[^>]*class="[^"]*\buppercase\b/', $html);
    $this->assertMatchesRegularExpression('/<ul\s+wire:ignore\s+class="flex flex-col border-s"/', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*class="[^"]*\btext-sky-600\b/', $html);
    $this->assertStringNotContainsString('heading:class', $html);
    $this->assertStringNotContainsString('item:class', $html);
});
