<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('highlightjs code gets the theme class', function () {
    $html = Blade::render('<tk:highlightjs class="rounded" code="x" />');

    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\bhljs\\b[^"]*"/', $html);
    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\brounded\\b/', $html);
});

test('highlightjs renders the code as escaped text, shown before and without the library', function () {
    $html = Blade::render('<tk:highlightjs :code="$code" language="html" />', ['code' => '<b>"bold"</b>']);

    $this->assertMatchesRegularExpression('/<code[^>]*>&lt;b&gt;&quot;bold&quot;&lt;\/b&gt;<\/code>/', $html);
    $this->assertStringNotContainsString('x-cloak', $html);
    $this->assertStringNotContainsString('<template', $html);
    $this->assertStringContainsString('x-data="highlightjs(', $html);
});

test('highlightjs decodes its slot once', function () {
    $html = Blade::render('<tk:highlightjs>&lt;button&gt;Save&lt;/button&gt;</tk:highlightjs>');

    $this->assertStringContainsString('>&lt;button&gt;Save&lt;/button&gt;</code>', $html);
});
