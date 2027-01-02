<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\Livewire;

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

test('pagination outside livewire links its pages without a livewire action', function () {
    config(['app.debug' => true]);
    Log::spy();

    $html = Blade::render('<tk:pagination :paginator="$paginator" />', [
        'paginator' => new LengthAwarePaginator(range(1, 10), 97, 10, 5),
    ]);

    $this->assertStringContainsString('page=6"', $html);
    $this->assertStringNotContainsString('wire:click', $html);
    Log::shouldNotHaveReceived('warning');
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

test('simple pagination shows the page and the page size beside its buttons', function () {
    $paginator = new Paginator(range(1, 15), 15, 2);
    $paginator->hasMorePagesWhen(true);

    $html = Blade::render('<tk:pagination :paginator="$paginator" :per-page="[15, 30]" />', ['paginator' => $paginator]);

    $this->assertStringContainsString('Page 2', $html);
    $this->assertStringContainsString('aria-label="Items per page"', $html);
    $this->assertStringContainsString('Previous page', $html);
    $this->assertStringContainsString('Next page', $html);
    $this->assertStringContainsString('data-tallkit-pagination-container', $html);

    $bare = Blade::render('<tk:pagination :paginator="$paginator" :total="false" />', ['paginator' => $paginator]);

    $this->assertStringNotContainsString('Page 2', $bare);
    $this->assertStringNotContainsString('Items per page', $bare);
    $this->assertStringContainsString('Next page', $bare);

    $single = new Paginator(range(1, 3), 15, 1);

    $sized = Blade::render('<tk:pagination :paginator="$paginator" :per-page="[15, 30]" />', ['paginator' => $single]);

    $this->assertStringContainsString('Page 1', $sized);
    $this->assertStringContainsString('aria-label="Items per page"', $sized);
    $this->assertStringNotContainsString('Items per page', Blade::render('<tk:pagination :paginator="$paginator" />', ['paginator' => $single]));
});

test('simple pagination binds the page size in livewire', function () {
    Livewire::test(new class extends Component
    {
        public $perPage = 15;

        public function render()
        {
            return <<<'BLADE'
                <div><tk:pagination :paginator="(new \Illuminate\Pagination\Paginator(range(1, 15), 15, 1))->hasMorePagesWhen(true)" :per-page="[15, 30]" /></div>
            BLADE;
        }
    })
        ->assertSee('Page 1')
        ->assertSeeHtml('wire:model.live="perPage"');
});

test('pagination keeps the document order in right-to-left pages and flips its arrows', function () {
    $html = Blade::render('<tk:pagination :paginator="$paginator" />', ['paginator' => new LengthAwarePaginator(range(1, 10), 97, 10, 3)]);

    $this->assertStringNotContainsString('rtl:flex-row-reverse', $html);
    $this->assertSame(4, substr_count($html, 'rtl:-scale-x-100'));
});
