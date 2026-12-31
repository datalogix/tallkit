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

test('highlightjs shows a spinner and an error only when their prefixes are given', function () {
    $plain = Blade::render('<tk:highlightjs code="x" />');

    $this->assertStringNotContainsString('isLoading()', $plain);
    $this->assertStringNotContainsString('isError()', $plain);

    $loading = Blade::render('<tk:highlightjs code="x" loadable:loading:class="size-10" />');

    $this->assertMatchesRegularExpression('/<template x-if="isLoading\(\)">\s*<[^>]*size-10/', $loading);
    $this->assertMatchesRegularExpression('/<pre[^>]*x-show="! isLoading\(\)"/', $loading);
    $this->assertStringNotContainsString('isError()', $loading);
    $this->assertStringNotContainsString('loading:class', $loading);

    $error = Blade::render('<tk:highlightjs code="x" loadable:error:class="xx-error" />');

    $this->assertMatchesRegularExpression('/<template x-if="isError\(\)">\s*<[^>]*xx-error/', $error);
    $this->assertStringContainsString('x-text="error?.message ?? error"', $error);
    $this->assertStringNotContainsString('isLoading()', $error);
});
