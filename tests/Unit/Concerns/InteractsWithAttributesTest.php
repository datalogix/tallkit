<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

test('is attribute enabled', function () {
    foreach ([null, false, '', '0', 0, 'false'] as $value) {
        $this->assertFalse(TALLKit::isAttributeEnabled($value), var_export($value, true));
    }

    foreach ([true, 1, '1', 'true', 'yes', [], 0.0] as $value) {
        $this->assertTrue(TALLKit::isAttributeEnabled($value), var_export($value, true));
    }
});

test('attributes merge without sets returns an empty bag', function () {
    $this->assertSame([], TALLKit::attributesMerge()->getAttributes());
    $this->assertSame([], TALLKit::attributesMerge(null, null)->getAttributes());
});

test('attributes merge drops nulls and later sets win', function () {
    $bag = TALLKit::attributesMerge(
        ['id' => 'a', 'title' => 'first', 'class' => 'p-1', 'hidden' => null],
        null,
        new ComponentAttributeBag(['title' => 'second', 'class' => 'm-1', 'role' => null]),
    );

    $this->assertSame('a', $bag->get('id'));
    $this->assertSame('second', $bag->get('title'));
    $this->assertSame('p-1 m-1', $bag->get('class'));
    $this->assertFalse($bag->has('hidden'));
    $this->assertFalse($bag->has('role'));
});

test('attributes merge does not escape values', function () {
    $bag = TALLKit::attributesMerge(['x-on:click' => "open = 'a'"], ['id' => 'b']);

    $this->assertSame("open = 'a'", $bag->get('x-on:click'));
});

test('attributes from item', function () {
    $bag = new ComponentAttributeBag(['label' => '<b>']);

    $this->assertSame(['label' => '<b>'], TALLKit::attributesFromItem($bag));
    $this->assertSame(['label' => '&lt;b&gt;'], TALLKit::attributesFromItem('<b>'));
    $this->assertSame(['title' => 'Home'], TALLKit::attributesFromItem('Home', 'title'));
    $this->assertSame(['label' => 5], TALLKit::attributesFromItem(5));
    $this->assertSame(
        ['label' => 'A &amp; B', 'disabled' => true, 'count' => 2],
        TALLKit::attributesFromItem(['label' => 'A & B', 'disabled' => true, 'count' => 2]),
    );
});
