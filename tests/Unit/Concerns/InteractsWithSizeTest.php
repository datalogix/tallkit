<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\File;
use TALLKit\Facades\TALLKit;

dataset('containerWidths', fn () => [
    ['xs', '[:where(&)]:max-w-xl'],
    ['sm', '[:where(&)]:max-w-2xl'],
    ['md', '[:where(&)]:max-w-4xl'],
    ['lg', '[:where(&)]:max-w-5xl'],
    ['xl', '[:where(&)]:max-w-6xl'],
    ['2xl', '[:where(&)]:max-w-7xl'],
    ['3xl', '[:where(&)]:max-w-[96rem]'],
    ['full', '[:where(&)]:max-w-none'],
    [null, '[:where(&)]:max-w-7xl'],
    [true, '[:where(&)]:max-w-7xl'],
    ['unknown', '[:where(&)]:max-w-7xl'],
]);

dataset('borderStyles', fn () => [
    [true, 'border'],
    ['none', 'border-0'],
    ['solid', 'border border-solid'],
    ['dashed', 'border border-dashed'],
    ['dotted', 'border border-dotted'],
    [null, ''],
    [false, ''],
    ['other', ''],
]);

test('container width', function (string|bool|null $size, string $expected) {
    $this->assertSame($expected, TALLKit::containerWidth($size));
})->with('containerWidths');

test('adjust size', function () {
    $this->assertSame('sm', TALLKit::adjustSize());
    $this->assertSame('lg', TALLKit::adjustSize('md', 1));
    $this->assertSame('xs', TALLKit::adjustSize('xs', -1));
    $this->assertSame('3xl', TALLKit::adjustSize('2xl', 5));
    $this->assertSame('sm', TALLKit::adjustSize('unknown'));
    $this->assertSame('md', TALLKit::adjustSize(null, 0));
});

test('font size', function () {
    $this->assertSame('[:where(&)]:text-sm', TALLKit::fontSize());
    $this->assertSame('[:where(&)]:text-sm', TALLKit::fontSize('unknown'));
    $this->assertSame('[:where(&)]:text-[0.625rem]', TALLKit::fontSize('xs', 'small'));
    $this->assertSame('[:where(&)]:text-[0.5rem]', TALLKit::fontSize('xs', 'smallest'));
    $this->assertSame('[:where(&)]:text-4xl', TALLKit::fontSize('3xl', 'largest'));
    $this->assertSame('[:where(&)]:text-3xl', TALLKit::fontSize('3xl', 'large'));
    $this->assertSame('[:where(&)]:text-sm', TALLKit::fontSize('md', null, false));
    $this->assertSame('[:where(&)]:text-sm [:where(&)]:font-semibold', TALLKit::fontSize('md', null, true));
    $this->assertSame('[:where(&)]:text-[0.5rem] [:where(&)]:font-extralight', TALLKit::fontSize('xs', 'smallest', true));
    $this->assertSame('[:where(&)]:text-4xl [:where(&)]:font-extrabold', TALLKit::fontSize('3xl', 'largest', true));
});

test('width and height use dimension scale', function () {
    $this->assertSame('[:where(&)]:w-10', TALLKit::width());
    $this->assertSame('[:where(&)]:w-3', TALLKit::width('md', 'smallest'));
    $this->assertSame('[:where(&)]:w-6', TALLKit::width('md', 'small'));
    $this->assertSame('[:where(&)]:w-14', TALLKit::width('md', 'large'));
    $this->assertSame('[:where(&)]:w-22', TALLKit::width('md', 'largest'));
    $this->assertSame('[:where(&)]:w-10', TALLKit::width('md', 'unknown'));
    $this->assertSame('[:where(&)]:w-0', TALLKit::width('none', 'largest'));
    $this->assertSame('[:where(&)]:w-full', TALLKit::width('full'));
    $this->assertSame('[:where(&)]:w-10', TALLKit::width('unknown'));
    $this->assertSame('[:where(&)]:h-40', TALLKit::height('3xl', 'largest'));
    $this->assertSame('[:where(&)]:h-2', TALLKit::height('xs', 'smallest'));
});

test('width height', function () {
    $this->assertSame('[:where(&)]:size-6', TALLKit::widthHeight());
    $this->assertSame('[:where(&)]:size-28', TALLKit::widthHeight('3xl', 'largest'));
    $this->assertSame('[:where(&)]:size-full', TALLKit::widthHeight('full'));
    $this->assertSame('[:where(&)]:size-0', TALLKit::widthHeight('none'));
});

test('icon size', function () {
    $this->assertSame('[&_[data-tallkit-icon]]:size-4', TALLKit::iconSize());
    $this->assertSame('[&_[data-tallkit-icon]]:size-8', TALLKit::iconSize('3xl', 'largest'));
    $this->assertSame('[&_[data-tallkit-icon]]:size-2', TALLKit::iconSize('xs', 'smallest'));
    $this->assertSame('[&_[data-tallkit-icon]]:size-full', TALLKit::iconSize('full'));
});

test('rounded size', function () {
    $this->assertSame('[:where(&)]:rounded-md', TALLKit::roundedSize());
    $this->assertSame('[:where(&)]:rounded-none', TALLKit::roundedSize('xs', 'smallest'));
    $this->assertSame('[:where(&)]:rounded-full', TALLKit::roundedSize('full'));
    $this->assertSame(
        '[:where(&)]:rounded-3xl after:rounded-3xl before:rounded-3xl',
        TALLKit::roundedSize('3xl', 'largest', true, true),
    );
    $this->assertSame('[:where(&)]:rounded-md after:rounded-md', TALLKit::roundedSize(after: true));
    $this->assertSame('[:where(&)]:rounded-md before:rounded-md', TALLKit::roundedSize(before: true));
});

test('padding', function () {
    $this->assertSame('[:where(&)]:p-3', TALLKit::padding());
    $this->assertSame('[:where(&)]:p-8', TALLKit::padding('3xl', 'largest'));
    $this->assertSame('[:where(&)]:p-0', TALLKit::padding('none'));
    $this->assertSame('[:where(&)]:p-3', TALLKit::padding('full'));
    $this->assertSame('[:where(&)]:px-2.5', TALLKit::paddingInline());
    $this->assertSame('[:where(&)]:px-px', TALLKit::paddingInline('xs', 'smallest'));
    $this->assertSame('[:where(&)]:px-0', TALLKit::paddingInline('none'));
});

test('spacing scale utilities', function () {
    $this->assertSame('[:where(&)]:py-2', TALLKit::paddingBlock());
    $this->assertSame('[:where(&)]:ps-px', TALLKit::paddingStart('xs', 'smallest'));
    $this->assertSame('[:where(&)]:pe-5', TALLKit::paddingEnd('3xl', 'largest'));
    $this->assertSame('[:where(&)]:mt-2.5', TALLKit::marginTop('md', 'large'));
    $this->assertSame('[:where(&)]:mb-1.5', TALLKit::marginBottom('md', 'small'));
    $this->assertSame('[:where(&)]:gap-0', TALLKit::gap('none'));
    $this->assertSame('[:where(&)]:gap-y-2.5', TALLKit::gapBlock('lg'));
    $this->assertSame('[:where(&)]:gap-x-1.5', TALLKit::gapInline('sm'));
    $this->assertSame('[:where(&)]:space-y-3.5', TALLKit::spaceBlock('2xl'));
    $this->assertSame('[:where(&)]:space-x-3.5', TALLKit::spaceInline('3xl', 'small'));
});

test('border style', function (string|bool|null $style, string $expected) {
    $this->assertSame($expected, TALLKit::borderStyle($style));
})->with('borderStyles');

test('generate class by size', function () {
    $values = ['1', '2', '3', '4', '5', '6', '7'];

    $this->assertSame('', TALLKit::generateClassBySize('md', 'w', []));
    $this->assertSame('[:where(&)]:w-3', TALLKit::generateClassBySize(null, 'w', $values));
    $this->assertSame('[:where(&)]:w-1', TALLKit::generateClassBySize('xs', 'w', $values));
    $this->assertSame('[:where(&)]:w-7', TALLKit::generateClassBySize('3xl', 'w', $values));
    $this->assertSame('[:where(&)]:w-3', TALLKit::generateClassBySize('unknown', 'w', $values));
    $this->assertSame('', TALLKit::generateClassBySize('3xl', 'w', ['1', '2', '3']));
});

test('the sizes css safelist is exactly what the php builds', function () {
    preg_match_all("/@source inline\\('([^']+)'\\)/", File::get(__DIR__.'/../../../resources/css/sizes.css'), $matches);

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

    $safelist = array_merge(...array_map($expand, $matches[1]));
    // Tailwind also reads src/ and the views (tallkit.css): a class written there in full is built too.
    $views = collect(File::allFiles(__DIR__.'/../../../resources/views'))->map(fn ($file) => $file->getContents())->implode("\n");
    $sources = collect(File::allFiles(__DIR__.'/../../../src'))->map(fn ($file) => $file->getContents())->implode("\n")."\n".$views;
    $written = fn (string $class) => (bool) preg_match('/(?<=^|[\s\'"`])'.preg_quote($class, '/').'(?=$|[\s\'"`])/m', $sources);

    preg_match_all('/generateClassBySize\(size: \$size, name: (.+?), values: \[([^\]]*)\]\)/', $views, $calls, PREG_SET_ORDER);
    $this->assertNotEmpty($calls);

    $classes = [];

    foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl', 'none', 'full', null] as $size) {
        foreach ([null, 'smallest', 'small', 'large', 'largest'] as $mode) {
            $classes[] = TALLKit::fontSize($size, $mode, true);
            $classes[] = TALLKit::fontSize($size, $mode, false);
            $classes[] = TALLKit::roundedSize($size, $mode, true, true);
            $classes[] = TALLKit::roundedSize($size, $mode);

            foreach (['width', 'height', 'widthHeight', 'iconSize', 'padding', 'paddingInline', 'paddingBlock', 'paddingStart', 'paddingEnd',
                'marginTop', 'marginBottom', 'gap', 'gapBlock', 'gapInline', 'spaceBlock', 'spaceInline'] as $method) {
                $classes[] = TALLKit::$method($size, $mode);
            }
        }

        // The otp input forces its width with the important modifier.
        $classes[] = TALLKit::width($size).'!';

        foreach ($calls as [, $name, $values]) {
            preg_match_all("/'([^']+)'/", $name, $names);
            $values = array_map(fn ($value) => trim($value, " '"), explode(',', $values));

            foreach ($names[1] as $name) {
                $classes[] = TALLKit::generateClassBySize($size, $name, $values);
            }
        }
    }

    $generated = array_unique(preg_split('/\s+/', implode(' ', $classes), flags: PREG_SPLIT_NO_EMPTY));

    $this->assertSame([], array_values(array_filter($generated, fn ($class) => ! in_array($class, $safelist, true) && ! $written($class))));
    $this->assertSame([], array_values(array_diff($safelist, $generated)));
    $this->assertSame([], array_values(array_filter($safelist, $written)));
});
