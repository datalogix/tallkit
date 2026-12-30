<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('kanban columns sort their cards in one group and name them', function () {
    $html = Blade::render('<tk:kanban><tk:kanban.column key="todo" heading="To do" :count="2"><tk:kanban.card key="1">A</tk:kanban.card><tk:kanban.card key="2" as="button">B</tk:kanban.card></tk:kanban.column></tk:kanban>');

    $this->assertStringContainsString('x-data="kanban(', $html);
    $this->assertStringContainsString('x-sort="typeof moved === &#039;undefined&#039; || moved($item, $position, ', $html);
    $this->assertStringContainsString('x-sort:config="{ animation: matchMedia(&#039;(prefers-reduced-motion: reduce)&#039;).matches ? 0 : 150, ...(typeof group === &#039;undefined&#039; ? {} : { group }) }"', $html);
    $this->assertStringNotContainsString('x-sort:group', $html);
    $this->assertStringContainsString("x-sort:item=\"'1'\"", $html);
    $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*data-tallkit-kanban-card|<button[^>]*data-tallkit-kanban-card[^>]*type="button"/', $html);
    $this->assertMatchesRegularExpression('/<h3[^>]*>\s*To do\s*<\/h3>/', $html);
});

test('kanban column shows its empty state under the list of cards, hidden by css when a card is in it', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:kanban.column key="todo" empty empty:class="p-8"><tk:kanban.card key="1">A</tk:kanban.card></tk:kanban.column>');

    $this->assertStringContainsString('[&:has([data-tallkit-kanban-card]:not(.sortable-fallback))>[data-tallkit-kanban-empty]]:hidden', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-kanban-cards[^>]*>.*?<\/div>\s*<p[^>]*pointer-events-none[^>]*data-tallkit-kanban-empty[^>]*>Nenhum cartão<\/p>/s', $html);
    $this->assertMatchesRegularExpression('/<p[^>]*class="[^"]* p-8"[^>]*data-tallkit-kanban-empty/', $html);
    $this->assertStringNotContainsString('empty:class', $html);
    $this->assertStringNotContainsString('tabindex', $html);
});

test('kanban column empty state takes a text, a slot or nothing', function () {
    $text = Blade::render('<tk:kanban.column empty="Drag a task here &amp; drop it" />');
    $this->assertMatchesRegularExpression('/data-tallkit-kanban-empty[^>]*>Drag a task here &amp; drop it<\/p>/', $text);

    $slot = Blade::render('<tk:kanban.column><x-slot:empty><strong>Nothing yet</strong></x-slot:empty></tk:kanban.column>');
    $this->assertMatchesRegularExpression('/data-tallkit-kanban-empty[^>]*><strong>Nothing yet<\/strong><\/p>/', $slot);

    foreach (['<tk:kanban.column />', '<tk:kanban.column :empty="false" />', '<tk:kanban.column empty="" />'] as $view) {
        $html = Blade::render($view);
        $this->assertStringNotContainsString('data-tallkit-kanban-empty', $html);
        $this->assertStringNotContainsString('grid-area', $html);
    }
});

test('kanban group is the same on every render', function () {
    $render = function () {
        app()->forgetScopedInstances();

        return Blade::render('<tk:kanban />');
    };

    expect($render())->toContain('tallkit-kanban-1')->toBe($render());
});
