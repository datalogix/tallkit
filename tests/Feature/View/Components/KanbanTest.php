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

test('kanban cards with a key move with the keyboard inside a board', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:kanban><tk:kanban.column key="todo" heading="To do"><tk:kanban.card key="1">Write the docs</tk:kanban.card><tk:kanban.card key="2" as="button">B</tk:kanban.card><tk:kanban.card key="3" aria-label="Third">C</tk:kanban.card><tk:kanban.card>No key</tk:kanban.card></tk:kanban.column></tk:kanban>');

    preg_match_all('/<(?:div|button)\s[^>]*data-tallkit-kanban-card="[^>]*>/', $html, $cards);
    [$div, $button, $labelled, $unkeyed] = $cards[0];

    preg_match('/\bid="([^"]+)"/', $div, $id);
    $this->assertStringContainsString('tallkit-kanban-card-1', $id[1]);
    $this->assertStringContainsString('aria-labelledby="'.$id[1].'"', $div);
    $this->assertStringContainsString('tabindex="0"', $div);
    $this->assertStringContainsString('role="group"', $div);
    $this->assertStringContainsString('data-tallkit-kanban-key="1"', $div);
    $this->assertStringContainsString('aria-description="Pressione Espaço para pegar o cartão', $div);

    $this->assertStringContainsString('data-tallkit-kanban-key="2"', $button);
    $this->assertStringContainsString('aria-description=', $button);
    $this->assertStringNotContainsString('tabindex', $button);
    $this->assertStringNotContainsString('role=', $button);
    $this->assertStringNotContainsString('aria-labelledby', $button);

    $this->assertStringContainsString('aria-label="Third"', $labelled);
    $this->assertStringNotContainsString('aria-labelledby', $labelled);
    $this->assertStringNotContainsString(' id=', $labelled);

    foreach (['tabindex', 'role=', 'aria-description', 'data-tallkit-kanban-key', ' id='] as $missing) {
        $this->assertStringNotContainsString($missing, $unkeyed);
    }

    $this->assertMatchesRegularExpression('/data-tallkit-kanban-cards[^>]*data-tallkit-kanban-key="todo"|data-tallkit-kanban-key="todo"[^>]*data-tallkit-kanban-cards/', $html);
    $this->assertStringContainsString('movido para :column', $html);
    $this->assertStringNotContainsString('board=', $html);
});

test('kanban cards keep their own id and description, and stay put without a board', function () {
    $html = Blade::render('<tk:kanban><tk:kanban.column key="a"><tk:kanban.card key="1" id="task-1" aria-description="Drag me">A</tk:kanban.card></tk:kanban.column></tk:kanban>');

    $this->assertStringContainsString('id="task-1"', $html);
    $this->assertStringContainsString('aria-labelledby="task-1"', $html);
    $this->assertStringContainsString('aria-description="Drag me"', $html);

    $lone = Blade::render('<tk:kanban.column key="a"><tk:kanban.card key="1">A</tk:kanban.card></tk:kanban.column>');

    $this->assertStringNotContainsString('tabindex', $lone);
    $this->assertStringNotContainsString('aria-description', $lone);
    $this->assertStringNotContainsString('data-tallkit-kanban-key="1"', $lone);
});

test('a kanban column is a tinted surface for its subtle texts', function () {
    $html = Blade::render('<tk:kanban.column heading="Todo" subheading="Next sprint" empty />');

    $this->assertMatchesRegularExpression('/<section[^>]*\[--tallkit-subtle:var\(--color-zinc-600\)\] \[--tallkit-subtle-dark:var\(--color-zinc-300\)\]/', $html);
    $this->assertStringContainsString('[:where(&)]:text-[color:var(--tallkit-subtle,var(--color-zinc-500))]', $html);
});

test('a kanban card button wraps its header and footer in spans', function () {
    $html = Blade::render("<tk:kanban.card as=\"button\">\n<x-slot:header>H</x-slot:header>\nBody\n<x-slot:footer>F</x-slot:footer>\n</tk:kanban.card>");

    $this->assertDoesNotMatchRegularExpression('/<div[\s>]/', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*block[^"]*mb-2[^"]*"[^>]*>\s*H\s*<\/span>/', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*class="mb-2"[^>]*>\s*H\s*<\/div>/', Blade::render("<tk:kanban.card>\n<x-slot:header>H</x-slot:header>\nBody\n</tk:kanban.card>"));
});
