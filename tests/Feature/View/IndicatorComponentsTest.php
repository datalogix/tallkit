<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('bound avatar name is escaped once', function () {
    $html = Blade::render('<tk:avatar :name="$who" tooltip />', ['who' => "O'Neil & Co"]);

    $this->assertStringContainsString('aria-label="O&#039;Neil &amp; Co"', $html);
    $this->assertStringNotContainsString('&amp;#039;', $html);
    $this->assertStringNotContainsString('&amp;amp;', $html);
});

test('avatar given a null name does not show the authenticated user', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Auth User']));

    $this->assertStringNotContainsString('Auth User', Blade::render('<tk:avatar :name="null" />'));
    $this->assertStringContainsString('Auth User', Blade::render('<tk:avatar />'));
});

test('avatar group escapes item attributes', function () {
    $html = Blade::render('<tk:avatar.group :items="$items" />', [
        'items' => [['name' => "O'Neil", 'title' => '"><b>x</b>']],
    ]);

    $this->assertStringNotContainsString('"><b>', $html);
    $this->assertStringContainsString('aria-label="O&#039;Neil"', $html);
});

test('avatar initials zero and color seed does not leak', function () {
    $html = Blade::render('<tk:avatar initials="0" color:seed="x" :user="false" />');

    $this->assertMatchesRegularExpression('/<span[^>]*>\s*0\s*<\/span>/', preg_replace('/\sclass="[^"]*"/', '', $html));
    $this->assertStringNotContainsString('color:seed', $html);
});

test('avatar logo shows the whole image and keeps the initials fallback', function () {
    $img = fn (string $html) => preg_match('/<img[^>]*class="([^"]*)"/', $html, $match) ? $match[1] : null;

    $photo = $img(Blade::render('<tk:avatar name="Ada" src="https://example.com/a.png" />'));
    $logo = $img(Blade::render('<tk:avatar logo name="Acme" src="https://example.com/a.png" />'));
    $square = $img(Blade::render('<tk:avatar logo square name="Acme" src="https://example.com/a.png" />'));
    $fallback = Blade::render('<tk:avatar logo square color="auto" name="Acme Inc" :user="false" />');

    expect($photo)->toContain('object-cover')->not->toContain('object-contain')
        ->and($logo)->toContain('object-contain', 'bg-white', 'border', 'p-[15%]')->not->toContain('object-cover')
        ->and($square)->toContain('object-contain', 'p-0.5')->not->toContain('p-[15%]')
        ->and($fallback)->not->toContain('<img', ' logo')
        ->and(preg_replace('/\s+/', ' ', strip_tags($fallback)))->toContain('AI');
});

test('user classes keep the truncation', function () {
    $badge = Blade::render('<tk:badge content:class="text-red-500">Long</tk:badge>');
    $split = Blade::render('<tk:badge href="/x" closable content:class="text-red-500">Long</tk:badge>');
    $profile = Blade::render('<tk:avatar.profile name="Ann" description="ann@example.com" name:class="font-semibold" container:class="gap-1" />');

    foreach ([$badge, $split] as $html) {
        $this->assertMatchesRegularExpression('/class="[^"]*truncate[^"]*text-red-500/', $html);
        $this->assertStringNotContainsString('content:class', $html);
    }

    $this->assertMatchesRegularExpression('/class="[^"]*truncate[^"]*font-semibold/', $profile);
    $this->assertMatchesRegularExpression('/class="[^"]*min-w-0[^"]*gap-1|class="[^"]*gap-1[^"]*min-w-0/', $profile);
});

test('progress value is clamped', function () {
    $this->assertStringContainsString('aria-valuenow="100"', Blade::render('<tk:progress :value="150" />'));
});

test('progress shows a title and a custom value that name and describe the bar', function () {
    $html = Blade::render('<tk:progress :value="85" title="Hours worked" value-text="8.5 h of 10 h" title:id="hours" />');
    $row = preg_match('/<div[^>]*data-tallkit-progress-row.*?<\/div>/s', $html, $m) ? $m[0] : '';

    expect($row)->toContain('Hours worked', '8.5 h of 10 h', 'id="hours"', 'truncate', 'shrink-0')->not->toContain('85%')
        ->and($html)->toContain('aria-labelledby="hours"', 'aria-valuetext="8.5 h of 10 h"', 'aria-valuenow="85"')
        ->not->toContain('aria-label=');
});

test('progress title keeps the percentage at the end of its row', function () {
    $html = Blade::render('<tk:progress :value="40" title="Import" />');
    $row = preg_match('/<div[^>]*data-tallkit-progress-row.*?<\/div>/s', $html, $m) ? $m[0] : '';

    expect($row)->toContain('Import', '40%')
        ->and($html)->toContain('aria-labelledby="tallkit-progress-title-')->not->toContain('aria-valuetext', 'aria-label=');
});

test('progress title leaves an explicit position and label in place', function () {
    $html = Blade::render('<tk:progress :value="40" title="Import" label="Files" position="right" value-text="4 of 10" />');
    $row = preg_match('/<div[^>]*data-tallkit-progress-row.*?<\/div>/s', $html, $m) ? $m[0] : '';

    expect($row)->toContain('Import')->not->toContain('4 of 10')
        ->and($html)->toContain('flex-row', '4 of 10', 'aria-label="Files"')->not->toContain('aria-labelledby');
});

test('progress value text replaces the followed percentage', function () {
    $html = Blade::render('<tk:progress variable="v" value-text="Uploading" />');

    expect($html)->toContain('Uploading', 'aria-valuetext="Uploading"', 'aria-label="Progress"')->not->toContain('x-text', 'data-tallkit-progress-row');
});

test('progress overlay shows no title', function () {
    expect(Blade::render('<tk:progress :value="40" overlay="bottom" title="Import" />'))->not->toContain('Import', 'data-tallkit-progress-row');
});

test('skeleton is hidden from screen readers and animates', function () {
    $html = Blade::render('<tk:skeleton animate="shimmer" />');

    $this->assertMatchesRegularExpression('/<div\s+aria-hidden="true"/', $html);
    $this->assertStringContainsString('before:animate-[tallkit-shimmer_2s_infinite]', $html);
    $this->assertStringNotContainsString('animate-pulse', $html);
});

test('skeleton group announces loading and passes its animation to the shapes', function () {
    $html = Blade::render('<tk:skeleton.group animate="pulse"><tk:skeleton.line /><tk:skeleton.circle /><tk:skeleton.box /></tk:skeleton.group>');

    $this->assertMatchesRegularExpression('/<div\s+role="status"[^>]*>\s*<span class="sr-only">Loading...<\/span>/', $html);
    $this->assertSame(3, substr_count($html, 'aria-hidden="true"'));
    $this->assertSame(3, substr_count($html, 'animate-pulse'));
});

test('skeleton shapes size themselves', function () {
    $this->assertStringContainsString('[:where(&)]:h-3', Blade::render('<tk:skeleton.line />'));
    $this->assertStringContainsString('[:where(&)]:rounded-full', Blade::render('<tk:skeleton.circle />'));
    $this->assertStringContainsString('[:where(&)]:size-9', Blade::render('<tk:skeleton.box />'));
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
    $this->assertStringContainsString('dark:bg-zinc-800', $card);
    $this->assertStringContainsString('border-zinc-200', $card);
    $this->assertStringContainsString('dark:border-zinc-700', $card);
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
    $this->assertSame(2, substr_count($html, 'tallkit-frame'));
});

test('progress takes the color of the highest threshold reached', function () {
    $bar = fn (string $html) => preg_match('/<div[^>]*data-tallkit-progress-bar[^>]*>/', $html, $m) ? $m[0] : '';

    $this->assertStringNotContainsString('tallkit-color-', $bar(Blade::render('<tk:progress :value="50" :thresholds="[80 => \'amber\', 100 => \'red\']" />')));
    $this->assertStringContainsString('tallkit-color-amber', $bar(Blade::render('<tk:progress :value="85" :thresholds="[80 => \'amber\', 100 => \'red\']" />')));
    $this->assertStringContainsString('tallkit-color-red', $bar(Blade::render('<tk:progress :value="120" :thresholds="[100 => \'red\', 80 => \'amber\']" />')));

    $variable = $bar(Blade::render('<tk:progress variable="v" :thresholds="[80 => \'amber\']" />'));
    $this->assertStringContainsString('x-bind:class=', $variable);
    $this->assertStringContainsString('tallkit-color-amber', $variable);
});

test('status shows the trend with its direction and color', function () {
    $trend = fn (string $html) => preg_match('/<p[^>]*data-tallkit-status-trend.*?<\/p>/s', $html, $m) ? $m[0] : '';

    $up = $trend(Blade::render('<tk:status value="1" trend="+8%" />'));
    $this->assertStringContainsString('tallkit-color-green', $up);
    $this->assertStringContainsString('+8%', $up);
    $this->assertStringContainsString('<svg', $up);

    $this->assertStringContainsString('tallkit-color-red', $trend(Blade::render('<tk:status value="1" trend="-3%" />')));
    $this->assertStringContainsString('tallkit-color-green', $trend(Blade::render('<tk:status value="1" trend="-3%" trend-inverse />')));
    $this->assertStringNotContainsString('tallkit-color-', $trend(Blade::render('<tk:status value="1" :trend="0" />')));
    $this->assertStringNotContainsString('data-tallkit-status-trend', Blade::render('<tk:status value="1" />'));
});

test('a badge dot is a colored dot named by its label', function () {
    $html = Blade::render('<tk:badge dot color="green" label="Up to date" />');

    $this->assertMatchesRegularExpression('/^\s*<span[^>]*data-tallkit-badge-dot/', $html);
    $this->assertStringContainsString('role="img"', $html);
    $this->assertStringContainsString('aria-label="Up to date"', $html);
    $this->assertStringContainsString('data-tallkit-tooltip="Up to date"', $html);
    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringNotContainsString('animate-ping', $html);
    $this->assertStringContainsString('before:animate-ping', Blade::render('<tk:badge dot pulse label="Live" />'));

    $plain = Blade::render('<tk:badge dot color="green" />');
    $this->assertStringContainsString('aria-hidden="true"', $plain);
    $this->assertStringNotContainsString('role="img"', $plain);
});

test('badge group shows up to max badges and counts the rest', function () {
    $html = Blade::render('<tk:badge.group :items="$items" max="2" color="blue" more:data-more="1" />', ['items' => ['PHP', 'Go', 'Rust', '<b>C</b>']]);

    $this->assertStringContainsString('PHP', $html);
    $this->assertStringContainsString('Go', $html);
    $this->assertStringNotContainsString('Rust', $html);
    $this->assertStringContainsString('<span aria-hidden="true">+2</span>', $html);
    $this->assertStringContainsString('2 more', $html);
    $this->assertStringContainsString('data-more="1"', $html);
    $this->assertStringNotContainsString('more:', $html);
});

test('badge group without max shows every badge and escapes them', function () {
    $html = Blade::render('<tk:badge.group :items="$items" />', ['items' => ['PHP', '<b>C</b>']]);

    $this->assertStringContainsString('&lt;b&gt;C&lt;/b&gt;', $html);
    $this->assertStringNotContainsString('aria-hidden="true">+', $html);
    $this->assertStringContainsString('<span aria-hidden="true">+1</span>', Blade::render('<tk:badge.group :items="[\'a\']" :max="0" />'));
});
