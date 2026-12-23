<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

test('property shows its icon and value, named by its label and value', function () {
    $html = Blade::render('<tk:property label="Due date" icon="mdi:calendar" value="12/18/2026" />');

    $this->assertStringStartsWith('<button', trim($html));
    $this->assertStringContainsString('data-tallkit-property', $html);
    $this->assertStringNotContainsString('data-tallkit-property-empty', $html);
    $this->assertStringContainsString('<span class="sr-only">Due date: </span>12/18/2026', $html);
    $this->assertStringContainsString('data-tallkit-button-has-icon', $html);
    $this->assertStringContainsString('[:where(&)]:bg-transparent', $html);
});

test('property without a value invites to fill it, muted, with a plus', function () {
    $html = Blade::render('<tk:property label="Due date" icon="mdi:calendar" color="red" />');

    $this->assertStringContainsString('data-tallkit-property-empty', $html);
    $this->assertStringContainsString('[:where(&)]:text-zinc-500', $html);
    $this->assertStringContainsString('M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6z', $html);
    $this->assertStringContainsString('Due date', $html);
    $this->assertStringNotContainsString('sr-only', $html);
    $this->assertStringNotContainsString('tallkit-color-red', $html);
    $this->assertStringContainsString('Add a date', Blade::render('<tk:property label="Due date" placeholder="Add a date" />'));
});

test('property colors its value and escapes it', function () {
    $html = Blade::render('<tk:property label="Due date" value="<b>late</b>" color="red" />');

    $this->assertStringContainsString('tallkit-color-red', $html);
    $this->assertStringContainsString('&lt;b&gt;late&lt;/b&gt;', $html);
    $this->assertStringContainsString('<span class="sr-only">Assignee: </span><b>Ana</b>', Blade::render('<tk:property label="Assignee"><x-slot:value><b>Ana</b></x-slot:value></tk:property>'));
});

test('property readonly is plain text, without a button or a plus', function () {
    $filled = Blade::render('<tk:property label="Priority" value="High" color="red" readonly />');
    $empty = Blade::render('<tk:property label="Priority" readonly />');

    $this->assertStringStartsWith('<span', trim($filled));
    $this->assertStringNotContainsString('<button', $filled);
    $this->assertStringNotContainsString('readonly', $filled);
    $this->assertStringContainsString('<span class="sr-only">Priority: </span>High', $filled);
    $this->assertStringContainsString('tallkit-color-red', $filled);
    $this->assertStringContainsString('[:where(&)]:text-zinc-800', Blade::render('<tk:property label="Priority" value="High" readonly />'));
    $this->assertStringContainsString('[:where(&)]:text-zinc-500', $empty);
    $this->assertStringNotContainsString('<svg', $empty);
});

test('property with content opens it in a dropdown', function () {
    $html = Blade::render('<tk:property label="Priority" value="High" position="top" dropdown:class="w-full"><tk:menu><tk:menu.item>Low</tk:menu.item></tk:menu></tk:property>');

    $this->assertMatchesRegularExpression('/<div[^>]*x-data="popover\([^"]*top[^>]*data-tallkit-dropdown[^>]*class="inline-flex w-full"/s', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*data-tallkit-property.*role="menu"/s', $html);
    $this->assertStringNotContainsString('dropdown:class', $html);
});

test('property group lines up its properties and wraps', function () {
    $html = Blade::render('<tk:property.group label="Details"><tk:property label="Priority" /></tk:property.group>');

    $this->assertMatchesRegularExpression('/<div(?=[^>]*role="group")(?=[^>]*aria-label="Details")(?=[^>]*class="flex flex-wrap items-center gap-1")[^>]*data-tallkit-property-group/', $html);
    $this->assertStringNotContainsString('role="group"', Blade::render('<tk:property.group />'));
});

test('property reads its value from the wire:model property', function () {
    Livewire::test(new class extends Component
    {
        public ?string $priority = 'High';

        public ?string $dueDate = null;

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:property label="Priority" wire:model="priority" />
                    <tk:property label="Due date" wire:model="dueDate" />
                </div>
            BLADE;
        }
    })
        ->assertSeeHtml('<span class="sr-only">Priority: </span>High')
        ->assertSeeHtml('data-tallkit-property-empty')
        ->assertDontSeeHtml('wire:model')
        ->set('dueDate', '2026-12-18')
        ->assertSeeHtml('<span class="sr-only">Due date: </span>2026-12-18');
});

test('property shows a list value joined, from wire:model or value', function () {
    Livewire::test(new class extends Component
    {
        public array $labels = ['Bug', 'UI'];

        public array $none = [];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:property label="Labels" wire:model="labels" />
                    <tk:property label="Empty" wire:model="none" />
                </div>
            BLADE;
        }
    })
        ->assertSeeHtml('<span class="sr-only">Labels: </span>Bug, UI')
        ->assertSeeHtml('data-tallkit-property-empty');

    $this->assertStringContainsString('</span>A &amp; B, C', Blade::render('<tk:property label="Tags" :value="collect([\'A & B\', \'\', \'C\'])" />'));
});
