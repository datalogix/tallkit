<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

test('empty text kbd and heading render nothing', function () {
    foreach (['<tk:kbd />', '<tk:heading />', '<tk:text />'] as $tag) {
        $this->assertSame('', trim(Blade::render($tag)), $tag);
    }

    $this->assertStringContainsString('>K<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="K" />')));
});

test('empty shows the default title and icon, without a border', function () {
    $html = Blade::render('<tk:empty />');

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-empty/', $html);
    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*No records found/', $html);
    $this->assertMatchesRegularExpression('/<p[^>]*class="[^"]*text-base[^"]*"[^>]*data-tallkit-heading/', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-empty[^>]*class="[^"]*border-dashed/', Blade::render('<tk:empty border="dashed" />'));
    $this->assertStringContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/<svg[^>]*aria-hidden="true"/', $html);
});

test('empty takes its texts, actions and no border or icon', function () {
    $html = Blade::render('<tk:empty :icon="false" title="None" description="Try again"><x-slot:actions><tk:button>New</tk:button></x-slot:actions></tk:empty>');

    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertStringNotContainsString('<svg', $html);
    $this->assertStringNotContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*None\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-text[^>]*>\s*Try again\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-button="data-tallkit-button"[^>]*>\s*New\s*</', $html);
});

test('empty puts no size attribute on an icon given as a slot', function () {
    $html = Blade::render('<tk:empty><x-slot:icon><span>I</span></x-slot:icon></tk:empty>');

    $this->assertMatchesRegularExpression('/<div\s+aria-hidden="true"[^>]*>\s*<span>I<\/span>/', $html);
    $this->assertStringNotContainsString(' size="', $html);
});

test('empty with search tells the term found nothing and links to the page without it', function () {
    request()->query->replace(['search' => '<b>zz</b>', 'page' => '2', 'sortBy' => 'name']);

    $html = Blade::render('<tk:empty search clear-search:class="xx-clear" />');

    $this->assertStringContainsString('No results for “&lt;b&gt;zz&lt;/b&gt;”', $html);
    $this->assertStringNotContainsString('<b>zz', $html);
    $this->assertStringContainsString('Clear search', $html);
    $this->assertStringContainsString('xx-clear', $html);
    $this->assertStringContainsString('href="'.url('/').'?sortBy=name"', $html);
    $this->assertStringNotContainsString(Blade::render('<tk:icon name="mdi:inbox-outline" />'), $html);

    $titled = Blade::render('<tk:empty search title="Nothing here" />');

    $this->assertStringContainsString('Nothing here', $titled);
    $this->assertStringContainsString('Clear search', $titled);

    $this->assertStringContainsString('No results for “abc”', Blade::render('<tk:empty term="abc" />'));
    $this->assertStringNotContainsString('Clear search', Blade::render('<tk:empty term="abc" />'));

    request()->query->replace([]);

    $plain = Blade::render('<tk:empty search />');

    $this->assertStringContainsString('No records found', $plain);
    $this->assertStringNotContainsString('Clear search', $plain);

    app()->setLocale('pt_BR');
    request()->query->replace(['q' => 'zz']);

    $this->assertStringContainsString('Nenhum resultado para “zz”', Blade::render('<tk:empty search="q" />'));
    $this->assertStringContainsString('Limpar busca', Blade::render('<tk:empty search="q" />'));
});

test('empty with search resets the livewire property it names', function () {
    Livewire::test(new class extends Component
    {
        public string $query = 'bia';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:empty search="query" /></div>
            BLADE;
        }
    })
        ->assertSee('No results for “bia”')
        ->assertSeeHtml('wire:click="$set(&#039;query&#039;, &#039;&#039;)"');
});

test('empty clear search hands the focus to the search box it names', function () {
    request()->query->replace(['q' => 'zz']);

    $html = Blade::render('<tk:empty search="q" />');

    $this->assertStringContainsString('data-tallkit-refocus="search"', $html);
    $this->assertStringContainsString('data-tallkit-refocus-search="q"', $html);
});

test('empty clear search link is never the current page', function () {
    request()->query->replace(['search' => 'zz']);

    $html = Blade::render('<tk:empty search />');

    $this->assertStringNotContainsString('aria-current', $html);
    $this->assertStringNotContainsString('data-current', $html);
});
