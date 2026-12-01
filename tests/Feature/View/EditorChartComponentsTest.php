<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('pretty print json decodes its slot and has a single x html', function () {
    $html = Blade::render('<tk:pretty-print-json>{{ $json }}</tk:pretty-print-json>', ['json' => json_encode(['a' => '<b>'])]);

    $this->assertStringNotContainsString('&amp;quot;', $html);
    $this->assertStringNotContainsString('&quot;', $html);
    $this->assertSame(1, substr_count($html, 'x-html='));

    $this->assertSame(1, substr_count(Blade::render('<tk:fetchable :data="[\'a\' => 1]" />'), 'x-html='));
});

test('charts and calendars keep their render init as a default', function () {
    $chart = Blade::render('<tk:chartjs :options="[\'type\' => \'bar\']" />');
    $none = Blade::render('<tk:chartjs />');
    $calendar = Blade::render('<tk:full-calendar x-init="mine()" />');

    $this->assertSame(1, substr_count($chart, 'x-init="render('));
    $this->assertStringNotContainsString('render(serverOptions()', $none);
    $this->assertStringNotContainsString('x-init="render()"', $calendar);
    $this->assertStringContainsString('x-init="mine()"', $calendar);
    $this->assertSame(1, substr_count(Blade::render('<tk:frappe-charts class="xx" />'), 'xx'));
});

test('chart options script escapes closing tags', function () {
    $html = Blade::render('<tk:chartjs :options="[\'title\' => \'</script><b>\']" />');

    $this->assertMatchesRegularExpression('/<script type="application\/json" '.TALLKit::dataKey('options').'[^>]*>\s*\{[^<]*\}\s*<\/script>/', tags($html));
});

test('chart description is read by screen readers', function () {
    $html = tags(Blade::render('<tk:chartjs label="Sales" description="Sales grew 20% in March" />'));

    preg_match('/role="figure"(?=[^>]*aria-describedby="([^"]+)")/', $html, $match);

    $this->assertNotEmpty($match);
    $this->assertMatchesRegularExpression('/id="'.preg_quote($match[1], '/').'"[^>]*>\s*Sales grew 20% in March/', $html);
    $this->assertMatchesRegularExpression('/<\/template>.*<\/script>\s*<p id="'.preg_quote($match[1], '/').'"/s', $html);
    $this->assertStringNotContainsString('aria-describedby', Blade::render('<tk:chartjs label="Sales" />'));
});

test('chart description slot reaches the wrapped chart', function () {
    foreach (['apexcharts', 'chartjs', 'echarts', 'frappe-charts'] as $tag) {
        $html = Blade::render("<tk:{$tag}><x-slot:description>Sales <b>grew</b></x-slot:description></tk:{$tag}>");

        $this->assertStringContainsString('aria-describedby=', $html, $tag);
        $this->assertStringContainsString('Sales <b>grew</b></p>', $html, $tag);
    }
});

test('editors label zero names them and class stays off the textarea', function () {
    $this->assertStringContainsString('aria-labelledby="e-label"', Blade::render('<tk:editorjs name="e" id="e" label="0" />'));

    foreach (['tiptap', 'quill', 'tinymce', 'editorjs'] as $editor) {
        $this->assertDoesNotMatchRegularExpression('/<textarea[^>]*xx-box/', Blade::render("<tk:{$editor} name=\"e\" class=\"xx-box\" />"), $editor);
    }
});

test('tinymce title from a slot label has no tags', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:tinymce name="e">
            <x-slot:label>Body <b>x</b></x-slot:label>
        </tk:tinymce>
        BLADE);

    $this->assertStringNotContainsString('<b>', $html);
    $this->assertStringContainsString('Body x', html_entity_decode($html));
});
