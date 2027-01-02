<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

test('fab is a fixed round link named by its label, above the safe area', function () {
    $html = Blade::render('<tk:fab label="New task" href="/tasks/create" />');

    $this->assertMatchesRegularExpression('/<a[^>]*data-tallkit-fab/s', $html);
    $this->assertStringContainsString('aria-label="New task"', $html);
    $this->assertStringContainsString('href="/tasks/create"', $html);
    $this->assertStringContainsString('wire:navigate', $html);
    $this->assertStringContainsString('fixed end-4 bottom-[calc(1rem+env(safe-area-inset-bottom))]', $html);
    $this->assertStringContainsString('size-14', $html);
    $this->assertStringContainsString('rounded-full', $html);
    $this->assertStringContainsString('print:hidden', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*aria-hidden="true"[^>]*data-tallkit-fab-spacer/s', $html);
});

test('fab without href is a button and takes an action', function () {
    $html = Blade::render('<tk:fab label="New task" icon="mdi:pencil" wire:click="create" :spacer="false" />');

    $this->assertStringStartsWith('<button', trim($html));
    $this->assertStringContainsString('type="button" wire:click="create"', $html);
    $this->assertStringNotContainsString('fab-spacer', $html);
});

test('fab hides from a breakpoint up, spacer included', function () {
    $html = Blade::render('<tk:fab label="New task" href="/tasks/create" hide-from="lg" spacer:class="h-40" />');

    $this->assertSame(2, substr_count($html, 'lg:hidden'));
    $this->assertStringContainsString('h-40', $html);
    $this->assertStringNotContainsString('spacer:class', $html);
});

test('fab shows its label as a tooltip, says Add without one, and drops the tooltip with false', function () {
    $this->assertStringContainsString('data-tallkit-tooltip="New task"', Blade::render('<tk:fab label="New task" :spacer="false" />'));
    $this->assertMatchesRegularExpression('/aria-label="Add"[^>]*data-tallkit-tooltip="Add"|data-tallkit-tooltip="Add"[^>]*aria-label="Add"/s', Blade::render('<tk:fab :spacer="false" />'));
    $this->assertStringNotContainsString('data-tallkit-tooltip', Blade::render('<tk:fab label="New task" :tooltip="false" :spacer="false" />'));
});

test('fab needs a known breakpoint', function () {
    Blade::render('<tk:fab label="New task" hide-from="huge" />');
})->throws(ViewException::class, 'tk:fab');
