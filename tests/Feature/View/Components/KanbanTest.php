<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('kanban columns sort their cards in one group and name them', function () {
    $html = Blade::render('<tk:kanban><tk:kanban.column key="todo" heading="To do" :count="2"><tk:kanban.card key="1">A</tk:kanban.card><tk:kanban.card key="2" as="button">B</tk:kanban.card></tk:kanban.column></tk:kanban>');

    $this->assertStringContainsString('x-data="kanban(', $html);
    $this->assertStringContainsString('x-sort="typeof moved === &#039;undefined&#039; || moved($item, $position, ', $html);
    $this->assertStringContainsString('x-sort:config="typeof group === &#039;undefined&#039; ? {} : { group }"', $html);
    $this->assertStringNotContainsString('x-sort:group', $html);
    $this->assertStringContainsString("x-sort:item=\"'1'\"", $html);
    $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*data-tallkit-kanban-card|<button[^>]*data-tallkit-kanban-card[^>]*type="button"/', $html);
    $this->assertMatchesRegularExpression('/<h3[^>]*>\s*To do\s*<\/h3>/', $html);
});
