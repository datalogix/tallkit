<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Finder\Finder;

dataset('package views', function () {
    $directory = realpath(__DIR__.'/../../../resources/views');

    foreach (Finder::create()->files()->in($directory)->name('*.blade.php')->sortByName() as $file) {
        yield $file->getRelativePathname() => [$file->getRealPath()];
    }
});

test('package view compiles to valid PHP', function (string $path) {
    // PropsCompiler only runs when the compiler's path is inside the package views.
    Blade::setPath($path);

    $source = file_get_contents($path);
    $compiled = Blade::compileString($source);

    $this->assertStringNotContainsString('<tk:', $compiled);

    if (preg_match('/(?<![\w@])@props[ \t]*\(/', $source)) {
        $this->assertStringContainsString('PropsCompiler::unescape', $compiled);
    }

    try {
        token_get_all($compiled, TOKEN_PARSE);
    } catch (\ParseError $e) {
        $this->fail("{$path}: {$e->getMessage()} on line {$e->getLine()}");
    }
})->with('package views');

// An unpaired marker makes Livewire's morph match the wrong blocks and replace everything after the component.
test('package view opens and closes the same number of livewire morph blocks', function (string $path) {
    Blade::setPath($path);

    $compiled = Blade::compileString(file_get_contents($path));

    $this->assertSame(substr_count($compiled, '[if BLOCK]'), substr_count($compiled, '[if ENDBLOCK]'), $path);
})->with('package views');

test('tallkit.defaults reaches the views without props', function () {
    config(['tallkit.defaults' => ['table.row' => ['class' => 'x-default-row'], 'tab.panels' => ['data-x' => 'panels']]]);

    $this->assertMatchesRegularExpression('/<tr[^>]*x-default-row/', Blade::render('<tk:table :rows="[[\'id\' => 1, \'name\' => \'A\']]" />'));
    $this->assertStringContainsString('data-x="panels"', Blade::render('<tk:tab.panels>A</tk:tab.panels>'));
});

test('a view without props marks the request as rendering components', function () {
    Blade::render('<tk:tab.panels>A</tk:tab.panels>');

    $this->assertTrue(app('tallkit')->state('assets')['components']);
});

test('tallkit.defaults gives every use of a component its attributes, and the tag wins', function () {
    config(['tallkit.defaults' => ['badge' => ['color' => 'green', 'class' => 'mt-1'], 'table.column' => ['class' => 'uppercase']]]);

    $this->assertStringContainsString('tallkit-color-green', Blade::render('<tk:badge>A</tk:badge>'));
    $own = Blade::render('<tk:badge color="red" class="mt-4">B</tk:badge>');
    $this->assertStringContainsString('tallkit-color-red', $own);
    $this->assertStringContainsString('mt-4', $own);
    $this->assertStringNotContainsString('mt-1', $own);
    $this->assertMatchesRegularExpression('/<th[^>]*uppercase/', Blade::render('<tk:table :rows="[[\'id\' => 1, \'name\' => \'A\']]" />'));
});
