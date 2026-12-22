<?php

namespace TALLKit\Tests\Unit\View\Compilers;

use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use TALLKit\View\Compilers\PropsCompiler;

function expected(string $props, string $component = 'null'): string
{
    $hash = var_export(hash('xxh128', $props), true);

    return "<?php \$attributes = \\TALLKit\\View\\Compilers\\PropsCompiler::prepare({$component}, \$attributes); \$__tkProps = {$props}; "
        ."foreach (\\TALLKit\\View\\Compilers\\PropsCompiler::unescape(get_defined_vars(), \$__tkProps, {$hash}) as \$__tkName => \$__tkValue) { \$\$__tkName = \$__tkValue; } "
        .'unset($__tkName, $__tkValue, $__tkProps); ?>'."\n"
        ."@props({$props})\n"
        .'<?php if (isset($__blaze)) { foreach (\\array_keys($attributes->getAttributes()) as $__tkKey) { if (! \\in_array($__tkKey, [\'attributes\', \'slot\', \'__env\', \'__blaze\'], true)) { unset($$__tkKey); } } unset($__tkKey); } ?>';
}

test('compile rewrites props directive', function () {
    $this->assertSame(
        "a\n".expected("['size' => null, 'label']")."\nb",
        PropsCompiler::compile("a\n@props(['size' => null, 'label'])\nb"),
    );
});

test('compile allows space before parenthesis and multiple directives', function () {
    $this->assertSame(
        expected("['a']").' '.expected("['b']"),
        PropsCompiler::compile("@props \t(['a']) @props(['b'])"),
    );
});

test('compile merges the defaults in the first directive only', function () {
    $this->assertSame(
        expected("['a']", "'table.row'").' '.expected("['b']"),
        PropsCompiler::compile("@props(['a']) @props(['b'])", 'table.row'),
    );
});

test('prepare marks the request once and merges the defaults read then', function () {
    config(['tallkit.defaults' => ['badge' => ['class' => 'mt-1']]]);
    $attributes = new ComponentAttributeBag(['id' => 'a']);

    $this->assertSame('mt-1', PropsCompiler::prepare('badge', $attributes)->get('class'));
    $this->assertTrue(app('tallkit')->state('assets')['components']);
    $this->assertSame($attributes, PropsCompiler::prepare('button', $attributes));
    $this->assertSame($attributes, PropsCompiler::prepare(null, $attributes));

    config(['tallkit.defaults' => []]);
    $this->assertSame('mt-1', PropsCompiler::prepare('badge', $attributes)->get('class'));

    // A new request reads them again.
    $this->app->forgetScopedInstances();
    $this->assertSame($attributes, PropsCompiler::prepare('badge', $attributes));
});

test('unescape memoizes the prop names by hash', function () {
    $attributes = new ComponentAttributeBag(['icon-trailing' => 'arrow']);

    $this->assertSame('arrow', PropsCompiler::unescape(['attributes' => $attributes], ['iconTrailing' => null], 'h1')['attributes']->get('iconTrailing'));
    $this->assertSame('arrow', PropsCompiler::unescape(['attributes' => $attributes], ['iconTrailing' => null], 'h1')['attributes']->get('iconTrailing'));
});

test('compile handles nested parentheses strings and comments', function () {
    $props = <<<'PHP'
        [
            'a' => f(1, (2)),
            'b' => ')\'(',
            'c' => "\")",
            // a ) comment
            # another ) comment
            /* block ) comment */
            'd' => null,
        ]
        PHP;

    $this->assertSame(expected($props).'tail', PropsCompiler::compile("@props({$props})tail"));
});

test('compile writes out the props groups', function () {
    $compiled = PropsCompiler::compile("@props([...TALLKit::fieldControlProps(), 'a' => 1, ... \\TALLKit::elementProps()])");

    $this->assertStringContainsString("@props(['prepend' => NULL, 'append' => NULL, 'icon' => NULL, 'iconTrailing' => NULL, 'kbd' => NULL, 'loading' => NULL, 'a' => 1, 'ariaLabel' => NULL,", $compiled);
    $this->assertStringNotContainsString('...', $compiled);
});

test('compile ignores escaped and prefixed directives', function () {
    $value = "@@props(['a']) x@props(['b']) {{ \$x }}";

    $this->assertSame($value, PropsCompiler::compile($value));
});

test('compile leaves unbalanced directive untouched', function () {
    foreach (["@props(['a'", "@props(['a' // open", "@props(['a' /* open"] as $value) {
        $this->assertSame($value, PropsCompiler::compile($value));
    }
});

test('unescape without attribute bag', function () {
    $this->assertSame([], PropsCompiler::unescape([], ['a']));
    $this->assertSame([], PropsCompiler::unescape(['attributes' => ['a' => 1]], ['a']));
});

test('unescape returns nothing when unchanged', function () {
    $attributes = new ComponentAttributeBag(['label' => 'plain', 'class' => '&amp;', 'items' => [1]]);

    $this->assertSame([], PropsCompiler::unescape(['attributes' => $attributes], ['label', 'items' => []]));
});

test('unescape decodes escaped prop values', function () {
    $attributes = new ComponentAttributeBag(['label' => 'Tom &amp; &quot;Jerry&#039;', 'class' => '&amp;', 0 => 'x']);

    $result = PropsCompiler::unescape(
        ['attributes' => $attributes, 'label' => 'Tom &amp; &quot;Jerry&#039;'],
        ['label' => null],
    );

    $this->assertSame('Tom & "Jerry\'', $result['label']);
    $this->assertSame(
        ['label' => 'Tom & "Jerry\'', 'class' => '&amp;', 0 => 'x'],
        $result['attributes']->getAttributes(),
    );
});

test('unescape decodes a forwarded value exactly one level', function () {
    $attributes = new ComponentAttributeBag(['label' => 'Tom &amp;amp; Jerry', 'title' => 'AT&amp;T &lt;b&gt; <i>']);

    $result = PropsCompiler::unescape(['attributes' => $attributes], ['label' => null, 'title' => null]);

    $this->assertSame(['label' => 'Tom &amp; Jerry', 'title' => 'AT&T <b> <i>'], $result['attributes']->getAttributes());
});

test('unescape keeps the tag value when nothing was forwarded', function () {
    $attributes = new ComponentAttributeBag(['label' => 'a &amp; b']);

    $result = PropsCompiler::unescape(['attributes' => $attributes, 'label' => 'a & b'], ['label']);

    $this->assertArrayNotHasKey('label', $result);
    $this->assertSame(['label' => 'a & b'], $result['attributes']->getAttributes());
});

test('unescape lets the forwarded value win over the tag value', function () {
    $attributes = new ComponentAttributeBag(['label' => 'a &amp; b', 'icon' => null]);

    $result = PropsCompiler::unescape(['attributes' => $attributes, 'label' => 'tag', 'icon' => 'tag'], ['label', 'icon']);

    $this->assertSame('a & b', $result['label']);
    $this->assertNull($result['icon']);
});

test('unescape fills a null tag value with the forwarded one', function () {
    $attributes = new ComponentAttributeBag(['label' => 'a &amp; b']);

    $this->assertSame('a & b', PropsCompiler::unescape(['attributes' => $attributes, 'label' => null], ['label'])['label']);
});

test('unescape lets a forwarded kebab value win over the tag camel value', function () {
    $attributes = new ComponentAttributeBag(['iconTrailing' => 'tag', 'icon-trailing' => 'forwarded']);

    $result = PropsCompiler::unescape(['attributes' => $attributes, 'iconTrailing' => 'tag'], ['iconTrailing' => null]);

    $this->assertSame('forwarded', $result['iconTrailing']);
});

test('unescape keeps a slot over the forwarded value', function () {
    $attributes = new ComponentAttributeBag(['icon' => 'star']);

    $this->assertArrayNotHasKey('icon', PropsCompiler::unescape(['attributes' => $attributes, 'icon' => new ComponentSlot('<svg></svg>')], ['icon']));
});

test('unescape keeps non string tag values', function () {
    $items = ['a' => 1];
    $attributes = new ComponentAttributeBag(['items' => $items, 'count' => 2]);

    $this->assertSame([], PropsCompiler::unescape(['attributes' => $attributes, 'items' => $items, 'count' => 2], ['items', 'count']));
});

test('unescape renames kebab attribute to declared camel prop', function () {
    $attributes = new ComponentAttributeBag(['icon-trailing' => 'arrow', 'data-x' => '1']);

    $result = PropsCompiler::unescape(['attributes' => $attributes], ['iconTrailing' => null]);

    $this->assertSame(['attributes'], array_keys($result));
    $this->assertSame(['iconTrailing' => 'arrow', 'data-x' => '1'], $result['attributes']->getAttributes());
});

test('unescape keeps kebab attribute when camel already set', function () {
    $attributes = new ComponentAttributeBag(['icon-trailing' => 'kebab', 'iconTrailing' => 'camel']);

    $this->assertSame([], PropsCompiler::unescape(['attributes' => $attributes], ['iconTrailing' => null]));
});

test('unescape keeps kebab attribute when prop is declared kebab', function () {
    $attributes = new ComponentAttributeBag(['icon-trailing' => 'arrow']);

    $this->assertSame([], PropsCompiler::unescape(['attributes' => $attributes], ['icon-trailing']));
});

test('compile gives a package view without props the prelude', function () {
    $this->assertSame(
        "<?php \$attributes = \\TALLKit\\View\\Compilers\\PropsCompiler::prepare('table.row', \$attributes); ?><tr></tr>",
        PropsCompiler::compile('<tr></tr>', 'table.row'),
    );
    $this->assertSame('<tr></tr>', PropsCompiler::compile('<tr></tr>'));
});
