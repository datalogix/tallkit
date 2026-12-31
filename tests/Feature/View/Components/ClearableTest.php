<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('clearable label zero has no tooltip', function () {
    $this->assertStringNotContainsString('Clear input', Blade::render('<tk:clearable label="0" />'));
});

test('clearable shows the button and clearable:label names it, the old string label still read', function () {
    $label = fn (string $tag) => withoutClasses(Blade::render($tag));

    $this->assertMatchesRegularExpression('/x-data="clearable\(null\)"[^>]*>.*?Remove/s', $label('<tk:input name="q" clearable clearable:label="Remove" />'));
    $this->assertStringContainsString('Remove', $label('<tk:input name="q" clearable="Remove" />'));
    $this->assertStringNotContainsString('x-data="clearable(', $label('<tk:input name="q" clearable:label="Remove" />'));
    $this->assertStringNotContainsString('x-data="clearable(', $label('<tk:input name="q" clearable="false" />'));
    $this->assertStringContainsString('Clear input', $label('<tk:input name="q" clearable="true" />'));

    $this->assertStringContainsString('Erase', $label('<tk:date-picker name="d" clearable:label="Erase" />'));
    $this->assertStringContainsString('Erase', $label('<tk:date-picker name="d" clearable="Erase" />'));
    $this->assertStringNotContainsString('x-data="clearable(', $label('<tk:date-picker name="d" clearable="false" />'));
    $this->assertStringContainsString('Erase', $label('<tk:color-picker name="c" clearable:label="Erase" />'));
    $both = $label('<tk:color-picker name="c" input clearable clearable:label="Erase" />');
    $this->assertSame(2, substr_count($both, 'x-data="clearable('));
    $this->assertGreaterThanOrEqual(2, substr_count($both, 'Erase'));
});
