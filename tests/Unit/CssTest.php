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
