<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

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

test('badge close names the badge with one translation', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE', '*.Remove :name' => 'Remover :name'], 'en');

    $html = Blade::render('<tk:badge label="A" closable />');

    $this->assertStringContainsString('aria-label="Remover B"', $html);
    $this->assertStringNotContainsString('TWICE', $html);

    $html = Blade::render(<<<'BLADE'
        <tk:badge :label="TALLKit::translated('Tom\'s & co')" closable />
        BLADE);

    $this->assertStringContainsString('aria-label="Remover Tom&#039;s &amp; co"', $html);
});
