<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Support\Facades\File;

// Labels made from a field's name (name="email" → "Email"): no literal for them in the package.
const FROM_NAMES = ['City', 'Complement', 'Email', 'Login', 'Name', 'Neighborhood', 'Number', 'Password', 'State', 'Username', 'Zipcode'];

function translations(): array
{
    return json_decode(File::get(__DIR__.'/../../lang/pt_BR.json'), true);
}

function sources(): string
{
    return collect([...File::allFiles(__DIR__.'/../../src'), ...File::allFiles(__DIR__.'/../../resources/views')])
        ->filter(fn ($file) => $file->getExtension() === 'php')
        ->map(fn ($file) => $file->getContents())
        ->implode("\n");
}

test('every literal key is translated', function () {
    preg_match_all("/(?:__|trans_choice|@lang|jsTranslate|jsTranslateChoice)\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", sources(), $matches);

    $missing = collect($matches[1])
        ->map(fn ($key) => stripslashes($key))
        ->reject(fn ($key) => preg_match('/^[a-z_]+\.[a-z_.*]+$/', $key))
        ->unique()
        ->reject(fn ($key) => array_key_exists($key, translations()))
        ->values()
        ->all();

    $this->assertSame([], $missing);
});

test('every literal text attribute of a component tag is translated', function () {
    // A tag of the package (any prefix), up to the > outside quotes, {{ }} and directives.
    $tag = '/<(?:tk:|tallkit:|x-tallkit::|x-tk::)[\w.-]+((?:\s+(?:\{\{.*?\}\}|@\w+(?:\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?|[^\s=>"\'{]+(?:=(?:"[^"]*"|\'[^\']*\'))?))*)\s*\/?>/s';
    // A text the component translates, written as plain text: not bound, not Alpine or Livewire,
    // not Blade output and not PHP concatenated into a string.
    $attribute = '/(?<=\s)((?:[\w-]+:)*)(?:label|placeholder|tooltip|description|aria-label|title|text|confirm|empty)="([^"{]*)"/';

    $missing = collect(File::allFiles(__DIR__.'/../../resources/views'))
        ->flatMap(function ($file) use ($tag, $attribute) {
            preg_match_all($tag, $file->getContents(), $tags);
            preg_match_all($attribute, implode(' ', $tags[1]), $matches, PREG_SET_ORDER);

            return collect($matches)
                ->reject(fn ($match) => preg_match('/^(x-|wire:)/', $match[1]) || $match[2] === '' || str_contains($match[2], '.$') || str_starts_with($match[2], '__'))
                ->map(fn ($match) => $match[2]);
        })
        ->unique()
        ->reject(fn ($key) => array_key_exists($key, translations()))
        ->values()
        ->all();

    $this->assertSame([], $missing);
});

test('every translation is used', function () {
    $sources = sources();

    $unused = collect(array_keys(translations()))
        ->reject(fn ($key) => in_array($key, FROM_NAMES, true))
        ->reject(fn ($key) => str_contains($sources, "'".addcslashes($key, "'\\")."'") || str_contains($sources, '"'.$key.'"'))
        ->values()
        ->all();

    $this->assertSame([], $unused);
});

test('placeholders and plurals match', function () {
    foreach (translations() as $key => $value) {
        preg_match_all('/:[\w-]+/', $key, $keyPlaceholders);
        preg_match_all('/:[\w-]+/', $value, $valuePlaceholders);

        $this->assertEqualsCanonicalizing(array_unique($keyPlaceholders[0]), array_unique($valuePlaceholders[0]), $key);
        $this->assertSame(substr_count($key, '|') ?: substr_count($value, '|'), substr_count($value, '|'), $key);
    }
});

test('keys are sorted', function () {
    $keys = array_keys(translations());
    $sorted = $keys;
    usort($sorted, strcasecmp(...));

    $this->assertSame($sorted, $keys);
});
