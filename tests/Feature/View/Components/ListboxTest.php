<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('listbox aria attributes name the listbox, not its wrapper', function () {
    $html = tags(Blade::render('<tk:listbox aria-label="Fruits" aria-describedby="hint" :items="[\'a\' => \'A\']" />'));

    $this->assertMatchesRegularExpression('/<ul(?=[^>]*role="listbox")(?=[^>]*aria-label="Fruits")(?=[^>]*aria-describedby="hint")/', $html);
    $this->assertSame(1, substr_count($html, 'aria-label="Fruits"'));
});
