<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('confirm is an alertdialog with overridable buttons', function () {
    $html = Blade::render('<tk:modal.confirm name="c" title="Sure?" cancel:label="Nope" />');

    $this->assertStringContainsString('role="alertdialog"', $html);
    $this->assertStringContainsString('Nope', $html);
    $this->assertStringContainsString('autofocus', $html);
});
