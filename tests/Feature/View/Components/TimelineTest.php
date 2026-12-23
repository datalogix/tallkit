<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('timeline renders items from data and by hand', function () {
    $html = Blade::render('<tk:timeline :items="[[\'title\' => \'Created <b>\', \'time\' => \'2020-01-01\', \'icon\' => \'mdi:check\', \'color\' => \'green\'], \'Plain\']"><tk:timeline.item title="Manual" description="Details">Body</tk:timeline.item></tk:timeline>');

    $this->assertMatchesRegularExpression('/^\s*<ol[^>]*data-tallkit-timeline/', $html);
    $this->assertSame(3, substr_count($html, '<li '));
    $this->assertStringContainsString('Created &lt;b&gt;', $html);
    $this->assertMatchesRegularExpression('/<time\s+datetime="2020-01-01/', $html);
    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('Body', $html);
    $this->assertSame('', trim(Blade::render('<tk:timeline :items="[]" />')));
});

test('timeline item shows an icon given as a slot', function () {
    $html = Blade::render("<tk:timeline.item title=\"T\">\n<x-slot:icon><span>X</span></x-slot:icon>\n</tk:timeline.item>");

    $this->assertMatchesRegularExpression('/rounded-full[^>]*>\s*<span>X<\/span>/', $html);
});

test('timeline card variant puts each item in a bordered box, with the line down to its marker', function () {
    $html = Blade::render('<tk:timeline variant="card" size="lg" :items="[\'A\']"><tk:timeline.item title="B" /></tk:timeline>');

    $this->assertSame(2, preg_match_all('/<div class="min-w-0 flex-1 mb-6 [^"]*border border-zinc-100 dark:border-white\/10 shadow-sm [^"]*\[:where\(&amp;\)\]:p-4"/', $html));
    $this->assertSame(2, substr_count($html, '[:where(&amp;)]:h-4 w-px shrink-0'));
    $this->assertStringNotContainsString('variant', $html);

    $plain = Blade::render('<tk:timeline variant="other" :items="[\'A\']" />');

    $this->assertStringContainsString('min-w-0 flex-1 pb-6', $plain);
    $this->assertStringNotContainsString('w-px shrink-0', $plain);
});

test('timeline with max hides the items past it and adds a button for the rest', function () {
    $html = Blade::render('<tk:timeline max="2" :items="[\'B\', \'C\', \'D\']" class="list-x" more:class="more-x"><tk:timeline.item title="A" /></tk:timeline>');

    $this->assertMatchesRegularExpression('/^\s*<div\s+x-data="timeline\(JSON.parse\(\'\{\\\\u0022max\\\\u0022:2\}\'\)\)"\s+class="[^"]*nth-child\(n\+3\)[^"]*"\s+wire:ignore.self/', $html);
    $this->assertMatchesRegularExpression('/<ol[^>]*x-ref="list"/', $html);
    $this->assertMatchesRegularExpression('/<ol[^>]*class="list-x"/', $html);
    $this->assertSame(2, preg_match_all('/<li[^>]*\shidden(="hidden")?[\s>]/', $html));
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*more-x"[^>]*>.*Show 2 more/s', $html);

    // Under max, the wrapper and the button are still there, so an update that adds items keeps the state.
    $fits = Blade::render('<tk:timeline max="3" :items="[\'A\', \'B\']" />');
    $this->assertMatchesRegularExpression('/^\s*<div\s+x-data="timeline/', $fits);
    $this->assertMatchesRegularExpression('/<button[^>]*style="display: none;"[^>]*x-show="hidden > 0"/', $fits);
    $this->assertSame(0, preg_match_all('/<li[^>]*\shidden[\s>=]/', $fits));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:timeline :items="[\'A\']" />'));
});

test('timeline with max hides the hand-written items past it with CSS until Alpine starts', function () {
    $html = Blade::render('<tk:timeline max="2"><tk:timeline.item title="A" /><tk:timeline.item title="B" /><tk:timeline.item title="C" /></tk:timeline>');

    $this->assertMatchesRegularExpression('/<div\s+x-data="timeline[^"]*"\s+class="\[&amp;:not\(\[data-tallkit-timeline-ready\]\)&gt;ol&gt;li:nth-child\(n\+3\)\]:hidden"/', $html);
    $this->assertStringContainsString('Show 1 more', $html);

    // Past 10 there is no class: Alpine hides them when it starts.
    $this->assertStringNotContainsString('timeline-ready', Blade::render('<tk:timeline max="11" :items="[\'A\']" />'));
});

test('timeline item puts the author, the meta and the title on one line and an avatar as the marker', function () {
    $html = Blade::render('<tk:timeline.item author="Ana & Bia" meta="team" title="commented" avatar="https://example.com/a.png" author:class="who" />');

    $this->assertMatchesRegularExpression('/<span class="font-semibold[^"]*who">Ana &amp; Bia<\/span>\s*· team\s*commented/', $html);
    $this->assertMatchesRegularExpression('/<img[^>]*src="https:\/\/example.com\/a.png"/', $html);
    $this->assertStringNotContainsString('Ana &amp;amp;', $html);
    $this->assertStringNotContainsString('author:class', $html);
});
