<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\File;
use TALLKit\Facades\TALLKit;

dataset('colorMethods', fn () => [
    ['controlFocusRing', [], 'focus-visible:outline-(--tallkit-ring)! focus-visible:ring-(--tallkit-ring-soft)!'],
    ['controlFocusRing', [true], '[&:is(:focus-visible,[aria-expanded=true])]:outline-(--tallkit-ring)! [&:is(:focus-visible,[aria-expanded=true])]:ring-(--tallkit-ring-soft)!'],
    ['controlFocusRingNested', [], 'has-[[data-tallkit-control]:focus-visible]:outline-(--tallkit-ring)! has-[[data-tallkit-control]:focus-visible]:ring-(--tallkit-ring-soft)!'],
    ['controlFocusRingNested', [true], 'has-[[data-tallkit-control]:is(:focus-visible,[aria-expanded=true])]:outline-(--tallkit-ring)! has-[[data-tallkit-control]:is(:focus-visible,[aria-expanded=true])]:ring-(--tallkit-ring-soft)!'],
    ['ring', [], 'ring-(--tallkit-ring)'],
    ['faintBackground', [], 'bg-(--tallkit-faint)'],
    ['ringBorder', [], 'border-(--tallkit-ring)'],
    ['checkedBackground', [], 'checked:bg-(--tallkit-fill)'],
    ['checkedBackground', [true], 'has-[input:checked]:bg-(--tallkit-fill)'],
    ['checkedForeground', [], 'text-(--tallkit-on-fill)'],
    ['checkedDot', [], 'bg-(--tallkit-on-fill)'],
    ['background', [], 'bg-(--tallkit-fill) text-(--tallkit-on-fill)'],
    ['border', [], 'border-(--tallkit-fill)'],
    ['text', [], 'text-(--tallkit-text)'],
    ['text', ['hover:'], 'hover:text-(--tallkit-text)'],
    ['mutedBackground', [], 'bg-(--tallkit-soft) [&:is(a)]:hover:bg-(--tallkit-soft-hover)'],
    ['mutedBackground', ['button'], 'bg-(--tallkit-soft) [&:is(button)]:hover:bg-(--tallkit-soft-hover)'],
    ['mutedText', [], 'text-(--tallkit-on-soft)'],
    ['solidBackground', [], 'bg-(--tallkit-solid) text-(--tallkit-on-solid) [&:is(button)]:hover:bg-(--tallkit-solid-hover)'],
    ['solidBackground', ['a'], 'bg-(--tallkit-solid) text-(--tallkit-on-solid) [&:is(a)]:hover:bg-(--tallkit-solid-hover)'],
    ['solidBackground', ['button', true], 'bg-(--tallkit-solid) text-(--tallkit-on-solid) hover:bg-(--tallkit-solid-hover) [&[data-active]]:bg-(--tallkit-solid-hover)'],
    ['pastelBackground', [], 'bg-(--tallkit-pastel) text-(--tallkit-on-pastel)'],
]);

dataset('frameVariants', fn () => [
    ['none', ''],
    ['accent', 'tallkit-frame tallkit-frame-accent tallkit-scheme-inverse bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'],
    ['inverse', 'tallkit-scheme-inverse bg-zinc-800 dark:bg-zinc-100 [:where(&)]:text-white/85 dark:[:where(&)]:text-zinc-900'],
    ['strong', 'bg-zinc-200 dark:bg-zinc-950 [:where(&)]:text-zinc-900 dark:[:where(&)]:text-white not-dark:[--color-zinc-500:var(--color-zinc-600)]'],
    ['subtle', 'bg-white dark:bg-zinc-900 [:where(&)]:text-zinc-700/80 dark:[:where(&)]:text-white/70'],
    ['ghost', 'bg-transparent [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85'],
    ['green', 'tallkit-color-green tallkit-frame bg-(--tallkit-frame) text-(--tallkit-on-frame) [--tallkit-frame-ring:var(--tallkit-on-frame)]'],
    [null, 'bg-zinc-50 dark:bg-zinc-800 [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85'],
    ['unknown', 'bg-zinc-50 dark:bg-zinc-800 [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85'],
]);

test('is color', function () {
    $this->assertTrue(TALLKit::isColor('red'));
    $this->assertTrue(TALLKit::isColor('accent'));
    $this->assertTrue(TALLKit::isColor('inverse'));
    $this->assertTrue(TALLKit::isColor('stone'));
    $this->assertFalse(TALLKit::isColor('brand'));
    $this->assertFalse(TALLKit::isColor('Red'));
    $this->assertFalse(TALLKit::isColor(''));
    $this->assertFalse(TALLKit::isColor(null));
});

test('colors include configured ones without duplicates', function () {
    $this->assertCount(21, TALLKit::colors());

    config(['tallkit.colors' => ['brand', 'red']]);

    $colors = TALLKit::colors();

    $this->assertCount(22, $colors);
    $this->assertSame('brand', end($colors));
    $this->assertSame(array_values($colors), $colors);
    $this->assertTrue(TALLKit::isColor('brand'));
});

test('colors accept null config', function () {
    config(['tallkit.colors' => null]);

    $this->assertCount(21, TALLKit::colors());
});

test('color methods', function (string $method, array $arguments, string $expected) {
    $this->assertSame("tallkit-color-blue {$expected}", TALLKit::$method('blue', ...$arguments));
    $this->assertNull(TALLKit::$method('brand', ...$arguments));
    $this->assertNull(TALLKit::$method(null, ...$arguments));
})->with('colorMethods');

test('multiline color methods', function () {
    $slider = preg_split('/\s+/', trim(TALLKit::sliderFocusRing('red')));

    $this->assertSame([
        'tallkit-color-red',
        'focus-visible:[&::-webkit-slider-thumb]:outline-(--tallkit-ring)',
        'focus-visible:[&::-webkit-slider-thumb]:ring-(--tallkit-ring-soft)',
        'focus-visible:[&::-moz-range-thumb]:outline-(--tallkit-ring)',
        'focus-visible:[&::-moz-range-thumb]:ring-(--tallkit-ring-soft)',
    ], $slider);
    $this->assertNull(TALLKit::sliderFocusRing(null));
});

test('configured color gets classes', function () {
    config(['tallkit.colors' => ['brand']]);

    $this->assertSame('tallkit-color-brand ring-(--tallkit-ring)', TALLKit::ring('brand'));
});

test('frame classes', function (?string $variant, string $expected) {
    $this->assertSame($expected, TALLKit::frameClasses($variant));
})->with('frameVariants');

test('text neutral', function () {
    $this->assertSame('text-zinc-900 dark:text-white', TALLKit::neutralText('emphasis'));
    $this->assertSame('text-zinc-800 dark:text-white', TALLKit::neutralText('strong'));
    $this->assertSame('text-[color:var(--tallkit-subtle,var(--color-zinc-500))] dark:text-[color:var(--tallkit-subtle-dark,var(--color-zinc-400))]', TALLKit::neutralText('subtle'));
    $this->assertSame('text-zinc-700 dark:text-white/80', TALLKit::neutralText('muted'));
    $this->assertSame('text-zinc-700 dark:text-white/80', TALLKit::neutralText());
    $this->assertSame('hover:text-zinc-900 dark:hover:text-white', TALLKit::neutralText('emphasis', 'hover:'));
});

test('background neutral', function () {
    $this->assertSame('bg-zinc-800/5 dark:bg-white/10', TALLKit::neutralBackground('faint'));
    $this->assertSame('bg-zinc-800/20 dark:bg-white/20', TALLKit::neutralBackground('strong'));
    $this->assertSame('bg-zinc-800/10 dark:bg-white/10', TALLKit::neutralBackground());
    $this->assertSame('hover:bg-zinc-800/10 dark:hover:bg-white/10', TALLKit::neutralBackground(null, 'hover:'));
});

test('every generated class reaches the tailwind build', function () {
    preg_match_all("/@source inline\\('([^']+)'\\)/", File::get(__DIR__.'/../../../resources/css/colors.css'), $matches);

    // Commas inside [] and () belong to the class: [&:is(a,button)].
    $split = fn (string $options) => preg_split('/,(?![^\[\(]*[\]\)])/', $options);
    $expand = function (string $pattern) use (&$expand, $split): array {
        if (! preg_match('/\{([^{}]*)\}/', $pattern, $brace, PREG_OFFSET_CAPTURE)) {
            return preg_split('/\s+/', $pattern, flags: PREG_SPLIT_NO_EMPTY);
        }

        return array_merge(...array_map(
            fn ($option) => $expand(substr_replace($pattern, $option, $brace[0][1], strlen($brace[0][0]))),
            $split($brace[1][0]),
        ));
    };

    $safelist = array_flip(array_merge(...array_map($expand, $matches[1])));
    // Tailwind also reads src/ and the views (tallkit.css): a class written there in full is built too.
    $sources = collect([...File::allFiles(__DIR__.'/../../../src'), ...File::allFiles(__DIR__.'/../../../resources/views')])
        ->map(fn ($file) => $file->getContents())
        ->implode("\n");
    $written = fn (string $class) => (bool) preg_match('/(?<=^|[\s\'"`])'.preg_quote($class, '/').'(?=$|[\s\'"`])/m', $sources);

    $as = 'a,button,:has(>[data-tallkit-badge-link]:hover)';
    $classes = [
        TALLKit::controlFocusRing('red'), TALLKit::controlFocusRing('red', true),
        TALLKit::controlFocusRingNested('red'), TALLKit::controlFocusRingNested('red', true),
        TALLKit::ring('red'), TALLKit::faintBackground('red'), TALLKit::ringBorder('red'),
        TALLKit::checkedBackground('red'), TALLKit::checkedBackground('red', true), TALLKit::checkedForeground('red'), TALLKit::checkedDot('red'),
        TALLKit::background('red'), TALLKit::border('red'), TALLKit::text('red'), TALLKit::text('red', '[:where(&)]:'),
        TALLKit::frameClasses('red'), TALLKit::mutedBackground('red'), TALLKit::mutedBackground('red', 'button'), TALLKit::mutedBackground('red', $as),
        TALLKit::mutedText('red'), TALLKit::solidBackground('red', interactive: true), TALLKit::solidBackground('red'), TALLKit::solidBackground('red', $as),
        TALLKit::pastelBackground('red'), TALLKit::sliderFocusRing('red'),
    ];

    foreach (['none', 'accent', 'inverse', 'strong', 'subtle', 'ghost', null] as $variant) {
        $classes[] = TALLKit::frameClasses($variant);
    }

    foreach ([
        [null, null], [null, '[:where(&)]:'], [null, 'hover:[:where(&)]:'], ['emphasis', '[:where(&)]:'], ['subtle', null], ['subtle', '*:[data-tallkit-icon]:'],
        ['strong', null], ['strong', '[:where(&)]:'], ['strong', '[&:is(a,button)]:hover:'], ['strong', '*:'], ['strong', 'data-active:'],
        ['strong', 'data-current:'], ['strong', 'has-[input:checked]:'], ['subtle', null], ['subtle', '[:where(&)]:'],
    ] as [$variant, $prefix]) {
        $classes[] = TALLKit::neutralText($variant, $prefix);
    }

    foreach ([[null, null], [null, '[&:is(a,button)]:hover:'], [null, 'data-current:'], ['faint', null], ['faint', 'hover:'], ['faint', '[:where(&)]:'], ['strong', null]] as [$variant, $prefix]) {
        $classes[] = TALLKit::neutralBackground($variant, $prefix);
    }

    $missing = collect($classes)
        ->flatMap(fn ($class) => preg_split('/\s+/', (string) $class, flags: PREG_SPLIT_NO_EMPTY))
        ->unique()
        ->reject(fn ($class) => str_starts_with($class, 'tallkit-') || isset($safelist[$class]) || $written($class))
        ->values()
        ->all();

    $this->assertSame([], $missing);
});

test('every palette defines the same variables', function () {
    $css = File::get(__DIR__.'/../../../resources/css/colors.css');

    preg_match_all('/\.tallkit-color-([a-z]+) \{(.*?)\n  \}/s', $css, $palettes, PREG_SET_ORDER);

    $this->assertSame([...TALLKit::colors(), 'accent', 'inverse'], array_column($palettes, 1));

    // accent and inverse are not hues: they also set their frame colors and change more in dark mode.
    foreach (array_filter($palettes, fn ($palette) => ! in_array($palette[1], ['accent', 'inverse'], true)) as [, $name, $body]) {
        [$light, $dark] = explode('@variant dark', $body);

        preg_match_all('/(--tallkit-[\w-]+):/', $light, $lightVariables);
        preg_match_all('/(--tallkit-[\w-]+):/', $dark, $darkVariables);

        $this->assertSame([
            '--tallkit-100', '--tallkit-200', '--tallkit-300', '--tallkit-400', '--tallkit-500', '--tallkit-700', '--tallkit-800',
            '--tallkit-solid', '--tallkit-solid-hover', '--tallkit-on-solid', '--tallkit-fill',
        ], $lightVariables[1], $name);
        $this->assertSame(['--tallkit-fill', '--tallkit-on-fill'], $darkVariables[1], $name);
    }
});

test('accent and inverse are palettes but not hues', function () {
    $this->assertNotContains('accent', TALLKit::colors());
    $this->assertNotContains('inverse', TALLKit::colors());
    $this->assertSame('tallkit-color-accent text-(--tallkit-text)', TALLKit::text('accent'));
    $this->assertSame('tallkit-color-inverse bg-(--tallkit-fill) text-(--tallkit-on-fill)', TALLKit::background('inverse'));

    $css = File::get(__DIR__.'/../../../resources/css/colors.css');

    foreach (['accent', 'inverse'] as $name) {
        preg_match('/\.tallkit-color-'.$name.' \{(.*?)\n  \}/s', $css, $palette);
        [$light, $dark] = explode('@variant dark', $palette[1]);

        foreach (['--tallkit-solid', '--tallkit-on-solid', '--tallkit-fill', '--tallkit-frame', '--tallkit-on-frame'] as $variable) {
            $this->assertStringContainsString($variable.':', $light, $name);
        }

        $this->assertStringContainsString('--tallkit-on-fill:', $dark, $name);
    }
});

test('is color reads the configured colors once per request', function () {
    config(['tallkit.colors' => ['brand']]);
    $this->assertTrue(TALLKit::isColor('brand'));
    $this->assertFalse(TALLKit::isColor('other'));

    config(['tallkit.colors' => ['other']]);
    $this->assertFalse(TALLKit::isColor('other'));

    $this->app->forgetScopedInstances();
    $this->assertTrue(TALLKit::isColor('other'));
    $this->assertFalse(TALLKit::isColor(null));
});

test('scheme class forces a panel scheme, and frames take it in place of the accent inverse scheme', function () {
    $this->assertSame('tallkit-scheme-dark', TALLKit::schemeClass('dark'));
    $this->assertSame('tallkit-scheme-light', TALLKit::schemeClass('light'));
    $this->assertNull(TALLKit::schemeClass('inverse'));
    $this->assertNull(TALLKit::schemeClass(null));

    $this->assertSame(TALLKit::frameClasses(null).' tallkit-scheme-dark', TALLKit::frameClasses(null, 'dark'));
    $this->assertSame('tallkit-scheme-light', TALLKit::frameClasses('none', 'light'));
    $this->assertSame(str_replace('tallkit-scheme-inverse', 'tallkit-scheme-light', TALLKit::frameClasses('accent')), TALLKit::frameClasses('accent', 'light'));
    $this->assertSame(TALLKit::frameClasses('inverse'), TALLKit::frameClasses('inverse', 'light'));
    $this->assertSame(TALLKit::frameClasses('blue'), TALLKit::frameClasses('blue', 'other'));

    $this->assertStringEndsWith(' tallkit-scheme-dark', TALLKit::cardClasses(scheme: 'dark'));
    $this->assertSame(TALLKit::cardClasses('inverse'), TALLKit::cardClasses('inverse', scheme: 'dark'));
    $this->assertStringEndsWith(' tallkit-scheme-dark', TALLKit::cardClasses('inverse', 'outline', 'dark'));
});
