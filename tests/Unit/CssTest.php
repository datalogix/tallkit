<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Support\Facades\Blade;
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

    foreach (['tallkit-scheme-dark', 'tallkit-scheme-light', 'tallkit-scheme-inverse', ':where(.dark,.dark *)'] as $selector) {
        $this->assertStringContainsString($selector, $selectors);
    }

    $normalize = fn ($css) => str_replace(['( ', ' )', ', '], ['(', ')', ','], preg_replace('/\s+/', ' ', $css));

    foreach ([
        ':not(.tallkit-scheme-light):is(.tallkit-scheme-dark *:not(.tallkit-scheme-dark :is(.tallkit-scheme-light,.tallkit-scheme-inverse) *:not(.tallkit-scheme-dark [class*=tallkit-scheme-] .tallkit-scheme-dark *))',
        '.tallkit-scheme-inverse *:not(.tallkit-scheme-inverse [class*=tallkit-scheme-] *',
        '.tallkit-scheme-inverse *:not(.tallkit-scheme-light .tallkit-scheme-inverse *)',
        ':not([class*=tallkit-scheme-] *),.tallkit-scheme-inverse .tallkit-scheme-inverse *',
    ] as $part) {
        $this->assertStringContainsString($part, $normalize($selectors));
        $this->assertStringContainsString($part, $normalize($docs));
    }

    // Repeated for every dark: utility, so its length weighs on the whole stylesheet.
    $this->assertLessThan(600, strlen($normalize($selectors)));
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

test('focus outlines inside a frame take the frame text color resolved on the frame', function () {
    $css = File::get(__DIR__.'/../../resources/css/colors.css');

    $this->assertStringContainsString('--tallkit-frame-ring: var(--tallkit-on-solid, currentcolor);', $css);
    $this->assertStringContainsString('--tallkit-frame-ring: var(--color-accent-foreground);', $css);
    $this->assertStringContainsString('outline-color: var(--tallkit-frame-ring);', $css);
});

test('the focus utilities set the outline style, so an outline-none next to them does not hide them', function () {
    $css = File::get(__DIR__.'/../../resources/css/focus.css');

    $this->assertStringContainsString('@apply outline-focus outline-2 outline-offset-2 outline-solid;', $css);
    $this->assertStringContainsString('@apply ring-focus/20 outline-focus ring-2 outline-2 outline-offset-0 outline-solid;', $css);
});

test('a selected or checked tree item keeps a highlight in forced colors', function () {
    $css = preg_replace('/\s+/', ' ', File::get(__DIR__.'/../../resources/css/forced-colors.css'));

    foreach ([
        "[data-tallkit-tree] [aria-selected='true'] > [data-tallkit-tree-row],",
        "[data-tallkit-tree] :is([aria-checked='true'], [aria-checked='mixed']) > [data-tallkit-tree-row] > [data-tallkit-tree-check] { forced-color-adjust: none; background-color: Highlight;",
        "[data-tallkit-tree] [aria-selected='true']:focus-visible > [data-tallkit-tree-row] { outline-color: CanvasText; }",
    ] as $rule) {
        $this->assertStringContainsString($rule, $css);
    }
});

test('field placeholders keep 4.5:1 on every dark surface and stay apart from the value', function () {
    $css = File::get(__DIR__.'/../../resources/css/fields.css');

    // White over the page (zinc-900), a card or modal (zinc-800) and a popover (zinc-700), each with the control's
    // white/10: 60% gives 5.8:1, 5.1:1 and only 4.0:1 on the popover, which takes 70% (4.7:1); white text is 2.3:1 apart.
    $this->assertStringContainsString('placeholder-zinc-500 dark:placeholder-white/60 dark:[[popover]_&]:placeholder-white/70', $css);
    $this->assertStringContainsString('@apply text-zinc-500 dark:text-white/60 dark:[[popover]_&]:text-white/70;', $css);
    $this->assertStringContainsString('tallkit-placeholder-text', Blade::render('<tk:date-picker name="d" />'));
    $this->assertStringContainsString('tallkit-placeholder-text', Blade::render('<tk:time-picker name="t" />'));
});

test('heatmap days pick black or white text from the blended level', function () {
    $css = File::get(__DIR__.'/../../resources/css/layout.css');

    $this->assertStringContainsString('@supports (color: color(from red xyz-d65 x y z))', $css);
    $this->assertStringContainsString('clamp(0, (0.1791 - y) * 100000, 1)', $css);
    $this->assertStringContainsString('color: var(--tallkit-heatmap-fallback, inherit);', $css);
});

test('forced colors keep segmented choices, slider fill, picked swatch and heatmap levels apart', function () {
    $css = File::get(__DIR__.'/../../resources/css/forced-colors.css');

    foreach ([
        '[data-tallkit-segmented] [data-tallkit-field]:has(:checked) > [data-tallkit-label]',
        '[data-tallkit-slider]::before',
        "[data-tallkit-color-picker-swatch][aria-pressed='true']",
        'background-color: color-mix(in srgb, Highlight var(--tallkit-heatmap-level), Canvas);',
    ] as $rule) {
        $this->assertStringContainsString($rule, $css);
    }
});

test('an open stashed sidebar locks the page scroll, as a modal dialog does', function () {
    $css = File::get(__DIR__.'/../../resources/css/layout.css');

    $this->assertStringContainsString('html:has(dialog[open]:modal, [data-tallkit-sidebar][data-stashed][data-show-stashed-sidebar])', $css);
});

test('the indeterminate progress sweeps along the inline axis', function () {
    $css = File::get(__DIR__.'/../../resources/css/animation.css');

    $this->assertMatchesRegularExpression('/@keyframes tallkit-progress-indeterminate \{[^@]*margin-inline-start: -40%[^@]*margin-inline-start: 100%/', $css);
});

test('code highlighting colors follow the scheme of the block, scoped to tallkit blocks', function () {
    $css = File::get(__DIR__.'/../../resources/css/code.css');

    $this->assertMatchesRegularExpression('/\[data-tallkit-highlightjs\] \{\s*--tallkit-hljs-text: #24292e;.*?@variant dark \{\s*--tallkit-hljs-text: #c9d1d9;/s', $css);
    $this->assertMatchesRegularExpression('/\[data-tallkit-pretty-print-json\] \{\s*--tallkit-dark: 0;\s*@variant dark \{\s*--tallkit-dark: 1;/', $css);
    $this->assertDoesNotMatchRegularExpression('/^ {0,4}\.hljs/m', $css);
});

test('forced colors keep the lines and dots drawn with a background only', function () {
    $css = File::get(__DIR__.'/../../resources/css/forced-colors.css');

    preg_match('/\}([^{}]*\[data-tallkit-avatar-status\]) \{\s*forced-color-adjust: none;\s*background-color: CanvasText;/', $css, $rule);

    foreach (['[data-tallkit-separator]:empty', '[data-tallkit-separator] > div', '[data-tallkit-carousel-indicators] button::before'] as $selector) {
        $this->assertStringContainsString($selector, $rule[1] ?? '');
    }

    $this->assertMatchesRegularExpression('/\[data-tallkit-carousel-indicators\] button\[data-active\]::before \{\s*background-color: Highlight;/', $css);
});

test('forced colors keep the focus visible on a current item and on the current carousel dot', function () {
    $css = preg_replace('/\s+/', ' ', File::get(__DIR__.'/../../resources/css/forced-colors.css'));

    $this->assertStringContainsString("[data-tallkit-nav-item][data-current]:focus-visible, [data-tallkit-button][aria-current='page']:focus-visible { outline-color: CanvasText; }", $css);
    // The filled dot already marks the current slide: an outline on it would look like the focus.
    $this->assertStringContainsString('[data-tallkit-carousel-thumbnails] [data-active] { outline: 2px solid Highlight;', $css);
    $this->assertStringNotContainsString('[data-tallkit-carousel-indicators], [data-tallkit-carousel-thumbnails]) [data-active]', $css);
    $this->assertStringContainsString('[data-tallkit-carousel-thumbnails] [data-active]:focus-visible { outline-color: CanvasText; outline-offset: 4px; }', $css);
});
