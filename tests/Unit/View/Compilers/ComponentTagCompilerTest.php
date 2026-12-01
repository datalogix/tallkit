<?php

namespace TALLKit\Tests\Unit\View\Compilers;

use Illuminate\Support\Facades\Blade;
use TALLKit\View\Compilers\ComponentTagCompiler;

test('rewrites opening and closing tags', function () {
    $this->assertSame(
        '<x-tallkit::button type="submit" :disabled="$busy">Save</x-tallkit::button>',
        ComponentTagCompiler::compile('<tk:button type="submit" :disabled="$busy">Save</tk:button>'),
    );
});

test('rewrites nested names and closing with spaces', function () {
    $this->assertSame(
        '<x-tallkit::accordion.item>x</x-tallkit::accordion.item>',
        ComponentTagCompiler::compile('<tk:accordion.item>x</ tk:accordion.item >'),
    );
});

test('rewrites self closing tags', function () {
    $this->assertSame('<x-tallkit::icon name="check" />', ComponentTagCompiler::compile('<tk:icon name="check" />'));
});

test('self closing tag with slot attribute is wrapped in a slot', function () {
    $this->assertSame(
        'a<x-slot:icon><x-tallkit::icon name="check" /></x-slot:icon>',
        ComponentTagCompiler::compile('a<tk:icon slot="icon" name="check" />'),
    );
});

test('keeps class style attributes echo and short bindings', function () {
    $tag = '<tk:badge @class([\'a\', \'b\' => $on]) @style([\'color: red\']) {{ $attributes->except(\'x\') }} :$color data-x=1 slot="x" />';

    $this->assertSame(
        '<x-slot:x><x-tallkit::badge @class([\'a\', \'b\' => $on]) @style([\'color: red\']) {{ $attributes->except(\'x\') }} :$color data-x=1 /></x-slot:x>',
        ComponentTagCompiler::compile($tag),
    );
});

test('rewrites the tallkit and x-tk prefixes too', function () {
    $this->assertSame(
        '<x-tallkit::badge>A</x-tallkit::badge><x-tallkit::badge>B</x-tallkit::badge><x-slot:x><x-tallkit::icon name="check" /></x-slot:x>',
        ComponentTagCompiler::compile('<tallkit:badge>A</tallkit:badge><x-tk::badge>B</x-tk::badge><x-tallkit::icon slot="x" name="check" />'),
    );
});

test('leaves other tags, comments, verbatim and php blocks untouched', function () {
    $value = '<div tk:foo="1"></div><tkx:a /><x-tkx::a /><tallkits:a /> {{-- <tk:a /> --}} @verbatim <tk:b /> @endverbatim @php $x = "<tk:c />"; @endphp';

    $this->assertSame($value, ComponentTagCompiler::compile($value));
});

test('blade renders the rewritten tags as package components', function () {
    $html = Blade::render('<tk:button type="submit">Save</tk:button>');

    $this->assertStringContainsString('<button', $html);
    $this->assertStringContainsString('type="submit"', $html);
    $this->assertStringContainsString('Save', $html);
    $this->assertStringNotContainsString('tk:', $html);
    $this->assertStringNotContainsString('x-tallkit', $html);
});

test('the four tag prefixes render the same component', function () {
    $tags = [
        '<tk:badge color="green" icon="mdi:check">Paid</tk:badge>',
        '<tallkit:badge color="green" icon="mdi:check">Paid</tallkit:badge>',
        '<x-tallkit::badge color="green" icon="mdi:check">Paid</x-tallkit::badge>',
        '<x-tk::badge color="green" icon="mdi:check">Paid</x-tk::badge>',
    ];

    $html = array_map(fn ($tag) => Blade::render($tag), $tags);

    $this->assertStringContainsString('Paid', $html[0]);
    $this->assertSame([$html[0]], array_values(array_unique($html)));
});
