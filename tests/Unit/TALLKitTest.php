<?php

namespace TALLKit\Tests\Unit;

use Illuminate\View\ComponentSlot;
use TALLKit\Facades\TALLKit;
use TALLKit\TALLKit as TALLKitClass;
use TALLKit\View\ClassBuilder;

test('it is resolved as singleton and alias', function () {
    $this->assertSame(app(TALLKitClass::class), app('tallkit'));
    $this->assertInstanceOf(TALLKitClass::class, TALLKit::getFacadeRoot());
});

test('classes returns class builder', function () {
    $this->assertInstanceOf(ClassBuilder::class, TALLKit::classes('a', 'b'));
});

test('is slot', function () {
    $this->assertTrue(TALLKit::isSlot(new ComponentSlot('x')));
    $this->assertFalse(TALLKit::isSlot('x'));
});

test('has content', function () {
    $this->assertTrue(TALLKit::hasContent(new ComponentSlot('x')));
    $this->assertFalse(TALLKit::hasContent(new ComponentSlot('<!-- c -->')));
    $this->assertTrue(TALLKit::hasContent(0));
    $this->assertTrue(TALLKit::hasContent('a'));
    $this->assertFalse(TALLKit::hasContent(false));
    $this->assertFalse(TALLKit::hasContent(''));
    $this->assertFalse(TALLKit::hasContent(null));
    $this->assertFalse(TALLKit::hasContent([]));
});

test('has content counts the fragment markers livewire leaves for content it skipped', function () {
    $this->assertTrue(TALLKit::hasContent(new ComponentSlot('<!--[if FRAGMENT:eyJ0eXBlIjoiaXNsYW5kIn0]><![endif]--><!--[if ENDFRAGMENT:eyJ0eXBlIjoiaXNsYW5kIn0]><![endif]-->')));
    $this->assertFalse(TALLKit::hasContent(new ComponentSlot(" <!-- c -->\n<!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]--> ")));
});
