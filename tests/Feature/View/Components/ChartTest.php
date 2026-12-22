<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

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
