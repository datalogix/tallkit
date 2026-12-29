<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Support\Facades\File;

test('every css file is imported by tallkit css', function () {
    preg_match_all("/@import '\\.\\/([^']+)';/", File::get(__DIR__.'/../../resources/css/tallkit.css'), $imports);

    $files = collect(File::files(__DIR__.'/../../resources/css'))
        ->map(fn ($file) => $file->getFilename())
        ->reject(fn ($name) => $name === 'tallkit.css')
        ->sort()
        ->values()
        ->all();

    $this->assertSame($files, collect($imports[1])->sort()->values()->all());
});

test('the dark variant follows the scheme panels, as the media-based variant of the docs does', function () {
    $theme = File::get(__DIR__.'/../../resources/css/theme.css');
    $docs = File::get(__DIR__.'/../../docs/guides/colors.md');

    preg_match('/@custom-variant dark \((.*?)\);\n/s', $theme, $variant);
    $selectors = preg_replace('/\s+/', ' ', $variant[1]);

    foreach (['tallkit-scheme-dark', 'tallkit-scheme-light', 'tallkit-scheme-inverse', '.dark, .dark *'] as $selector) {
        $this->assertStringContainsString($selector, $selectors);
    }

    foreach ([
        ':where(.tallkit-scheme-dark, .tallkit-scheme-dark *):not(:where(.tallkit-scheme-dark :is(.tallkit-scheme-light, .tallkit-scheme-inverse), .tallkit-scheme-dark :is(.tallkit-scheme-light, .tallkit-scheme-inverse) *))',
        ':not(:where(.tallkit-scheme-light, .tallkit-scheme-light *, .tallkit-scheme-inverse *))',
        '.tallkit-scheme-inverse :is(.tallkit-scheme-dark, .tallkit-scheme-light, .tallkit-scheme-inverse), .tallkit-scheme-inverse :is(.tallkit-scheme-dark, .tallkit-scheme-light) *',
    ] as $part) {
        $this->assertStringContainsString($part, str_replace(['( ', ' )'], ['(', ')'], $selectors));
        $this->assertStringContainsString($part, $docs);
    }
});

test('frame rules stop at nested surfaces and leave the button colors to variables', function () {
    $css = File::get(__DIR__.'/../../resources/css/colors.css');

    $this->assertSame(3, substr_count($css, ':not(:where(.tallkit-frame :is([popover], dialog, [data-tallkit-card]) *))'));
    $this->assertStringNotContainsString('tallkit-primary', $css);
    $this->assertStringNotContainsString('tallkit-outline', $css);
    $this->assertStringNotContainsString('tallkit-frame-inverse', $css);
    $this->assertMatchesRegularExpression('/\.tallkit-frame-accent > \* \{\s*--color-accent: var\(--tallkit-frame-accent-foreground\);/', $css);
});

test('a clickable card lets through the pointer to what reacts to it on its own', function () {
    $css = File::get(__DIR__.'/../../resources/css/layout.css');

    foreach (['[data-tallkit-tooltip]', '[data-tallkit-card-interactive]', 'iframe', 'video', 'audio', "[role='tab']", '[wire\:click]', '[x-on\:click]', '[\@click]', "[class*='overflow-y-auto']"] as $selector) {
        $this->assertStringContainsString($selector, $css);
    }
});
