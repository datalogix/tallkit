<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('status is a div without href and a link with it', function () {
    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-status/', Blade::render('<tk:status title="T" />'));
    $this->assertMatchesRegularExpression('/^\s*<a[^>]*href="\/orders"/', Blade::render('<tk:status title="T" href="/orders" />'));
});

test('status group renders a status per item before the slot', function () {
    $html = Blade::render('<tk:status.group :items="[[\'title\' => \'Users\', \'value\' => 10], [\'title\' => \'Orders\', \'value\' => 5]]"><tk:status title="Manual" value="1" /></tk:status.group>');

    $this->assertSame(3, substr_count($html, TALLKit::dataKey('status').'='));
    $this->assertMatchesRegularExpression('/Users.*Orders.*Manual/s', $html);
});

test('status card variant gives the tile a border and a shadow instead of the muted background', function () {
    $tile = fn (string $html) => preg_match('/<(?:div|a)[^>]*data-tallkit-status[^>]*>/', $html, $m) ? $m[0] : '';

    $default = $tile(Blade::render('<tk:status value="1" />'));
    $this->assertStringContainsString('bg-zinc-400/20', $default);
    $this->assertStringNotContainsString('shadow-sm', $default);

    $card = $tile(Blade::render('<tk:status variant="card" value="1" />'));
    $this->assertStringContainsString('bg-white', $card);
    $this->assertStringContainsString('dark:[:where(&)]:bg-zinc-800', $card);
    $this->assertStringContainsString('border-zinc-100', $card);
    $this->assertStringContainsString('dark:border-white/10', $card);
    $this->assertStringContainsString('shadow-sm', $card);
    $this->assertStringNotContainsString('bg-zinc-400/20', $card);
    $this->assertStringNotContainsString('variant=', $card);

    $link = $tile(Blade::render('<tk:status variant="card" href="/orders" value="1" />'));
    $this->assertStringStartsWith('<a', $link);
    $this->assertStringContainsString('[&:is(a)]:hover:border-zinc-300', $link);
    $this->assertStringNotContainsString('hover:bg-', $link);

    $colored = Blade::render('<tk:status variant="card" color="green" value="1" />');
    $this->assertStringNotContainsString('tallkit-color-green', $tile($colored));
    $this->assertStringContainsString('bg-white', $tile($colored));
    $this->assertStringContainsString('tallkit-color-green', $colored);
});

test('status outline, ghost and solid variants replace the muted background', function () {
    $tile = fn (string $html) => preg_match('/<(?:div|a)[^>]*data-tallkit-status[^>]*>/', $html, $m) ? $m[0] : '';

    $outline = $tile(Blade::render('<tk:status variant="outline" href="/orders" value="1" />'));
    $this->assertStringContainsString('border-zinc-200', $outline);
    $this->assertStringContainsString('[&:is(a)]:hover:bg-zinc-800/5', $outline);
    $this->assertStringNotContainsString('bg-zinc-400/20', $outline);

    $outline = $tile(Blade::render('<tk:status variant="outline" color="green" value="1" />'));
    $this->assertStringContainsString('tallkit-color-green', $outline);
    $this->assertStringContainsString('border-(--tallkit-border)', $outline);
    $this->assertStringNotContainsString('bg-(--tallkit-soft) ', $outline.' ');

    $ghost = $tile(Blade::render('<tk:status variant="ghost" value="1" />'));
    $this->assertStringNotContainsString('bg-zinc-400/20', $ghost);
    $this->assertStringNotContainsString('border', $ghost);
    $this->assertStringContainsString('tallkit-color-green', $tile(Blade::render('<tk:status variant="ghost" color="green" value="1" />')));

    $solid = $tile(Blade::render('<tk:status variant="solid" value="1" />'));
    $this->assertStringContainsString('tallkit-frame', $solid);
    $this->assertStringContainsString('bg-zinc-800', $solid);
    $this->assertStringContainsString('dark:bg-zinc-100', $solid);
    // Its own focus ring: a colored or inverse ancestor's --tallkit-on-solid would vanish on it.
    $this->assertStringContainsString('[--tallkit-frame-ring:var(--color-white)]', $solid);
    $this->assertStringContainsString('dark:[--tallkit-frame-ring:var(--color-zinc-900)]', $solid);

    $html = Blade::render('<tk:status variant="solid" color="green" value="1" />');
    $this->assertStringContainsString('bg-(--tallkit-solid)', $tile($html));
    $this->assertStringContainsString('text-(--tallkit-on-solid)', $tile($html));
    $this->assertSame(1, substr_count($html, 'tallkit-color-green'));
});

test('status group passes its variant to every tile', function () {
    $html = Blade::render('<tk:status.group variant="card" :items="[[\'title\' => \'Users\', \'value\' => 10]]"><tk:status title="Manual" value="1" /></tk:status.group>');

    $this->assertSame(2, substr_count($html, 'shadow-sm'));
    $this->assertStringNotContainsString('bg-zinc-400/20', $html);

    $html = Blade::render('<tk:status.group :items="[[\'title\' => \'Users\', \'value\' => 10, \'variant\' => \'card\']]" />');
    $this->assertSame(1, substr_count($html, 'shadow-sm'));

    $html = Blade::render('<tk:status.group variant="solid" :items="[[\'title\' => \'Users\', \'value\' => 10]]"><tk:status title="Manual" value="1" /></tk:status.group>');
    $this->assertSame(2, preg_match_all('/tallkit-frame(?![\w-])/', $html));
});

test('status shows the trend with its direction and color', function () {
    $trend = fn (string $html) => preg_match('/<p[^>]*data-tallkit-status-trend.*?<\/p>/s', $html, $m) ? $m[0] : '';

    $up = $trend(Blade::render('<tk:status value="1" trend="+8%" />'));
    $this->assertStringContainsString('tallkit-color-green', $up);
    $this->assertStringContainsString('+8%', $up);
    $this->assertStringContainsString('<svg', $up);
    // A shade deeper than the palette's text, for 4.5:1 on the tinted tiles.
    $this->assertStringContainsString('[--tallkit-text:var(--tallkit-800)] dark:[--tallkit-text:var(--tallkit-200)]', $up);

    $this->assertStringContainsString('tallkit-color-red', $trend(Blade::render('<tk:status value="1" trend="-3%" />')));
    $this->assertStringContainsString('tallkit-color-green', $trend(Blade::render('<tk:status value="1" trend="-3%" trend-inverse />')));
    $this->assertStringNotContainsString('tallkit-color-', $trend(Blade::render('<tk:status value="1" :trend="0" />')));
    $this->assertStringNotContainsString('--tallkit-text', $trend(Blade::render('<tk:status value="1" :trend="0" />')));
    $this->assertStringNotContainsString('data-tallkit-status-trend', Blade::render('<tk:status value="1" />'));
});

test('status isolates the trend number so its sign stays in front in RTL', function () {
    $trend = fn (string $html) => preg_match('/<p[^>]*data-tallkit-status-trend.*?<\/p>/s', $html, $m) ? $m[0] : '';

    $this->assertStringContainsString('<bdi dir="ltr">-3%</bdi>', $trend(Blade::render('<tk:status value="1" trend="-3%" />')));
    $this->assertStringContainsString('<bdi dir="ltr">-2</bdi>', $trend(Blade::render('<tk:status value="1" :trend="-2" />')));
    $this->assertMatchesRegularExpression('/<bdi dir="ltr">\+12<\/bdi>\s+since yesterday/', $trend(Blade::render('<tk:status value="1" trend="+12 since yesterday" />')));

    $text = $trend(Blade::render('<tk:status value="1" trend="Stable" />'));
    $this->assertStringContainsString('Stable', $text);
    $this->assertStringNotContainsString('<bdi', $text);

    $slot = $trend(Blade::render('<tk:status value="1"><x-slot:trend><b>Up</b></x-slot:trend></tk:status>'));
    $this->assertStringContainsString('<b>Up</b>', $slot);
    $this->assertStringNotContainsString('<bdi', $slot);
});

test('status soft variant is the default look and undoes the group variant', function () {
    $tile = fn (string $html) => preg_match('/<(?:div|a)[^>]*data-tallkit-status[^>]*>/', $html, $m) ? $m[0] : '';

    $this->assertSame($tile(Blade::render('<tk:status value="1" color="blue" />')), $tile(Blade::render('<tk:status variant="soft" value="1" color="blue" />')));

    $html = Blade::render('<tk:status.group variant="card"><tk:status variant="soft" value="1" /><tk:status value="2" /></tk:status.group>');
    $this->assertSame(1, substr_count($html, 'bg-zinc-400/20'));
    $this->assertSame(1, substr_count($html, 'shadow-sm'));
});

test('inverse soft status is an inverted surface with a hover when linked', function () {
    $tile = Blade::render('<tk:status color="inverse" value="1" href="/x" />');

    $this->assertStringContainsString('tallkit-scheme-inverse tallkit-color-inverse bg-(--tallkit-frame) text-(--tallkit-on-frame) [&:is(a)]:hover:bg-(--tallkit-solid)', $tile);
    $this->assertStringNotContainsString('--tallkit-soft', $tile);
    $this->assertStringContainsString('bg-(--tallkit-soft)', Blade::render('<tk:status color="blue" value="1" />'));
});

test('status sparkline draws the values under the value in the color of the tile', function () {
    $html = Blade::render('<tk:status value="6" title="Sales" color="green" :sparkline="[3, 5, 6]" sparkline:area />');

    $this->assertMatchesRegularExpression('/data-tallkit-heading.*<svg[^>]*data-tallkit-sparkline[^>]*>.*<polygon.*Sales/s', $html);
    $this->assertMatchesRegularExpression('/<svg[^>]*tallkit-color-green[^>]*>/', $html);
    $this->assertStringContainsString('aria-label="Trend: from 3 to 6"', $html);
    $this->assertStringNotContainsString('sparkline:', $html);
    $this->assertStringNotContainsString('area=', $html);

    $solid = Blade::render('<tk:status value="6" variant="solid" color="green" :sparkline="[3, 6]" />');
    $this->assertDoesNotMatchRegularExpression('/<svg[^>]*tallkit-color-green[^>]*>/', $solid);

    $hidden = Blade::render('<tk:status value="6" :sparkline="[3, 6]" :sparkline:label="false" sparkline:class="h-12" />');
    $this->assertMatchesRegularExpression('/<svg[^>]*aria-hidden="true"[^>]*h-12/s', $hidden);
    $this->assertStringNotContainsString('role="img"', $hidden);

    $this->assertStringNotContainsString('data-tallkit-sparkline', Blade::render('<tk:status value="6" />'));
    $this->assertStringContainsString('data-tallkit-sparkline', Blade::render('<tk:status.group :items="[[\'value\' => 6, \'sparkline\' => [1, 6]]]" />'));
});

test('a tinted status tile deepens the subtle text inside it', function () {
    $tinted = '[--tallkit-subtle:var(--color-zinc-600)] [--tallkit-subtle-dark:var(--color-zinc-300)]';

    $this->assertStringContainsString($tinted, Blade::render('<tk:status value="99%" title="Availability" />'));
    $this->assertStringContainsString($tinted, Blade::render('<tk:status value="99%" color="green" />'));
    $this->assertStringNotContainsString($tinted, Blade::render('<tk:status value="99%" variant="solid" />'));
    $this->assertStringNotContainsString($tinted, Blade::render('<tk:status value="99%" color="inverse" />'));
    $this->assertStringNotContainsString($tinted, Blade::render('<tk:status value="99%" variant="outline" />'));
});
