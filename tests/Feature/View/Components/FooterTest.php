<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('footer pads itself without a container', function () {
    $html = Blade::render('<tk:footer>Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer\s'.TALLKit::dataKey('footer').'[\s=>]/', $html);
    $this->assertStringContainsString('p-6 lg:p-8', $html);
    $this->assertStringNotContainsString(TALLKit::dataKey('container'), $html);
    $this->assertStringContainsString('Foot', $html);
});

test('sticky footer wraps its content in a container', function () {
    $html = Blade::render('<tk:footer sticky container container:class="xx-inner">Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer[^>]*class="[^"]*sticky bottom-0/', $html);
    $this->assertMatchesRegularExpression('/<div\s'.TALLKit::dataKey('container').'[^>]*xx-inner[^>]*>\s*Foot/', $html);
});

test('footer takes its frame palette as color, with the same frame as variant', function () {
    foreach (['accent', 'inverse', 'blue'] as $value) {
        $this->assertSame(
            Blade::render('<tk:footer variant="'.$value.'">A</tk:footer>'),
            Blade::render('<tk:footer color="'.$value.'">A</tk:footer>'),
        );
    }

    $this->assertSame(Blade::render('<tk:footer variant="blue">A</tk:footer>'), Blade::render('<tk:footer variant="subtle" color="blue">A</tk:footer>'));
    $this->assertSame(Blade::render('<tk:footer variant="subtle">A</tk:footer>'), Blade::render('<tk:footer variant="subtle" color="unknown">A</tk:footer>'));
});

test('footer scheme forces the color scheme of its content', function () {
    $this->assertStringContainsString('tallkit-scheme-dark', Blade::render('<tk:footer scheme="dark">A</tk:footer>'));
    $html = Blade::render('<tk:footer variant="accent" scheme="light">A</tk:footer>');
    $this->assertStringContainsString('tallkit-frame-accent tallkit-scheme-light', $html);
    $this->assertStringNotContainsString('tallkit-scheme-inverse', $html);
    $this->assertStringContainsString('tallkit-scheme-inverse', Blade::render('<tk:footer variant="inverse" scheme="light">A</tk:footer>'));
});
