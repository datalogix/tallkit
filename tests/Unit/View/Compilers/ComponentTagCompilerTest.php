<?php

namespace TALLKit\Tests\Unit\View\Compilers;

use Illuminate\Support\Facades\Blade;
use TALLKit\View\Compilers\ComponentTagCompiler;

// Without the tag keys ComponentTagCompiler writes around every package tag (tested on their own below).
function compileTags(string $value): string
{
    return preg_replace('/<\?php \\\\TALLKit\\\\TALLKit::\$tagPath\[\] = \'[^\']*\'; \?>|<\?php \\\\array_pop\(\\\\TALLKit\\\\TALLKit::\$tagPath\); \?>/', '', ComponentTagCompiler::compile($value));
}

// The PHP ComponentTagCompiler writes at the start and the end of every component slot.
function slotted(string $content): string
{
    return '<?php \\TALLKit\\TALLKit::$slotDepth++; ?>'.$content.'<?php \\TALLKit\\TALLKit::$slotDepth--; ?>';
}

test('rewrites opening and closing tags', function () {
    $this->assertSame(
        '<x-tallkit::button type="submit" :disabled="$busy">'.slotted('Save').'</x-tallkit::button>',
        compileTags('<tk:button type="submit" :disabled="$busy">Save</tk:button>'),
    );
});

test('rewrites nested names and closing with spaces', function () {
    $this->assertSame(
        '<x-tallkit::accordion.item>'.slotted('x').'</x-tallkit::accordion.item>',
        compileTags('<tk:accordion.item>x</ tk:accordion.item >'),
    );
});

test('rewrites self closing tags', function () {
    $this->assertSame('<x-tallkit::icon name="check" />', compileTags('<tk:icon name="check" />'));
});

test('self closing tag with slot attribute is wrapped in a slot', function () {
    $this->assertSame(
        'a<x-slot:icon><x-tallkit::icon name="check" /></x-slot:icon>',
        compileTags('a<tk:icon slot="icon" name="check" />'),
    );
});

test('keeps class style attributes echo and short bindings', function () {
    $tag = '<tk:badge @class([\'a\', \'b\' => $on]) @style([\'color: red\']) {{ $attributes->except(\'x\') }} :$color data-x=1 slot="x" />';

    $this->assertSame(
        '<x-slot:x><x-tallkit::badge @class([\'a\', \'b\' => $on]) @style([\'color: red\']) {{ $attributes->except(\'x\') }} :$color data-x=1 /></x-slot:x>',
        compileTags($tag),
    );
});

test('every prefix compiles to the same tag', function (string $prefix) {
    $this->assertSame(
        '<x-tallkit::accordion.item a="1">'.slotted('x').'</x-tallkit::accordion.item><x-tallkit::icon name="check" /><x-slot:x><x-tallkit::icon name="check" /></x-slot:x>',
        compileTags("<{$prefix}accordion.item a=\"1\">x</{$prefix}accordion.item><{$prefix}icon name=\"check\" /><{$prefix}icon slot=\"x\" name=\"check\" />"),
    );
})->with(['tk:', 'tallkit:', 'x-tk::', 'x-tallkit::']);

test('leaves other tags, comments, verbatim and php blocks untouched', function () {
    $value = '<div tk:foo="1"></div><tkx:a /><x-tkx::a /><tallkits:a /> {{-- <tk:a /> --}} @verbatim <tk:b /> @endverbatim @php $x = "<tk:c />"; @endphp';

    $this->assertSame($value, compileTags($value));
});

test('blade renders the rewritten tags as package components', function () {
    $html = Blade::render('<tk:button type="submit">Save</tk:button>');

    $this->assertStringContainsString('<button', $html);
    $this->assertStringContainsString('type="submit"', $html);
    $this->assertStringContainsString('Save', $html);
    $this->assertStringNotContainsString('tk:', $html);
    $this->assertStringNotContainsString('x-tallkit', $html);
});

test('the four tag prefixes compile to the same component', function () {
    $tags = [
        '<tk:badge color="green" icon="mdi:check">Paid</tk:badge>',
        '<tallkit:badge color="green" icon="mdi:check">Paid</tallkit:badge>',
        '<x-tallkit::badge color="green" icon="mdi:check">Paid</x-tallkit::badge>',
        '<x-tk::badge color="green" icon="mdi:check">Paid</x-tk::badge>',
    ];

    // Not Blade::render(): it would reuse a view compiled in an earlier run.
    $compiled = array_map(fn ($tag) => Blade::compileString($tag), $tags);

    $this->assertStringNotContainsString('<x-tallkit::', $compiled[0]);
    $this->assertSame([$compiled[0]], array_values(array_unique($compiled)));
});

test('a stepper and a field group get a scope on their tag, and a stepper its current and items', function () {
    $this->assertSame(
        '<x-tallkit::stepper current="2" :attributes="app(\'tallkit\')->awareDefaults(\'stepper\', [\'items\', \'size\', \'vertical\'])" :tallkit-stepper="app(\'tallkit\')->nextScope(\'tallkitStepper\')">'.slotted('<x-tallkit::stepper.step />').'</x-tallkit::stepper>',
        compileTags('<tk:stepper current="2"><tk:stepper.step /></tk:stepper>'),
    );
    $this->assertSame(
        "<x-tallkit::stepper\n    :\$current :items=\"\$steps\" :\$size vertical :tallkit-stepper=\"app('tallkit')->nextScope('tallkitStepper')\" />",
        compileTags("<tk:stepper\n    :\$current :items=\"\$steps\" :\$size vertical />"),
    );
    $this->assertSame(
        '<x-tallkit::field.group prefix="$" :tallkit-field-group="app(\'tallkit\')->nextScope(\'tallkitFieldGroup\')" :tallkit-field-group-depth="\\TALLKit\\TALLKit::$slotDepth">'.slotted('x').'</x-tallkit::field.group>',
        compileTags('<tk:field.group prefix="$">x</tk:field.group>'),
    );
});

test('a stepper forwarding attributes gets the current and items its bag lacks', function () {
    $this->assertSame(
        '<x-tallkit::stepper :attributes="app(\'tallkit\')->awareDefaults(\'stepper\', [\'current\', \'items\', \'size\', \'vertical\'], $attributes)" :tallkit-stepper="app(\'tallkit\')->nextScope(\'tallkitStepper\')" />',
        compileTags('<tk:stepper :attributes="$attributes" />'),
    );
});

test('the slot of every component counts its depth, a named slot does not', function () {
    $group = ' :tallkit-field-group="app(\'tallkit\')->nextScope(\'tallkitFieldGroup\')" :tallkit-field-group-depth="\\TALLKit\\TALLKit::$slotDepth"';

    $this->assertSame(
        '<x-tallkit::field.group'.$group.'>'.slotted('<x-slot:prefix><x-card>'.slotted('a').'</x-card></x-slot><x-tallkit::input name="a" /><x-tallkit::dropdown>'.slotted('<x-tallkit::input name="b" /><x-tallkit::dropdown>'.slotted('c').'</x-tallkit::dropdown>').'</x-tallkit::dropdown>{{-- </tk:field.group> --}}<flux:select>'.slotted('d').'</flux:select>').'</x-tallkit::field.group>',
        compileTags('<tk:field.group><x-slot:prefix><x-card>a</x-card></x-slot><tk:input name="a" /><tk:dropdown><tk:input name="b" /><tk:dropdown>c</tk:dropdown></tk:dropdown>{{-- </tk:field.group> --}}<flux:select>d</flux:select></tk:field.group>'),
    );
    $this->assertSame('</x-tallkit::card>', compileTags('</tk:card>'));
});

test('a parent giving its children props through @aware puts the ones not written in its bag', function () {
    $this->assertSame(
        '<x-tallkit::nav color="red" :attributes="app(\'tallkit\')->awareDefaults(\'nav\', [\'list\', \'size\', \'variant\', \'indicator\'])">'.slotted('<x-tallkit::nav.item />').'</x-tallkit::nav>',
        compileTags('<tk:nav color="red"><tk:nav.item /></tk:nav>'),
    );
    $this->assertSame(
        '<x-tallkit::tab.group :attributes="app(\'tallkit\')->awareDefaults(\'tab.group\', [\'size\', \'variant\', \'color\', \'orientation\'], $attributes->except(\'x\'))" />',
        compileTags('<tk:tab.group :attributes="$attributes->except(\'x\')" />'),
    );
    $this->assertSame(
        '<x-tallkit::status.group :attributes="app(\'tallkit\')->awareDefaults(\'status.group\', [\'variant\'], $attributes)" :$size />',
        compileTags('<tk:status.group {{ $attributes }} :$size />'),
    );
    // A bag in single quotes is left as written; a parent whose props are all written gets nothing.
    $this->assertSame('<x-tallkit::otp :attributes=\'$attributes\' />', compileTags('<tk:otp :attributes=\'$attributes\' />'));
    $this->assertSame('<x-tallkit::status.group size="lg" variant="card" />', compileTags('<tk:status.group size="lg" variant="card" />'));
});

test('a key in the value of another attribute is not written on the tag', function (string $parent, array $keys) {
    $values = implode(' ', $keys);
    $list = "['".implode("', '", $keys)."']";

    foreach (["title=\"Pick a {$values}\"", "title='Pick a {$values}'", ":title=\"'{$values}'\"", "x-on:click=\"{$values} = 1\""] as $attribute) {
        $this->assertStringContainsString(
            "awareDefaults('{$parent}', {$list})",
            compileTags("<tk:{$parent} {$attribute} />"),
            $attribute,
        );
    }
})->with(fn () => collect(ComponentTagCompiler::AWARE_PROPS)->map(fn (array $props, string $parent) => [$parent, array_keys(ComponentTagCompiler::awareProps($parent))])->all());

test('a self-closing tag ending in an unquoted value opens no slot', function () {
    foreach (['<x-dynamic-component component=tallkit::badge/>', '<x-icon :size=4/>', '<flux:icon name=check/>', '<x-icon name=a/b />'] as $tag) {
        $this->assertSame($tag.'<x-tallkit::badge />', compileTags($tag.'<tk:badge />'), $tag);
    }
});

test('every package tag pushes a key of its own while it renders, slot included', function () {
    $push = fn (string $key) => '<?php \\TALLKit\\TALLKit::$tagPath[] = \''.$key.'\'; ?>';
    $pop = '<?php \\array_pop(\\TALLKit\\TALLKit::$tagPath); ?>';

    $this->assertSame(
        $push('1').'<x-tallkit::card>'.slotted($push('2').'<x-tallkit::input />'.$pop.'<x-card>'.slotted('a').'</x-card>').'</x-tallkit::card>'.$pop.$push('3').'<x-tallkit::badge />'.$pop,
        ComponentTagCompiler::compile('<tk:card><tk:input /><x-card>a</x-card></tk:card><tk:badge />'),
    );

    // The file is part of the key, as a path from the app's base; a tag left open is closed with its parent.
    $file = substr(md5('resources/views/a.blade.php'), 0, 6);

    $this->assertSame(
        $push($file.':1').'<x-tallkit::card>'.'<?php \\TALLKit\\TALLKit::$slotDepth++; ?>'.$push($file.':2').'<x-tallkit::dropdown>'.slotted('').'</x-tallkit::card>'.$pop.$pop,
        ComponentTagCompiler::compile('<tk:card><tk:dropdown></tk:card>', base_path('resources/views/a.blade.php')),
    );
});
