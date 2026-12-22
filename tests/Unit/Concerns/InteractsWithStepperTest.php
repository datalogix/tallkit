<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use TALLKit\Facades\TALLKit;

function statuses(string $html): array
{
    preg_match_all('/data-status="([a-z]+)"/', $html, $matches);

    return $matches[1];
}

test('next position outside a stepper counts on its own key', function () {
    $this->assertSame(1, TALLKit::advanceStepperPosition());
    $this->assertSame(2, TALLKit::advanceStepperPosition());
    $this->assertSame(2, app('tallkit')->state('component-state')['stepper-step|']);
});

test('next position is keyed by the stepper position in the component stack', function () {
    $view = app('view');
    $view->startComponent('outer');
    $view->startComponent('tallkit::stepper.stepper');
    $view->startComponent('step');

    try {
        $this->assertSame(1, TALLKit::advanceStepperPosition());
        $this->assertSame(2, TALLKit::advanceStepperPosition());
        $this->assertSame(2, app('tallkit')->state('component-state')['stepper-step|1']);
    } finally {
        ob_end_clean();
        ob_end_clean();
        ob_end_clean();
        $view->flushState();
    }

    app('view')->startComponent('outer');

    try {
        $this->assertSame(2, TALLKit::resetStepperPosition());
    } finally {
        ob_end_clean();
        $view->flushState();
    }

    $this->assertFalse(isset(app('tallkit')->state('component-state')['stepper-step|1']));
});

test('reset only clears the current level', function () {
    app('tallkit')->state('component-state')['stepper-step|0'] = 3;
    app('tallkit')->state('component-state')['stepper-step|1'] = 2;

    $this->assertSame(3, TALLKit::resetStepperPosition());
    $this->assertSame(0, TALLKit::resetStepperPosition());
    $this->assertSame(['stepper-step|1' => 2], app('tallkit')->state('component-state')->getArrayCopy());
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

test('stepper data comes from the nearest stepper in the component stack', function () {
    $view = app('view');
    $view->startComponent('tallkit::stepper.stepper', ['current' => 3]);
    $view->startComponent('tallkit::stepper.stepper', ['items' => ['X']]);
    $view->startComponent('step');

    try {
        $this->assertSame(['items' => ['X']], TALLKit::stepperData());
    } finally {
        ob_end_clean();
        ob_end_clean();
        ob_end_clean();
        $view->flushState();
    }

    $this->assertSame([], TALLKit::stepperData());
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
    $view = app('view');
    $view->startComponent('tallkit::stepper.stepper');
    $view->startComponent('step');

    try {
        TALLKit::recordStepperStatus(position: 1, status: 'completed', label: 'A');
        TALLKit::recordStepperStatus(position: 2, status: 'pending', label: 'B');
        TALLKit::recordStepperStatus(position: 3, status: 'active', label: new HtmlString('<b>C</b>'));
        TALLKit::recordStepperStatus(position: 4, status: 'pending', label: '');
        TALLKit::recordStepperStatus(position: 5, status: 'active', label: 'E');
    } finally {
        ob_end_clean();
        ob_end_clean();
        $view->flushState();
    }

    // The stepper reads them after its own pop, with the stack back to its index.

    $this->assertSame(
        ['active' => 3, 'pending' => 2, 'labels' => [1 => 'A', 2 => 'B', 3 => null, 4 => null, 5 => 'E']],
        TALLKit::pullStepperStatus(),
    );
    $this->assertSame(['active' => null, 'pending' => null, 'labels' => []], TALLKit::pullStepperStatus());
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});
