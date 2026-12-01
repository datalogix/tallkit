<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    View::share('errors', new ViewErrorBag);
});

dataset('components', fn () => [
    'tiptap' => ['<tk:tiptap name="f" wire:key="k-1" />'],
    'quill' => ['<tk:quill name="f" wire:key="k-1" />'],
    'tinymce' => ['<tk:tinymce name="f" wire:key="k-1" />'],
    'editorjs' => ['<tk:editorjs name="f" wire:key="k-1" />'],
    'chart' => ['<tk:chart wire:key="k-1" />'],
    'full-calendar' => ['<tk:full-calendar wire:key="k-1" />'],
    'highlightjs' => ['<tk:highlightjs code="a" wire:key="k-1" />'],
    'pretty-print-json' => ['<tk:pretty-print-json :data="[1]" wire:key="k-1" />'],
    'calendar' => ['<tk:calendar name="f" wire:key="k-1" />'],
    'time-picker' => ['<tk:time-picker name="f" wire:key="k-1" />'],
    'time-picker input trigger' => ['<tk:time-picker name="f" trigger="input" wire:key="k-1" />'],
    'otp' => ['<tk:otp name="f" wire:key="k-1" />'],
    'composer' => ['<tk:composer name="f" wire:key="k-1" />'],
    'slider' => ['<tk:slider name="f" wire:key="k-1" />'],
    'combobox' => ['<tk:combobox name="f" wire:key="k-1" />'],
    'combobox input trigger' => ['<tk:combobox name="f" trigger="input" wire:key="k-1" />'],
    'date-picker' => ['<tk:date-picker name="f" wire:key="k-1" />'],
    'date-picker input trigger' => ['<tk:date-picker name="f" trigger="input" wire:key="k-1" />'],
    'color-picker' => ['<tk:color-picker name="f" wire:key="k-1" />'],
    'color-picker button trigger' => ['<tk:color-picker name="f" trigger="button" wire:key="k-1" />'],
    'color-picker button' => ['<tk:color-picker.button name="f" wire:key="k-1" />'],
    'autocomplete' => ['<tk:autocomplete name="f" wire:key="k-1" />'],
    'listbox' => ['<tk:listbox :items="[\'a\']" wire:key="k-1" />'],
    'credit-card' => ['<tk:credit-card name="f" wire:key="k-1" />'],
    'upload' => ['<tk:upload name="f" wire:key="k-1" />'],
]);

test('the wire key goes on the alpine root', function (string $template) {
    $html = preg_replace(['/\s+/', '/ class="[^"]*"/', '/<!--.*?-->/'], [' ', '', ''], Blade::render($template));

    // The Alpine root keeps its state; the outer element gets the key too, though @foreach rows still need a keyed wrapper.
    $this->assertMatchesRegularExpression('/<[a-z-]+(?=[^>]*\swire:key="k-1")(?=[^>]*\sx-data=)[^>]*>/', $html);
    $this->assertMatchesRegularExpression('/^\s*<[a-z-]+(?:[^>"]|"[^"]*")*\swire:key="k-1"/', $html, $html);
})->with('components');

// Livewire's own wire:key precompiler must see the tk: tag already compiled, as it sees an x- component.
test('a literal wire key in a loop reaches each component', function () {
    $html = Blade::render('@foreach ([1, 2] as $i)<tk:combobox name="f" wire:key="row-{{ $i }}" />@endforeach');

    $this->assertStringContainsString('wire:key="row-1"', $html);
    $this->assertStringContainsString('wire:key="row-2"', $html);
    $this->assertStringNotContainsString('currentLoop', $html);
});
