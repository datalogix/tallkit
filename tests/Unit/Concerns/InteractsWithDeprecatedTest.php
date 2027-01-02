<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Http\Request;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

test('the v1.3 helper names call their replacements', function () {
    $this->assertSame(TALLKit::shiftSize('lg', 1), TALLKit::adjustSize('lg', 1));
    $this->assertSame('sm', TALLKit::adjustSize());
    $this->assertSame(TALLKit::sizeScaleClass('lg', 'p', ['1', '2', '3', '4']), TALLKit::generateClassBySize('lg', 'p', ['1', '2', '3', '4']));
    $this->assertSame(TALLKit::elementId('field', 'user.name', 'error'), TALLKit::generateId('field', 'user.name', 'error'));
    $this->assertMatchesRegularExpression('/^tallkit-modal-[a-z0-9]{8}$/', TALLKit::generateId('modal'));
    $this->assertFalse(TALLKit::inLivewire());
    $this->assertSame('x', TALLKit::unlessLivewire('x', new ComponentAttributeBag));
    $this->assertSame('Copy', TALLKit::stringValue('Copy', 'Default'));
    $this->assertSame('Default', TALLKit::stringValue(true, 'Default'));
    $this->assertSame(TALLKit::solidBackground('red', interactive: true), TALLKit::interactiveBackground('red'));
    $this->assertSame('tallkit-color-red text-(--tallkit-solid)', TALLKit::textStrong('red'));
    $this->assertNull(TALLKit::textStrong('nope'));
    $this->assertStringContainsString('gap-x-', TALLKit::gapInline('md'));
});

test('the v1.3 stepper calls without a scope use the nearest stepper', function () {
    $view = app('view');
    $view->startComponent('tallkit::stepper.stepper', ['tallkitStepper' => 3]);

    try {
        $this->assertSame(1, TALLKit::advanceStepperPosition());
        TALLKit::recordStepperStatus(position: 1, status: 'active', label: 'A');
        $this->assertSame(['stepper-step|3' => 1, 'stepper-status|3' => ['active' => 1, 'pending' => null, 'labels' => [1 => 'A']]], app('tallkit')->state('component-state')->getArrayCopy());
        $this->assertSame(1, TALLKit::resetStepperPosition());
        $this->assertSame(['active' => 1, 'pending' => null, 'labels' => [1 => 'A']], TALLKit::pullStepperStatus());
    } finally {
        ob_end_clean();
        $view->flushState();
    }
});

test('the v1.3 field group call without a scope pulls the nearest group errors', function () {
    $view = app('view');
    $view->startComponent('tallkit::field.group', ['tallkitFieldGroup' => 4]);
    app('tallkit')->state('component-state')['field-group-errors|4'] = [['id' => 'a']];

    try {
        $this->assertSame([['id' => 'a']], TALLKit::pullFieldGroupErrors());
        $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
    } finally {
        ob_end_clean();
        $view->flushState();
    }
});

test('a null exact or query on the current href check is the default', function () {
    app()->instance('request', Request::create('/users/5?tab=a'));

    $this->assertTrue(TALLKit::isCurrentHref('/users', null, null));
    $this->assertFalse(TALLKit::isCurrentHref('/users?tab=b', null, null));
    $this->assertTrue(TALLKit::isCurrentHref('/users?tab=b', null, false));
});

test('the v1.3 dataKey bag macro calls withDataKey', function () {
    $bag = new ComponentAttributeBag(['id' => 'a']);

    $this->assertEquals(['id' => 'a', 'data-tallkit-size' => 'sm'], $bag->dataKey('size', 'sm')->getAttributes());
});
