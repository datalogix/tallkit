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
