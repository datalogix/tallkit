<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\TALLKit;

test('nav menu label is translated in the visible text', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:nav.menu label="Next page"><tk:menu.item label="A" /></tk:nav.menu>');

    $this->assertStringNotContainsString('Next page', $html);
    $this->assertStringContainsString('Próxima página', $html);
});

test('nav item data beats the item prefix', function () {
    $html = Blade::render('<tk:nav :items="[[\'label\' => \'A\', \'href\' => \'/a\'], [\'label\' => \'B\']]" item:href="/default" />');

    $this->assertStringContainsString('href="/a"', $html);
    $this->assertSame(1, substr_count($html, 'href="/default"'));
});

test('pagination marks the current page and disables previous on the first', function () {
    $html = Blade::render('<tk:pagination :paginator="$paginator" />', [
        'paginator' => new LengthAwarePaginator(range(1, 10), 97, 10, 1),
    ]);

    $this->assertStringContainsString('aria-label="Pagination navigation"', $html);
    $this->assertStringNotContainsString('role="navigation"', $html);
    $tags = preg_replace('/\sclass="[^"]*"/', '', $html);

    $this->assertMatchesRegularExpression('/<button[^>]*aria-current="page"/', $tags);
    $this->assertMatchesRegularExpression('/<button(?=[^>]*"Previous page")(?=[^>]*aria-disabled="true")[^>]*\sdisabled="disabled"/', $tags);
});

test('per page in livewire has no visible label and goes back to page one', function () {
    Livewire::test(new class extends Component
    {
        public $perPage = 10;

        public function render()
        {
            return <<<'BLADE'
                <div><tk:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 97, 10, 8)" :per-page="[10, 50]" /></div>
            BLADE;
        }
    })
        ->assertDontSeeHtml('<label')
        ->assertDontSee('Per Page')
        ->assertSeeHtml('wire:model.live="perPage"')
        ->assertSeeHtml("\$wire.setPage(1, 'page')");
});

test('nav renders its indicator without livewire', function () {
    $installed = new \ReflectionProperty(TALLKit::class, 'livewireInstalled');
    $before = $installed->getValue();
    $installed->setValue(null, false);

    try {
        $html = Blade::render('<tk:nav :items="[[\'label\' => \'One\', \'href\' => \'/one\']]" />');
    } finally {
        $installed->setValue(null, $before);
    }

    $this->assertStringNotContainsString('@persist', $html);
    $this->assertStringContainsString('x-data="navIndicator(', $html);
});

test('nav persists its indicator with livewire unless persist is false', function () {
    $items = '[[\'label\' => \'One\', \'href\' => \'/one\']]';

    $this->assertStringContainsString('x-persist=', Blade::render('<tk:nav id="main" :items="'.$items.'" />'));

    $html = Blade::render('<tk:nav id="main" :items="'.$items.'" :persist="false" />');

    $this->assertStringNotContainsString('x-persist=', $html);
    $this->assertStringContainsString('x-data="navIndicator(', $html);
});

test('nav item hover background is fainter when the current item has a background', function () {
    $faint = 'hover:bg-zinc-800/5';

    $this->assertStringContainsString($faint, Blade::render('<tk:nav><tk:nav.item href="/a">A</tk:nav.item></tk:nav>'));
    $this->assertStringContainsString($faint, Blade::render('<tk:nav :indicator="false"><tk:nav.item href="/a">A</tk:nav.item></tk:nav>'));

    $html = Blade::render('<tk:nav indicator="line-bottom"><tk:nav.item href="/a">A</tk:nav.item></tk:nav>');

    $this->assertStringNotContainsString($faint, $html);
    $this->assertStringContainsString('hover:bg-zinc-800/10', $html);
});

test('nav group with a label shows a heading above its items', function () {
    $html = tags(Blade::render('<tk:nav><tk:nav.group label="Team"><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>'));

    $this->assertMatchesRegularExpression('/<div> <p '.app(TALLKit::class)->dataKey('heading').'="[^"]*" > Team <\/p> <div[^>]*><a[^>]*href="\/a"/', $html);
});

test('nav group without a label only wraps its items', function () {
    $html = tags(Blade::render('<tk:nav><tk:nav.group><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>'));

    $this->assertMatchesRegularExpression('/<div><a[^>]*href="\/a"/', $html);
    $this->assertStringNotContainsString(app(TALLKit::class)->dataKey('heading'), $html);
});

test('nav group stacks its items one per line', function (string $group) {
    $html = Blade::render('<tk:nav list>'.$group.'<tk:nav.item label="A" href="/a" /><tk:nav.item label="B" href="/b" /></tk:nav.group></tk:nav>');

    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*\\bflex-col\\b[^"]*"[^>]*>\\s*(<div[^>]*><\\/div>\\s*)?<a[^>]*href="\\/a"/', $html);
})->with([
    'plain' => '<tk:nav.group>',
    'labeled' => '<tk:nav.group label="Team">',
    'expandable' => '<tk:nav.group label="Team" expandable>',
]);

test('expandable nav group is an open disclosure with a trigger', function () {
    $html = Blade::render('<tk:nav><tk:nav.group label="Team" expandable collapse><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>');

    $this->assertMatchesRegularExpression('/x-data="disclosure"[^>]*data-open/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Team"/', $html);
    $this->assertStringContainsString('x-collapse', $html);
    $this->assertStringContainsString('href="/a"', $html);
    $this->assertStringNotContainsString('data-open', Blade::render('<tk:nav><tk:nav.group label="Team" expandable :expanded="false" /></tk:nav>'));
});

test('toc is a hidden nav named by its label with the default options', function () {
    $html = tags(Blade::render('<tk:toc id="contents" />'));

    $this->assertMatchesRegularExpression('/<nav wire:ignore.self x-data="toc\([^"]*\)" x-bind:hidden="! items.length" hidden aria-labelledby="contents-label" '.app(TALLKit::class)->dataKey('toc').'="[^"]*" id="contents"/', $html);
    $this->assertSame(['target' => 'main', 'levels' => [2, 3]], tocOptions($html));
    $this->assertMatchesRegularExpression('/<p[^>]*id="contents-label"[^>]*> On this page <\/p>/', $html);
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

function tocOptions(string $html): array
{
    preg_match('/x-data="toc\(JSON\.parse\(\'(.*?)\'\)\)"/', $html, $match);

    // The options are a JSON string inside a JS string literal, with quotes escaped as ".
    return json_decode(json_decode('"'.($match[1] ?? '').'"'), true) ?? [];
}

test('toc label is translated and false hides it but keeps the name', function () {
    app()->setLocale('pt_BR');

    $default = tags(Blade::render('<tk:toc />'));
    $hidden = tags(Blade::render('<tk:toc :label="false" />'));

    $this->assertStringContainsString('> Nesta página </p>', $default);
    $this->assertStringContainsString('aria-label="Nesta página"', $hidden);
    $this->assertStringNotContainsString('aria-labelledby', $hidden);
    $this->assertStringNotContainsString('<p', $hidden);
    $this->assertStringContainsString('> Contents </p>', tags(Blade::render('<tk:toc label="Contents" />')));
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
