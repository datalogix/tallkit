<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('code renders a highlighted block without a header by default', function () {
    $html = Blade::render('<tk:code :code="$code" language="php" />', ['code' => '<?php echo 1;']);

    $this->assertStringContainsString('<figure', $html);
    $this->assertStringContainsString(TALLKit::dataKey('code'), $html);
    $this->assertStringContainsString('x-data="highlightjs(', $html);
    $this->assertStringNotContainsString('<figcaption', $html);
});

test('code shows a title and a copy button with the code as content', function () {
    $html = Blade::render('<tk:code title="counter.php" copyable :code="$code" />', ['code' => "line 1\nline 2"]);

    $this->assertMatchesRegularExpression('/<figcaption[^>]*>.*counter\.php/s', $html);
    $this->assertStringContainsString(TALLKit::dataKey('copyable-content')."=\"line 1\nline 2\"", $html);
});

test('code without highlight is a plain escaped pre', function () {
    $html = Blade::render('<tk:code :highlight="false">&lt;b&gt;tk:badge&lt;/b&gt;</tk:code>');

    $this->assertMatchesRegularExpression('/<pre\s+dir="ltr"[^>]*><code/', $html);
    $this->assertStringContainsString('&lt;b&gt;tk:badge&lt;/b&gt;', $html);
    $this->assertStringNotContainsString('highlightjs', $html);
});

test('code collapses past max lines with an expand button', function () {
    $short = Blade::render('<tk:code max-lines="3" :code="$code" />', ['code' => "1\n2\n3"]);
    $long = Blade::render('<tk:code max-lines="3" :code="$code" />', ['code' => "1\n2\n3\n4"]);

    $this->assertStringNotContainsString('max-height', $short);
    $this->assertStringContainsString('max-height: calc(3 * 1.5rem + 1.5rem)', $long);
    $this->assertMatchesRegularExpression('/aria-controls="(tallkit-code-[^"]+)"/', $long);
    $this->assertStringContainsString('x-bind:aria-expanded="expanded"', $long);
});

test('code leaves out the header for an empty actions slot', function () {
    $html = Blade::render('<tk:code :code="$code"><x-slot:actions></x-slot:actions></tk:code>', ['code' => 'echo 1;']);

    $this->assertStringNotContainsString('<figcaption', $html);
});

test('code blocks tell the script their name, to be reached with the keyboard when they scroll sideways', function () {
    $plain = withoutUnicodeEscapes(html_entity_decode(Blade::render('<tk:code :highlight="false" title="app.php">echo 1;</tk:code>')));
    $highlighted = withoutUnicodeEscapes(html_entity_decode(Blade::render('<tk:code language="php">echo 1;</tk:code>')));

    $this->assertStringContainsString('x-data="scrollable(JSON.parse(\'{"label":"app.php"}\'))"', $plain);
    $this->assertStringContainsString('"label":"Code"', $highlighted);
});
