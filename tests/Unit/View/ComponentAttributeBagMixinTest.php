<?php

namespace TALLKit\Tests\Unit\View;

use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;
use TALLKit\View\ClassCache;

beforeEach(function () {
    config(['tallkit.cache_classes' => false]);
    ClassCache::flush();
});

test('pull returns and removes the attribute', function () {
    $bag = new ComponentAttributeBag(['name' => 'email', 'type' => 'text']);

    $this->assertSame('email', $bag->pull('name'));
    $this->assertFalse($bag->has('name'));
    $this->assertEquals(['type' => 'text'], $bag->getAttributes());
});

test('pull falls back to default or closure', function () {
    $bag = new ComponentAttributeBag;

    $this->assertNull($bag->pull('missing'));
    $this->assertSame('x', $bag->pull('missing', 'x'));
    $this->assertSame('y', $bag->pull('missing', fn () => 'y'));
});

test('classes merges defaults with attribute class', function () {
    $bag = new ComponentAttributeBag(['class' => 'p-4 font-bold']);

    $classed = $bag->classes('p-2', ['text-sm' => true, 'hidden' => false]);

    $this->assertNotSame($bag, $classed);
    $this->assertSame('text-sm p-4 font-bold', $classed->get('class'));
    $this->assertSame('p-4 font-bold', $bag->get('class'));
});

test('classes without attribute class', function () {
    $bag = (new ComponentAttributeBag)->classes('a', ['b']);

    $this->assertSame('a b', $bag->get('class'));
});

test('is enabled', function () {
    $bag = new ComponentAttributeBag(['a' => true, 'b' => 'false', 'c' => '0', 'd' => 'yes', 'e' => '']);

    $this->assertTrue($bag->isEnabled('a'));
    $this->assertFalse($bag->isEnabled('b'));
    $this->assertFalse($bag->isEnabled('c'));
    $this->assertTrue($bag->isEnabled('d'));
    $this->assertFalse($bag->isEnabled('e'));
    $this->assertFalse($bag->isEnabled('missing'));
});

test('with props forwards scope and attribute values', function () {
    $bag = new ComponentAttributeBag(['icon-trailing' => 'x', 'size' => 'sm', 'class' => 'c']);

    $result = $bag->withProps(
        ['label' => '<b>', 'size' => 'lg'],
        ['label' => null, 'iconTrailing' => null, 'size' => null],
        ['label' => 'ignored', 'missing' => null],
    );

    $this->assertEquals(
        ['class' => 'c', 'label' => '&lt;b&gt;', 'iconTrailing' => 'x', 'size' => 'lg'],
        $result->getAttributes(),
    );
});

test('with element field and field control props', function () {
    $bag = new ComponentAttributeBag(['icon-trailing' => 'arrow', 'data-x' => '1']);

    $this->assertEquals(['data-x' => '1', 'iconTrailing' => 'arrow', 'label' => 'L'], $bag->withElementProps(['label' => 'L'])->getAttributes());
    $this->assertEquals(['icon-trailing' => 'arrow', 'data-x' => '1', 'help' => 'H'], $bag->withFieldProps(['help' => 'H'])->getAttributes());
    $this->assertEquals(['data-x' => '1', 'iconTrailing' => 'arrow', 'kbd' => 'K'], $bag->withFieldControlProps(['kbd' => 'K'])->getAttributes());
    $this->assertEquals(['data-x' => '1', 'extra' => 'E'], $bag->withFieldControlProps(['extra' => 'E', 'iconTrailing' => null], ['extra' => null])->except('iconTrailing')->getAttributes());
});

test('without field prefixes', function () {
    $bag = new ComponentAttributeBag([
        'class' => 'a',
        'label:class' => 'b',
        'icon:size' => 'sm',
        'tooltip:position' => 'top',
        'custom:x' => 'y',
        'id' => 'i',
    ]);

    $this->assertEquals(['class' => 'a', 'custom:x' => 'y', 'id' => 'i'], $bag->withoutFieldPrefixes()->getAttributes());
    $this->assertEquals(['class' => 'a', 'id' => 'i'], $bag->withoutFieldPrefixes(['custom:'])->getAttributes());
});

test('field context', function () {
    $bag = new ComponentAttributeBag(['name' => 'user.first_name', 'placeholder' => true]);

    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $bag->fieldContext(null, 'my-id');

    $this->assertSame('user.first_name', $name);
    $this->assertSame('user.first_name', $fieldName);
    $this->assertSame('First Name', $label);
    $this->assertSame('First Name', $placeholder);
    $this->assertFalse($invalid);
    $this->assertFalse($wireModel);
    $this->assertSame('my-id', $id);
});

test('wire key only while rendering livewire', function () {
    $bag = new ComponentAttributeBag(['id' => 'a']);

    $this->assertSame($bag, $bag->wireKey('k'));

    TALLKit::partialMock()->shouldReceive('isRenderingLivewire')->andReturn(true);

    $this->assertEquals(['id' => 'a', 'wire:key' => 'k'], $bag->wireKey('k')->getAttributes());
    $this->assertSame($bag, $bag->wireKey(null));
});

test('prefixed strips prefix', function () {
    $bag = new ComponentAttributeBag(['icon:class' => 'a', 'icon:size' => 'sm', 'label:class' => 'b', 'id' => 'x']);

    $this->assertEquals(['class' => 'a', 'size' => 'sm'], $bag->prefixed('icon:')->getAttributes());
    $this->assertEquals(['icon:class' => 'a', 'icon:size' => 'sm'], $bag->prefixed('icon:', true)->getAttributes());
    $this->assertEquals(['i-class' => 'a', 'i-size' => 'sm'], $bag->prefixed('icon:', 'i-')->getAttributes());
    $this->assertEquals([], $bag->prefixed('none:')->getAttributes());
});

test('prefixed with nested prefixes', function () {
    $bag = new ComponentAttributeBag([
        'field:class' => 'f',
        'label:class' => '<l>',
        'help:id' => 'h',
    ]);

    $this->assertEquals(
        ['class' => 'f', 'label:class' => '<l>', 'hint:id' => 'h'],
        $bag->prefixed('field:', with: ['label:', 'hint:' => 'help:'])->getAttributes(),
    );
});

test('with data key', function () {
    $bag = new ComponentAttributeBag(['id' => 'a']);

    $this->assertSame($bag, $bag->withDataKey());
    $this->assertEquals(['id' => 'a', 'data-tallkit-button' => true], $bag->withDataKey('button')->getAttributes());
    $this->assertEquals(['id' => 'a', 'data-tallkit-size' => 'sm'], $bag->withDataKey('size', 'sm')->getAttributes());
});

test('translateAriaLabel translates the aria-label once', function () {
    app('translator')->addLines(['*.Tom & Jerry' => 'Tom e Jerry'], 'en');

    $bag = new ComponentAttributeBag(['aria-label' => 'Tom &amp; Jerry', 'id' => 'a']);
    $translated = $bag->translateAriaLabel();

    $this->assertNotSame($bag, $translated);
    $this->assertSame('Tom e Jerry', $translated->get('aria-label'));
    $this->assertSame('a', $translated->get('id'));
    $this->assertSame('Tom &amp; Jerry', $bag->get('aria-label'));
});

test('translateAriaLabel keeps a bag without a translation for its aria-label', function () {
    foreach ([[], ['aria-label' => ''], ['aria-label' => true], ['aria-label' => 'No key here']] as $attributes) {
        $bag = new ComponentAttributeBag($attributes);

        $this->assertSame($bag, $bag->translateAriaLabel());
    }
});

test('ariaLabel merges the translated text or the default', function () {
    app('translator')->addLines(['*.Chart' => 'Gráfico', '*.Sales' => 'Vendas'], 'en');

    $this->assertSame('Vendas', (new ComponentAttributeBag)->ariaLabel('Sales', default: 'Chart')->get('aria-label'));
    $this->assertSame('Gráfico', (new ComponentAttributeBag)->ariaLabel(null, default: 'Chart')->get('aria-label'));
    $this->assertSame('Mine', (new ComponentAttributeBag(['aria-label' => 'Mine']))->ariaLabel('Sales')->get('aria-label'));

    $bag = new ComponentAttributeBag;
    $this->assertSame($bag, $bag->ariaLabel(null));
    $this->assertSame($bag, $bag->ariaLabel(false));
});

test('ariaLabel translates an aria-label already in the bag once', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $this->assertSame('B', (new ComponentAttributeBag(['aria-label' => 'A']))->ariaLabel('Other')->get('aria-label'));
    $this->assertSame('B', (new ComponentAttributeBag)->ariaLabel('A')->get('aria-label'));
});

test('plainText reads a bag value as decoded and translated text', function () {
    app('translator')->addLines(['*.Tom & Jerry' => 'Tom e Jerry', '*.Show all' => 'Ver tudo'], 'en');

    $this->assertSame('Tom e Jerry', (new ComponentAttributeBag(['label' => 'Tom &amp; Jerry']))->plainText('label'));
    $this->assertSame("Tom's & co", (new ComponentAttributeBag(['label' => TALLKit::translated("Tom's & co")]))->plainText('label'));
    $this->assertSame('Ver tudo', (new ComponentAttributeBag)->plainText('label', 'Show all'));
    $this->assertSame('', (new ComponentAttributeBag)->plainText('label'));
});

class ComponentAttributeBagMixinBag extends ComponentAttributeBag {}

test('prefixed keeps the bag class', function () {
    $this->assertInstanceOf(ComponentAttributeBagMixinBag::class, (new ComponentAttributeBagMixinBag(['icon:size' => 'sm']))->prefixed('icon:'));
});
