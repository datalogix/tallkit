<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('the listbox focus outline gets a style of its own over outline-none', function () {
    $html = Blade::render('<tk:listbox label="Fruits" :searchable="false"><tk:listbox.item label="Apple" /></tk:listbox>');

    $this->assertMatchesRegularExpression('/role="listbox"/', $html);
    $this->assertStringContainsString('focus-visible:outline-solid', $html);
});
