<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('listbox aria attributes name the listbox, not its wrapper', function () {
    $html = tags(Blade::render('<tk:listbox aria-label="Fruits" aria-describedby="hint" :items="[\'a\' => \'A\']" />'));

    $this->assertMatchesRegularExpression('/<ul(?=[^>]*role="listbox")(?=[^>]*aria-label="Fruits")(?=[^>]*aria-describedby="hint")/', $html);
    $this->assertSame(1, substr_count($html, 'aria-label="Fruits"'));
});

test('the listbox focus outline gets a style of its own over outline-none', function () {
    $html = Blade::render('<tk:listbox label="Fruits" :searchable="false"><tk:listbox.item label="Apple" /></tk:listbox>');

    $this->assertMatchesRegularExpression('/role="listbox"/', $html);
    $this->assertStringContainsString('focus-visible:outline-solid', $html);
});
