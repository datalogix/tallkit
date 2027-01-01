<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('heatmap draws each month as a table of days colored by their count, with a legend', function () {
    $html = Blade::render('<tk:heatmap :values="$values" color="emerald" cell:class="c-x" />', ['values' => ['2026-12-01' => 4, '2026-12-04' => 1, '2026-12-04 10:00' => 1]]);

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-heatmap[^>]*class="tallkit-color-emerald/', $html);
    $this->assertSame(1, substr_count($html, '<table'));
    $this->assertMatchesRegularExpression('/<caption[^>]*>\s*December 2026\s*<\/caption>/', $html);
    $this->assertSame(7, substr_count($html, 'scope="col"'));
    $this->assertSame(31, substr_count($html, 'c-x'));
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-\(--tallkit-fill\) \[--tallkit-heatmap-level:100%\][^"]*"[^>]*title="December 1, 2026: 4"/', $html);
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-\(--tallkit-fill\)\/50[^"]*"[^>]*title="December 4, 2026: 2"/', $html);
    $this->assertStringContainsString('<span class="sr-only">December 2, 2026: 0</span>', $html);
    $this->assertMatchesRegularExpression('/aria-hidden="true"\s*>\s*Less/', $html);
});

test('heatmap scales its levels by the peak of the days it shows, not of the values outside the range', function () {
    $html = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-31" :values="$values" />', ['values' => ['2026-11-30' => 100, '2026-12-01' => 2, '2026-12-02' => 1, '2027-01-01' => 50]]);

    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-accent \[--tallkit-heatmap-level:100%\][^"]*"[^>]*title="December 1, 2026: 2"/', $html);
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-accent\/50[^"]*"[^>]*title="December 2, 2026: 1"/', $html);
    $this->assertStringNotContainsString('November 30', $html);
});

test('heatmap writes the date of each day in the app locale', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" :values="[\'2026-12-01\' => 1.5]" />');

    $this->assertStringContainsString('<span class="sr-only">1 de dezembro de 2026: 1,5</span>', $html);
    $this->assertStringContainsString('<span class="sr-only">2 de dezembro de 2026: 0</span>', $html);
});

test('heatmap with a range spans its months, uses the accent and leaves out the legend and the day numbers', function () {
    $html = Blade::render('<tk:heatmap start="2026-11-20" end="2026-12-03" :legend="false" :days="false" :values="[]" />');

    $this->assertSame(2, substr_count($html, '<table'));
    $this->assertStringNotContainsString('tallkit-color-', $html);
    $this->assertSame(14, substr_count($html, 'sr-only'));
    $this->assertStringContainsString('bg-zinc-100', $html);
    $this->assertStringNotContainsString('Less', $html);
    $this->assertStringNotContainsString('aria-hidden="true">20<', $html);
});

test('heatmap leaves out keys that are not dates, and a start or end that is not one', function () {
    $html = Blade::render('<tk:heatmap start="nope" :values="$values" />', ['values' => ['abc' => 3, 0 => 9, '2026-12-02' => 2]]);

    $this->assertSame(31, substr_count($html, 'title="December'));
    $this->assertStringContainsString('title="December 2, 2026: 2"', $html);
    $this->assertStringNotContainsString(': 9"', $html);
    // false counts as left out too, and a DateTimeInterface is read as is.
    $dated = Blade::render('<tk:heatmap :start="false" :end="$end" :values="$values" />', ['end' => new \DateTimeImmutable('2026-12-03 18:00'), 'values' => ['2026-12-02' => 2]]);
    $this->assertSame(3, substr_count($dated, 'title="December'));
});

test('heatmap leaves out the weeks of a month that hold no day of the range', function () {
    // December 2026 has six weeks from Monday (en): the 16th and the 22nd sit in the third and the fourth.
    $html = Blade::render('<tk:heatmap start="2026-12-16" end="2026-12-22" :values="[]" />');

    $this->assertSame(2, substr_count($html, '<tr>') - 1);
    $this->assertSame(7, substr_count($html, 'class="sr-only"'));
});

test('heatmap runs a range given the other way round from the earlier day', function () {
    $html = Blade::render('<tk:heatmap start="2026-12-05" end="2026-12-01" :values="[]" />');

    $this->assertSame(5, substr_count($html, 'class="sr-only"'));
    $this->assertStringContainsString('December 1, 2026: 0', $html);
    $this->assertStringContainsString('December 5, 2026: 0', $html);
});

test('heatmap legend gives each color the counts it stands for', function () {
    $whole = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-03" :values="$values" />', ['values' => ['2026-12-01' => 6, '2026-12-02' => 1]]);
    preg_match_all('/<span\s+class="size-3[^"]*"\s+title="([^"]+)"/', $whole, $titles);
    $this->assertSame(['0', '1', '2–3', '4', '5–6'], $titles[1]);

    // A peak of 2 in four levels: the first and the third hold no whole count.
    $sparse = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" :values="$values" />', ['values' => ['2026-12-01' => 2]]);
    preg_match_all('/<span\s+class="size-3[^"]*"(?:\s+title="([^"]+)")?/', $sparse, $titles);
    $this->assertSame(['0', '', '1', '', '2'], $titles[1]);

    $fractional = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :levels="2" :values="$values" />', ['values' => ['2026-12-01' => 1.5]]);
    $this->assertStringContainsString('title="0–0.8"', $fractional);
    $this->assertStringContainsString('title="0.8–1.5"', $fractional);

    $empty = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :values="[]" />');
    $this->assertSame(1, substr_count($empty, 'title="0"'));
});

test('heatmap days link with href, the date in place of :date, or call the action with the date', function () {
    $linked = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" href="/tasks?day=:date" day:class="x-day" :values="[]" />');
    $this->assertMatchesRegularExpression('/<a\s+class="[^"]*focus-visible:tallkit-focus-outline[^"]*x-day"\s+href="\/tasks\?day=2026-12-01"\s+data-tallkit-heatmap-date="2026-12-01"\s+wire:navigate\s*><span aria-hidden="true">1<\/span><span class="sr-only">December 1, 2026: 0<\/span><\/a>/', $linked);
    $this->assertStringNotContainsString('day:class', $linked);

    $this->assertStringNotContainsString('wire:navigate', Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" href="/d/:date" :navigate="false" :values="[]" />'));
    $this->assertStringNotContainsString('wire:navigate', Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" href="/d/:date" day:target="_blank" :values="[]" />'));

    $acting = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" action="openDay" :days="false" :values="[]" />');
    $this->assertMatchesRegularExpression('/<button\s+class="[^"]*cursor-pointer"\s+type="button"\s+wire:click="openDay\(\'2026-12-01\'\)"\s+data-tallkit-heatmap-date="2026-12-01"\s*>\s*<span class="sr-only">December 1, 2026: 0<\/span>\s*<\/button>/', $acting);

    $plain = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :values="[]" />');
    $this->assertStringNotContainsString('</a>', $plain);
    $this->assertStringNotContainsString('<button', $plain);
});

test('heatmap variant weeks draws one grid, a column per week and a row per weekday, with the months over the columns', function () {
    // 2026-12-02 is a Wednesday; with en (weeks from Sunday, as en-US) the grid starts on Sunday 2026-11-29.
    $html = Blade::render('<tk:heatmap variant="weeks" start="2026-12-02" end="2027-01-20" :values="$values" href="/d/:date" cell:class="c-x" />', ['values' => ['2026-12-02' => 4, '2027-01-20' => 1]]);

    $this->assertSame(1, substr_count($html, '<table'));
    $this->assertSame(7, substr_count($html, 'scope="row"'));
    $this->assertSame(50, substr_count($html, 'c-x'));
    $this->assertMatchesRegularExpression('/<caption class="sr-only">\s*December 2, 2026 – January 20, 2027\s*<\/caption>/', $html);
    // The week of 2026-11-29 heads December, and January starts with the week of 2027-01-03.
    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="5"\s*>\s*Dec\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="3"\s*>\s*Jan\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/<tr>\s*<th[^>]*scope="row"\s*>\s*<abbr\s+title="Sunday"[^>]*>Su<\/abbr>\s*<\/th>\s*<td class="[^"]*size-3\.5"><\/td>\s*<td[^>]*title="December 6, 2026: 0"/', $html);
    $this->assertStringContainsString('href="/d/2026-12-02"', $html);
    $this->assertStringNotContainsString('<span aria-hidden="true">2</span>', $html);
});

test('heatmap variant weeks leaves the name out of a month with one week', function () {
    $html = Blade::render('<tk:heatmap variant="weeks" start="2026-11-30" end="2026-12-20" :values="[]" />');

    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="1"\s*>\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/colspan="3"\s*>\s*Dec\s*<\/th>/', $html);
});

test('heatmap takes any other variant for the calendar per month', function () {
    $html = Blade::render('<tk:heatmap variant="other" start="2026-12-01" end="2026-12-02" :values="[]" />');

    $this->assertStringContainsString('<caption class="mb-1', $html);
    $this->assertStringNotContainsString('scope="row"', $html);
});

test('heatmap renders in the fallback locale for a locale ICU and carbon reject', function () {
    app()->setLocale('jp');

    $html = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" :values="[\'2026-12-01\' => 1]" />');

    $this->assertStringContainsString('December 1, 2026: 1', $html);
    $this->assertStringContainsString('title="Monday"', $html);
});

test('heatmap levels carry their share of the color, from which the day text is picked', function () {
    $html = Blade::render('<tk:heatmap :values="$values" color="amber" start="2026-12-01" end="2026-12-31" />', ['values' => ['2026-12-01' => 1, '2026-12-02' => 2, '2026-12-03' => 3, '2026-12-04' => 4]]);

    $this->assertStringContainsString('[--tallkit-heatmap-color:var(--tallkit-fill)]', $html);

    foreach (['25%', '50%', '75%', '100%'] as $level) {
        $this->assertMatchesRegularExpression('/<td class="[^"]*tallkit-heatmap-level[^"]*\[--tallkit-heatmap-level:'.$level.'\]/', $html);
    }

    $this->assertStringContainsString('[--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', $html);
    $this->assertStringNotContainsString(' text-(--tallkit-on-fill)', $html);

    $accent = Blade::render('<tk:heatmap :values="$values" start="2026-12-01" end="2026-12-31" />', ['values' => ['2026-12-01' => 1]]);
    $this->assertStringNotContainsString('--tallkit-heatmap-color', $accent);
    $this->assertStringContainsString('[--tallkit-heatmap-fallback:var(--color-accent-foreground)]', $accent);
});

test('heatmap weeks scroll in a named region the keyboard reaches, holding the hidden cell texts', function () {
    $html = withoutUnicodeEscapes(Blade::render('<tk:heatmap variant="weeks" start="2026-01-01" end="2026-12-31" :values="[]" />'));

    $this->assertMatchesRegularExpression('/<div\s+class="relative overflow-x-auto[^"]*"\s+tabindex="0"\s+role="region"\s+aria-label="January 1, 2026 – December 31, 2026"/', $html);
});
