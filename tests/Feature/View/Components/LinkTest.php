<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('external link gets rel', function () {
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link external href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link target="_blank" href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="me noopener noreferrer"', Blade::render('<tk:link external rel="me" href="https://example.com">X</tk:link>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:link href="/x">X</tk:link>'));
});

test('unsafe link href is dropped', function () {
    $html = Blade::render('<tk:link href="javascript:alert(1)">X</tk:link>');

    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringNotContainsString('<a', $html);
});

test('a link with confirm follows only once confirmed', function () {
    $html = Blade::render('<tk:link href="/posts" confirm>Posts</tk:link>');

    $this->assertStringContainsString('x-on:click.prevent="$tallkit.confirm(', $html);
    $this->assertStringContainsString('(true && window.Livewire', $html);
    $this->assertStringNotContainsString('wire:navigate', $html);
    $this->assertStringContainsString('(false && window.Livewire', Blade::render('<tk:link href="/report.pdf" confirm>Report</tk:link>'));
    $this->assertStringNotContainsString('$tallkit.confirm', Blade::render('<tk:link href="/posts" confirm disabled>Posts</tk:link>'));
});
