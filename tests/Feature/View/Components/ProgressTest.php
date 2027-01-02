<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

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

test('progress takes the color of the highest threshold reached', function () {
    $bar = fn (string $html) => preg_match('/<div[^>]*data-tallkit-progress-bar[^>]*>/', $html, $m) ? $m[0] : '';

    $this->assertStringNotContainsString('tallkit-color-', $bar(Blade::render('<tk:progress :value="50" :thresholds="[80 => \'amber\', 100 => \'red\']" />')));
    $this->assertStringContainsString('tallkit-color-amber', $bar(Blade::render('<tk:progress :value="85" :thresholds="[80 => \'amber\', 100 => \'red\']" />')));
    $this->assertStringContainsString('tallkit-color-red', $bar(Blade::render('<tk:progress :value="120" :thresholds="[100 => \'red\', 80 => \'amber\']" />')));

    $variable = $bar(Blade::render('<tk:progress variable="v" :thresholds="[80 => \'amber\']" />'));
    $this->assertStringContainsString('x-bind:class=', $variable);
    $this->assertStringContainsString('tallkit-color-amber', $variable);
});

test('progress takes the accent and inverse palettes as color', function () {
    $this->assertStringContainsString('tallkit-color-accent bg-(--tallkit-fill)', Blade::render('<tk:progress color="accent" value="40" />'));
    $this->assertStringContainsString('tallkit-color-inverse bg-(--tallkit-fill)', Blade::render('<tk:progress color="inverse" value="40" />'));
    $this->assertStringContainsString('bg-[var(--color-accent)]', Blade::render('<tk:progress variant="accent" value="40" />'));
});

test('progress title id is the same on every render', function () {
    $render = function () {
        app()->forgetScopedInstances();

        return Blade::render('<tk:progress :value="40" title="Import" />');
    };

    expect($render())->toContain('id="tallkit-progress-title-1"')->toBe($render());
});

test('an indeterminate progress has no value, no percentage and a sweeping bar', function () {
    $html = Blade::render('<tk:progress indeterminate :value="40" title="Importing" />');

    $this->assertStringContainsString('role="progressbar"', $html);
    $this->assertStringNotContainsString('aria-valuenow', $html);
    $this->assertStringNotContainsString('40%', $html);
    $this->assertStringNotContainsString('width:', $html);
    $this->assertStringContainsString('animate-[tallkit-progress-indeterminate_1.5s_ease-in-out_infinite]', $html);
    $this->assertStringContainsString('motion-reduce:animate-pulse', $html);
    $this->assertStringNotContainsString('transition-[width]', $html);

    $html = Blade::render('<tk:progress indeterminate value-text="Waiting for the server" />');
    $this->assertStringContainsString('aria-valuetext="Waiting for the server"', $html);
    $this->assertMatchesRegularExpression('/>\s*Waiting for the server\s*</', $html);

    $html = Blade::render('<tk:progress indeterminate variable="done" />');
    $this->assertStringNotContainsString('aria-valuenow', $html);
    $this->assertStringNotContainsString('x-data', $html);

    $this->assertStringContainsString('aria-valuenow="40"', Blade::render('<tk:progress :value="40" :indeterminate="false" />'));
});

test('progress fill overlay is a tint, so the text over it stays readable', function () {
    $bar = fn (string $html) => preg_match('/<div[^>]*data-tallkit-progress-bar[^>]*>/', $html, $m) ? $m[0] : '';

    expect($bar(Blade::render('<tk:progress :value="55" overlay="fill" color="blue" />')))->toContain('opacity-20');
    expect($bar(Blade::render('<tk:progress :value="55" overlay="bottom" color="blue" />')))->not->toContain('opacity-20');
});
