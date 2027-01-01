<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('command modal shows default trigger for a slot without content', function () {
    $html = Blade::render('<tk:command.modal trigger:class="trigger-x">{{-- note --}}</tk:command.modal>');

    $this->assertStringContainsString('Search', $html);
    $this->assertStringContainsString('trigger-x', $html);

    $custom = Blade::render('<tk:command.modal :focus-on-open="false" :close-on-select="false"><button>Mine</button></tk:command.modal>');

    $this->assertStringContainsString('Mine', $custom);
    $this->assertStringNotContainsString('x-on:opened', $custom);
    $this->assertStringNotContainsString('x-on:selected', $custom);
});

test('command modal default trigger shows its shortcut', function () {
    $html = Blade::render('<tk:command.modal shortcut="mod.k" />');

    $this->assertMatchesRegularExpression('/<kbd[^>]*>.*⌘K.*Ctrl K.*<\/kbd>/s', $html);
    $this->assertStringContainsString('mod.k', $html);

    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal shortcut="mod.k" trigger:kbd="" />'));
    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal />'));
    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal shortcut="mod.k"><button>Mine</button></tk:command.modal>'));
});

test('the command palette in a modal shrinks to the viewport', function () {
    $html = Blade::render('<tk:command.modal><tk:listbox.item>One</tk:listbox.item></tk:command.modal>');

    $this->assertStringContainsString('[:where(&)]:w-md [:where(&)]:max-w-full', $html);
});

test('the command search keeps a focus outline, drawn inside the panel', function () {
    $html = Blade::render('<tk:command><tk:listbox.item>A</tk:listbox.item></tk:command>');

    preg_match('/<div[^>]*data-tallkit-field-control="[^"]*"[^>]*class="([^"]*)"/', $html, $wrapper);
    $this->assertStringContainsString('-outline-offset-2!', $wrapper[1]);
    $this->assertStringNotContainsString('outline-none', $wrapper[1]);
});
