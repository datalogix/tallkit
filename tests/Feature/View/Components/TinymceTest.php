<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('tinymce renders a slot label as HTML and its title has no tags', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:tinymce name="e">
            <x-slot:label>Body <b>x</b></x-slot:label>
        </tk:tinymce>
        BLADE);

    $this->assertStringContainsString('Body <b>x</b>', $html);
    $this->assertStringNotContainsString('&lt;b&gt;', $html);
    $this->assertStringContainsString('Body x', html_entity_decode($html));
});

test('tinymce without a label names its frame in the app locale', function () {
    app()->setLocale('pt_BR');

    $this->assertStringContainsString('Área de texto rico', withoutUnicodeEscapes(html_entity_decode(Blade::render('<tk:tinymce />'))));
});
