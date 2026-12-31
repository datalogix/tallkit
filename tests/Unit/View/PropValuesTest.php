<?php

namespace TALLKit\Tests\Unit\View;

use Illuminate\Support\Facades\File;
use TALLKit\View\PropValues;

function componentsWithProp(string $prop): array
{
    $root = realpath(__DIR__.'/../../../resources/views');
    $tags = [];

    foreach (File::allFiles($root) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        preg_match('/@props\(\[(.*?)\n\]\)/s', $file->getContents(), $props);

        if (! preg_match("/'{$prop}'\\s*=>/", $props[1] ?? '')) {
            continue;
        }

        $parts = explode('/', substr($file->getRelativePathname(), 0, -10));

        if (count($parts) > 1 && end($parts) === $parts[count($parts) - 2]) {
            array_pop($parts);
        }

        $tags[] = implode('.', $parts);
    }

    sort($tags);

    return $tags;
}

test('the components whose size or color is checked are the ones with that prop', function () {
    $sorted = fn (array $tags) => collect($tags)->sort()->values()->all();

    $this->assertSame(componentsWithProp('size'), $sorted(PropValues::SIZED));
    $this->assertSame(componentsWithProp('color'), $sorted(PropValues::COLORED));
});

test('every component with a variant prop lists its variants', function () {
    $this->assertSame(componentsWithProp('variant'), collect(PropValues::VARIANTS)->keys()->sort()->values()->all());
});
