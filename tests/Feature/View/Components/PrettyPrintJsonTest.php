<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('pretty print json decodes its slot and has a single x html', function () {
    $html = Blade::render('<tk:pretty-print-json>{{ $json }}</tk:pretty-print-json>', ['json' => json_encode(['a' => '<b>'])]);

    $this->assertStringNotContainsString('&amp;quot;', $html);
    $this->assertSame(1, substr_count($html, 'x-html='));

    $this->assertSame(1, substr_count(Blade::render('<tk:fetchable :data="[\'a\' => 1]" />'), 'x-html='));
});

test('pretty print json renders the data as indented text, shown before and without the library', function () {
    $html = Blade::render('<tk:pretty-print-json :data="[\'a\' => \'<b>\', \'n\' => 1]" />');

    $this->assertStringContainsString(">{\n    &quot;a&quot;: &quot;&lt;b&gt;&quot;,\n    &quot;n&quot;: 1\n}</pre>", $html);
    $this->assertStringNotContainsString('x-cloak', $html);
});

test('pretty print json shows a string that is not json as it is', function () {
    $html = Blade::render('<tk:pretty-print-json data="not json" />');

    $this->assertStringContainsString('>not json</pre>', $html);
});

test('pretty print json leaves the content to an x-html given on the tag', function () {
    $html = Blade::render('<tk:fetchable :data="[\'a\' => 1]" />');

    $this->assertMatchesRegularExpression('/<pre[^>]*x-html="render\(data\)"[^>]*><\/pre>/', $html);
});

test('pretty print json shows a spinner and an error only when their prefixes are given', function () {
    $plain = Blade::render('<tk:pretty-print-json data="{}" />');

    $this->assertStringNotContainsString('isLoading()', $plain);
    $this->assertStringNotContainsString('isError()', $plain);

    $loading = Blade::render('<tk:pretty-print-json data="{}" loadable:loading:class="size-10" />');

    $this->assertMatchesRegularExpression('/<template x-if="isLoading\(\)">\s*<[^>]*size-10/', $loading);
    $this->assertMatchesRegularExpression('/<pre[^>]*x-show="! isLoading\(\)"/', $loading);

    $error = Blade::render('<tk:pretty-print-json data="{}" loadable:error:class="xx-error" />');

    $this->assertMatchesRegularExpression('/<template x-if="isError\(\)">\s*<[^>]*xx-error/', $error);
});
