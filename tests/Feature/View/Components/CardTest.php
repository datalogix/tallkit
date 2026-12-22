<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('divided card draws lines between the body rows in place of the gap', function () {
    $content = fn (string $html) => preg_match('/<div[^>]*data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = $content(Blade::render('<tk:card title="T" divided><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('divide-y', $html);
    $this->assertStringNotContainsString('space-y', $html);

    $html = $content(Blade::render('<tk:card title="T"><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('space-y-6', $html);
    $this->assertStringNotContainsString('divide-y', $html);
});

test('flush card pads only its header and marks its body for an edge to edge item group', function () {
    $section = fn (string $html) => preg_match('/<section[^>]*?class="([^"]*)"/', $html, $m) ? $m[1] : '';
    $content = fn (string $html) => preg_match('/<div data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = Blade::render('<tk:card title="T" flush size="lg" section:header:class="head-x" section:content:class="body-x"><tk:item.group><tk:item href="/a" title="A" /></tk:item.group></tk:card>');

    $this->assertStringNotContainsString('[:where(&)]:p-', $section($html));
    $this->assertStringContainsString('[--tallkit-card-padding:calc(var(--spacing)*5)]', $section($html));
    $this->assertMatchesRegularExpression('/class="[^"]*px-\(--tallkit-card-padding\) pt-\(--tallkit-card-padding\) head-x"/', $html);
    $this->assertStringContainsString('data-tallkit-card-flush', $content($html));
    $this->assertStringContainsString('body-x', $content($html));
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:border-0', $html);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)', $html);

    foreach (['xs' => '3', 'sm' => '3.5', 'md' => '4', 'xl' => '6', '2xl' => '7', '3xl' => '8'] as $size => $value) {
        $this->assertStringContainsString("[--tallkit-card-padding:calc(var(--spacing)*{$value})]", Blade::render('<tk:card flush :$size>B</tk:card>', ['size' => $size]));
    }

    $plain = Blade::render('<tk:card title="T">B</tk:card>');

    $this->assertStringContainsString('[:where(&)]:p-4', $section($plain));
    $this->assertStringNotContainsString('tallkit-card-padding', $plain);
    $this->assertStringNotContainsString('data-tallkit-card-flush', $plain);
});
