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

test('pagination action replaces the livewire pagination calls of every button', function () {
    Livewire::test(new class extends Component
    {
        public $perPage = 10;

        public function render()
        {
            return <<<'BLADE'
                <div><tk:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 97, 10, 8)" action="go(:page)" :per-page="[10, 50]" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('wire:click="go(1)"')
        ->assertSeeHtml('wire:click="go(7)"')
        ->assertSeeHtml('wire:click="go(9)"')
        ->assertSeeHtml('wire:click="go(10)"')
        ->assertSeeHtml('$wire.go(1)')
        ->assertDontSeeHtml('setPage(')
        ->assertDontSeeHtml('previousPage(')
        ->assertDontSeeHtml('nextPage(');
});

test('pagination jump sends the typed page through the action, setPage or the url', function () {
    Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
                <div><tk:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 97, 10, 8)" action="go(:page)" jump /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('aria-label="Page"')
        ->assertSeeHtml('max="10"')
        ->assertSeeHtml('value="8"')
        ->assertSeeHtml('Math.min(Math.max(parseInt($el.value, 10) || 1, 1), 10)')
        ->assertSeeHtml('$wire.go(page)');

    Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
                <div><tk:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 97, 10, 8)" jump /></div>
            BLADE;
        }
    })->assertSee("\$wire.setPage(page, 'page')");

    $html = html_entity_decode(Blade::render('<tk:pagination :paginator="$paginator" jump />', [
        'paginator' => new LengthAwarePaginator(range(1, 10), 97, 10, 8),
    ]), ENT_QUOTES);

    $this->assertStringContainsString("url.searchParams.set('page', page)", $html);
    $this->assertStringNotContainsString('$wire', $html);
});

test('pagination inside a form with an action keeps its own calls', function () {
    Livewire::test(new class extends Component
    {
        public $perPage = 10;

        public function render()
        {
            return <<<'BLADE'
                <div><tk:form action="search"><tk:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 97, 10, 8)" :per-page="[10, 50]" jump /></tk:form></div>
            BLADE;
        }
    })
        ->assertSeeHtml('wire:click="setPage(7, &#039;page&#039;)"')
        ->assertSeeHtml('$wire.setPage(page,')
        ->assertDontSeeHtml('wire:click="search"')
        ->assertDontSeeHtml('$wire.search');
});

test('pagination jump is keyed by the page and has a scope outside livewire', function () {
    $html = Blade::render('<tk:pagination :paginator="$paginator" :per-page="[10, 50]" jump />', [
        'paginator' => new LengthAwarePaginator(range(1, 10), 97, 10, 8),
    ]);

    $this->assertStringContainsString('wire:key="page-jump-8"', $html);
    $this->assertSame(2, substr_count($html, 'x-data'));
});

test('pagination jump reads as one translated sentence and needs more than one page', function () {
    app()->setLocale('pt_BR');

    $text = preg_replace('/\s+/', ' ', strip_tags(Blade::render('<tk:pagination :paginator="$paginator" jump />', [
        'paginator' => new LengthAwarePaginator([1], 1234, 1, 8),
    ])));

    $this->assertStringContainsString('Página de 1.234', $text);
    $this->assertStringContainsString('Mostrando 8 a 8 de 1.234 resultados', $text);

    $html = Blade::render('<tk:pagination :paginator="$paginator" jump />', [
        'paginator' => new LengthAwarePaginator(range(1, 3), 3, 10, 1),
    ]);

    $this->assertStringNotContainsString('type="number"', $html);
});

test('pagination total count shows only the count after the page size', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:pagination :paginator="$paginator" :per-page="[10, 50]" total="count" />', [
        'paginator' => new LengthAwarePaginator(range(1, 10), 1234, 10, 2),
    ]);
    $text = preg_replace('/\s+/', ' ', strip_tags($html));

    $this->assertStringContainsString('1.234 resultados', $text);
    $this->assertStringNotContainsString('Mostrando', $text);
    $this->assertStringNotContainsString('Total:', $text);
    $this->assertGreaterThan(strpos($html, 'aria-label="Itens por página"'), strpos($html, '1.234'));
});

test('pagination keeps the page size select on a single page with rows', function () {
    $render = fn (int $total, ?array $perPage) => Blade::render('<tk:pagination :paginator="$paginator" :per-page="$perPage" />', [
        'paginator' => new LengthAwarePaginator(range(1, min($total, 10)), $total, 10, 1),
        'perPage' => $perPage,
    ]);

    $this->assertStringContainsString('aria-label="Items per page"', $render(3, [10, 50]));
    $this->assertStringContainsString('aria-label="Pagination navigation"', $render(3, [10, 50]));
    $this->assertStringNotContainsString('aria-label="Pagination navigation"', $render(3, null));
    $this->assertStringNotContainsString('aria-label="Items per page"', $render(0, [10, 50]));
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

test('pagination total false hides the total of a single page', function () {
    $paginator = new LengthAwarePaginator([1, 2], 2, 10, 1);

    $this->assertStringContainsString('Total', Blade::render('<tk:pagination :$paginator />', ['paginator' => $paginator]));
    $this->assertStringNotContainsString('Total', Blade::render('<tk:pagination :$paginator :total="false" />', ['paginator' => $paginator]));
    $this->assertStringNotContainsString('Total', Blade::render('<tk:pagination :paginator="[1, 2]" :total="false" />'));
});

test('pagination jump labels use the neutral text color', function () {
    $html = Blade::render('<tk:pagination :$paginator jump />', ['paginator' => new LengthAwarePaginator([1], 97, 10, 2)]);

    $this->assertMatchesRegularExpression('/class="[^"]* text-zinc-700 dark:text-white\/80"[^>]*>\s*Page\s*</', $html);
});
