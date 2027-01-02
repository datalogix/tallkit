<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

test('separator label can be a slot', function () {
    $html = Blade::render('<tk:separator><x-slot:label class="text-red-600"><b>or</b></x-slot:label></tk:separator>');

    $this->assertStringContainsString('<b>or</b>', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*text-red-600/', $html);
});

test('separator label is translated and htmlable', function () {
    app()->setLocale('pt_BR');
    app('translator')->addLines(['*.or' => 'ou'], 'pt_BR');

    $this->assertStringContainsString('ou', Blade::render('<tk:separator label="or" />'));
    $this->assertStringContainsString('<i>x</i>', Blade::render('<tk:separator :label="$l" />', ['l' => new HtmlString('<i>x</i>')]));
});

test('separator with a label puts attributes on the separator once', function () {
    $html = Blade::render('<tk:separator id="s1" class="my-4" label="or" />');

    $this->assertSame(1, substr_count($html, 'id="s1"'));
    $this->assertSame(2, substr_count($html, 'my-4'));
    $this->assertMatchesRegularExpression('/role="separator"[^>]*id="s1"|id="s1"[^>]*role="separator"/s', $html);
});

test('vertical separator with a label stacks', function () {
    $html = Blade::render('<tk:separator vertical label="or" />');

    $this->assertStringContainsString('aria-orientation="vertical"', $html);
    $this->assertStringContainsString('flex-col', $html);
    $this->assertSame(2, substr_count($html, 'w-px'));
    $this->assertStringNotContainsString('h-full', $html);
});

test('separator align drops the line before or after the label', function () {
    $lines = fn (string $html) => substr_count($html, 'grow');

    $start = Blade::render('<tk:separator label="Details" align="start" />');
    $end = Blade::render('<tk:separator label="Details" align="end" />');

    $this->assertSame(2, $lines(Blade::render('<tk:separator label="or" />')));
    $this->assertSame(1, $lines($start));
    $this->assertStringContainsString('me-6', $start);
    $this->assertMatchesRegularExpression('/Details.*grow/s', $start);
    $this->assertSame(1, $lines($end));
    $this->assertStringContainsString('ms-6', $end);
    $this->assertMatchesRegularExpression('/grow.*Details/s', $end);
    $this->assertStringContainsString('mb-2', Blade::render('<tk:separator vertical label="or" align="start" />'));
});
