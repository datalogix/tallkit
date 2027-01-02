<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('composer slot is escaped once and required reaches the textarea', function () {
    $html = Blade::render('<tk:composer name="m" required>{{ $d }}</tk:composer>', ['d' => 'a & b "q"']);

    $this->assertStringNotContainsString('&amp;amp;', $html);
    $this->assertMatchesRegularExpression('/<textarea[^>]*\srequired/', withoutClasses($html));
    $this->assertDoesNotMatchRegularExpression('/role="group"[^>]*\srequired/', withoutClasses($html));
});
