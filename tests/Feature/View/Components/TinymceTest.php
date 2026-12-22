<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('tinymce title from a slot label has no tags', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:tinymce name="e">
            <x-slot:label>Body <b>x</b></x-slot:label>
        </tk:tinymce>
        BLADE);

    $this->assertStringNotContainsString('<b>', $html);
    $this->assertStringContainsString('Body x', html_entity_decode($html));
});
