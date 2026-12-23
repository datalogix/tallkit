<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('header takes its frame palette as color, with the same frame as variant', function () {
    foreach (['accent', 'inverse', 'blue'] as $value) {
        $html = Blade::render('<tk:header color="'.$value.'">A</tk:header>');

        $this->assertStringContainsString('tallkit-frame', $html);
        $this->assertSame(Blade::render('<tk:header variant="'.$value.'">A</tk:header>'), $html);
    }

    $this->assertSame(Blade::render('<tk:header variant="subtle">A</tk:header>'), Blade::render('<tk:header variant="subtle" color="unknown">A</tk:header>'));
});
