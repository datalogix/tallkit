<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

function statuses(string $html): array
{
    preg_match_all('/data-status="([a-z]+)"/', $html, $matches);

    return $matches[1];
}

test('positions are counted per stepper scope, and reset forgets only that scope', function () {
    $this->assertSame(1, TALLKit::advanceStepperPosition(null));
    $this->assertSame(2, TALLKit::advanceStepperPosition(null));
    $this->assertSame(1, TALLKit::advanceStepperPosition(7));
    $this->assertSame(['stepper-step|' => 2, 'stepper-step|7' => 1], app('tallkit')->state('component-state')->getArrayCopy());

    $this->assertSame(1, TALLKit::pullStepperPosition(7));
    $this->assertSame(0, TALLKit::pullStepperPosition(7));
    $this->assertSame(['stepper-step|' => 2], app('tallkit')->state('component-state')->getArrayCopy());
});

test('every stepper and field group gets a new scope id, each kind its own count', function () {
    $this->assertSame(1, TALLKit::nextScope('tallkitStepper'));
    $this->assertSame(2, TALLKit::nextScope('tallkitStepper'));
    $this->assertSame(1, TALLKit::nextScope('tallkitFieldGroup'));
});

test('steppers that follow each other, nested or not, each count their own steps', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:stepper current="2"><tk:stepper.step label="A" /><tk:stepper.step label="B" /></tk:stepper>
        <tk:stepper current="1">
            <tk:stepper.step label="C">
                <tk:stepper current="1"><tk:stepper.step label="X" /></tk:stepper>
                <tk:stepper current="2"><tk:stepper.step label="Y" /><tk:stepper.step label="Z" /></tk:stepper>
            </tk:stepper.step>
            <tk:stepper.step label="D" />
        </tk:stepper>
        BLADE);

    $this->assertSame(['completed', 'active', 'active', 'active', 'completed', 'active', 'pending'], statuses($html));
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('steps without index get status from their position', function () {
    $template = '<tk:stepper current="2"><tk:stepper.step label="A"/><tk:stepper.step label="B"/><tk:stepper.step label="C"/></tk:stepper>';

    $this->assertSame(['completed', 'active', 'pending'], statuses(Blade::render($template)));
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
    $this->assertSame(
        ['completed', 'active', 'pending', 'completed', 'active', 'pending'],
        statuses(Blade::render($template.$template)),
    );
});

test('nested steppers count separately', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:stepper current="1">
            <tk:stepper.step label="A"/>
            <tk:stepper current="2">
                <tk:stepper.step label="X"/>
                <tk:stepper.step label="Y"/>
            </tk:stepper>
            <tk:stepper.step label="B"/>
        </tk:stepper>
    BLADE);

    $this->assertSame(['active', 'completed', 'active', 'pending'], statuses($html));
});

test('stepper data comes from the nearest stepper', function () {
    $view = app('view');
    $view->startComponent('tallkit::stepper.stepper', ['tallkitStepper' => 1, 'current' => 3, 'size' => 'lg']);
    $view->startComponent('tallkit::stepper.stepper', ['tallkitStepper' => 2, 'current' => null, 'items' => ['X']]);
    $view->startComponent('step');

    try {
        $this->assertSame(['scope' => 2, 'current' => null, 'items' => ['X'], 'size' => 'lg', 'vertical' => null], TALLKit::stepperData());
    } finally {
        ob_end_clean();
        ob_end_clean();
        ob_end_clean();
        $view->flushState();
    }

    $this->assertSame(['scope' => null, 'current' => null, 'items' => null, 'size' => null, 'vertical' => null], TALLKit::stepperData());
});

test('outside a stepper, a step still reads its size as @aware would', function () {
    $view = app('view');
    $view->startComponent('card', ['size' => 'sm']);

    try {
        $this->assertSame(['scope' => null, 'current' => null, 'items' => null, 'size' => 'sm', 'vertical' => null], TALLKit::stepperData());
    } finally {
        ob_end_clean();
        $view->flushState();
    }
});

test('inner stepper keeps its own current and items', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:stepper current="3" :items="[['label' => 'A'], ['label' => 'B']]">
            <tk:stepper.step label="C">
                <tk:stepper current="1">
                    <tk:stepper.step label="X"/>
                    <tk:stepper.step label="Y"/>
                </tk:stepper>
            </tk:stepper.step>
        </tk:stepper>
    BLADE);

    $this->assertSame(['completed', 'completed', 'active', 'active', 'pending'], statuses($html));
});

test('inner stepper without current leaves its steps pending', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:stepper current="2">
            <tk:stepper.step label="A"/>
            <tk:stepper.step label="B">
                <tk:stepper>
                    <tk:stepper.step label="X"/>
                    <tk:stepper.step label="Y"/>
                </tk:stepper>
            </tk:stepper.step>
        </tk:stepper>
    BLADE);

    $this->assertSame(['completed', 'active', 'pending', 'pending'], statuses($html));
});

test('steps written by hand record the first active and pending positions and their labels for the stepper', function () {
    TALLKit::recordStepperStatus(scope: 4, position: 1, status: 'completed', label: 'A');
    TALLKit::recordStepperStatus(scope: 4, position: 2, status: 'pending', label: 'B');
    TALLKit::recordStepperStatus(scope: 4, position: 3, status: 'active', label: new HtmlString('<b>C</b>'));
    TALLKit::recordStepperStatus(scope: 4, position: 4, status: 'pending', label: '');
    TALLKit::recordStepperStatus(scope: 4, position: 5, status: 'active', label: 'E');
    TALLKit::recordStepperStatus(scope: 5, position: 1, status: 'active', label: 'Z');

    $this->assertSame(
        ['active' => 3, 'pending' => 2, 'labels' => [1 => 'A', 2 => 'B', 3 => null, 4 => null, 5 => 'E']],
        TALLKit::pullStepperStatus(4),
    );
    $this->assertSame(['active' => null, 'pending' => null, 'labels' => []], TALLKit::pullStepperStatus(4));
    $this->assertSame(['active' => 1, 'pending' => null, 'labels' => [1 => 'Z']], TALLKit::pullStepperStatus(5));
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('aware defaults fill the keys a bag lacks with the configured defaults', function () {
    config(['tallkit.defaults' => ['nav' => ['color' => 'red']]]);

    $bag = new ComponentAttributeBag(['size' => 'lg']);

    $this->assertSame(['size' => 'lg', 'color' => 'red', 'list' => null], TALLKit::awareDefaults('nav', ['size', 'color', 'list'], $bag)->getAttributes());
    $this->assertSame($bag, TALLKit::awareDefaults('nav', ['size'], $bag));
    $this->assertSame(['color' => 'red'], TALLKit::awareDefaults('nav', ['color'])->getAttributes());
    $this->assertSame('x', TALLKit::awareDefaults('nav', ['color'], 'x'));
});

test('scope data resolves the engines it reads once per request', function () {
    $this->assertNull(TALLKit::scopeData('tallkitStepper')['scope']);

    app()->instance('blaze.runtime', new class
    {
        public function getConsumableData(string $key): mixed
        {
            return 7;
        }
    });

    $this->assertNull(TALLKit::scopeData('tallkitStepper')['scope']);

    app()->forgetScopedInstances();
    $this->assertSame(7, TALLKit::scopeData('tallkitStepper')['scope']);
});
