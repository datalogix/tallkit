<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('step and tick data beat their prefix', function () {
    $stepper = Blade::render('<tk:stepper step:title="generic" :items="[[\'label\' => \'A\', \'title\' => \'specific\'], [\'label\' => \'B\']]" />');

    $this->assertStringContainsString('title="specific"', $stepper);
    $this->assertStringContainsString('title="generic"', $stepper);
});

test('steps written by hand come after the items', function () {
    $html = Blade::render('<tk:stepper current="2" :items="[[\'label\' => \'A\'], [\'label\' => \'B\'], [\'label\' => \'C\']]"><tk:stepper.step label="D" /></tk:stepper>');

    preg_match_all('/data-status="([a-z]+)"/', $html, $statuses);

    $this->assertSame(['completed', 'active', 'pending', 'pending'], $statuses[1]);
});

test('total counts the steps written by hand', function () {
    $html = Blade::render('<tk:stepper current="1" :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]"><tk:stepper.step label="C" /></tk:stepper>');

    preg_match_all('/Step \d+ of (\d+):/', $html, $totals);

    $this->assertSame(['3', '3'], $totals[1]);
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('each step is a list item and a link keeps its role', function () {
    $html = tags(Blade::render('<tk:stepper current="1"><tk:stepper.step label="A" href="/a" />Oct 12</tk:stepper>'));

    $this->assertMatchesRegularExpression('/<div role="listitem"\s*>/', $html);
    $this->assertMatchesRegularExpression('/<a(?![^>]*role=)[^>]*href="\/a"/', $html);
});

test('step state is text for screen readers and translated', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:stepper current="2" :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]" />');

    $this->assertStringContainsString('Etapa 1 de 2:', $html);
    $this->assertStringContainsString('(concluída)', $html);
    $this->assertStringContainsString('(atual)', $html);
    $this->assertStringNotContainsString('aria-label="Etapa', $html);
});

test('pending step by hand keeps its bullet', function () {
    $html = Blade::render('<tk:stepper current="1"><tk:stepper.step label="A" /><tk:stepper.step label="B" /></tk:stepper>');

    $this->assertStringContainsString('invisible', $html);
});

test('stepper line prefix reaches the steps of items', function () {
    $html = Blade::render('<tk:stepper :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]" line:class="line-x" />');

    $this->assertSame(2, substr_count($html, 'line-x'));
    $this->assertStringNotContainsString('line:class', $html);
});

test('compact stepper shows one line with the position and the current label in place of the steps', function () {
    $items = [['label' => 'Cart'], ['label' => 'Shipping'], ['label' => 'Payment']];
    $md = Blade::render('<tk:stepper :$items current="2" compact="md" class="row-x" compact:class="text-x" />', compact('items'));

    $this->assertMatchesRegularExpression('/<[^>]*data-tallkit-stepper-compact[^>]*>/', $md);
    $this->assertMatchesRegularExpression('/class="[^"]*font-medium md:hidden text-x"[^>]*data-tallkit-stepper-compact|data-tallkit-stepper-compact[^>]*class="[^"]*font-medium md:hidden text-x"/', $md);
    $this->assertMatchesRegularExpression('/Step 2 of 3\s*·\s*Shipping/', $md);
    $this->assertMatchesRegularExpression('/<div\s+class="[^"]*\bmax-md:hidden row-x"[^>]*role="list"/', $md);
    $this->assertStringNotContainsString('compact:class', $md);

    $always = Blade::render('<tk:stepper :$items current="9" compact />', compact('items'));
    $this->assertMatchesRegularExpression('/Step 3 of 3\s*·\s*Payment\s*\(completed\)/', $always);
    $this->assertMatchesRegularExpression('/<div\s+class="[^"]* hidden"[^>]*role="list"/', $always);

    $this->assertMatchesRegularExpression('/Step 1 of 3\s*·\s*Cart/', Blade::render('<tk:stepper :$items compact />', compact('items')));
    $this->assertStringNotContainsString('data-tallkit-stepper-compact', Blade::render('<tk:stepper :$items current="2" />', compact('items')));
});

test('compact stepper follows the status of the steps written by hand and names them', function () {
    $compact = fn (string $template, array $data = []) => preg_match_all('/data-tallkit-stepper-compact[^>]*>\s*(.*?)\s*</s', Blade::render($template, $data), $matches) ? $matches[1] : [];

    $this->assertSame(['Step 3 of 3 · Documents'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="pending" /><tk:stepper.step label="Documents" status="active" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2 · Address'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="pending" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2 · Address (completed)'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="completed" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 3 · B'], $compact('<tk:stepper compact current="2"><tk:stepper.step label="A" /><tk:stepper.step label="B" /><tk:stepper.step label="C" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2'], $compact('<tk:stepper compact current="2"><tk:stepper.step label="A" /><tk:stepper.step><x-slot:label><b>B</b></x-slot:label></tk:stepper.step></tk:stepper>'));

    $items = [['label' => 'Cart'], ['label' => 'Shipping']];
    $this->assertSame(['Step 3 of 3 · Review'], $compact('<tk:stepper compact current="3" :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 3 of 3 · Review'], $compact('<tk:stepper compact :$items><tk:stepper.step label="Review" status="active" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 1 of 3 · Cart'], $compact('<tk:stepper compact :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 3 of 3 · Review (completed)'], $compact('<tk:stepper compact current="4" :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 1 of 2 · A', 'Step 1 of 1 · X'], $compact('<tk:stepper compact current="1"><tk:stepper.step label="A" /><tk:stepper.step label="B"><tk:stepper compact><tk:stepper.step label="X" status="active" /></tk:stepper></tk:stepper.step></tk:stepper>'));
    $this->assertSame(['Step 1 of 0'], $compact('<tk:stepper compact />'));
});

test('hand-written steps take the size and vertical of their stepper, also from an outer one', function () {
    $inherited = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A" /><tk:stepper.step label="B" /></tk:stepper>');
    $written = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A" size="lg" vertical /><tk:stepper.step label="B" size="lg" vertical /></tk:stepper>');

    expect($inherited)->toBe($written);

    $nested = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A"><tk:stepper><tk:stepper.step label="X" /></tk:stepper></tk:stepper.step></tk:stepper>');
    $nestedWritten = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A"><tk:stepper><tk:stepper.step label="X" size="lg" vertical /></tk:stepper></tk:stepper.step></tk:stepper>');

    expect($nested)->toBe($nestedWritten);
});

test('an inner stepper without items numbers its steps from one, and the outer one keeps counting after it', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:stepper current="3" :items="[['label' => 'A'], ['label' => 'B']]">
            <tk:stepper.step label="C">
                <tk:stepper current="2">
                    <tk:stepper.step label="X" />
                    <tk:stepper.step label="Y" />
                    <tk:stepper.step label="Z" />
                </tk:stepper>
            </tk:stepper.step>
            <tk:stepper.step label="D" />
        </tk:stepper>
        BLADE);

    preg_match_all('/data-status="([a-z]+)"/', $html, $statuses);
    preg_match_all('/Step \d+ of (\d+):/', $html, $totals);

    // A, B (items), C (3: active), X, Y, Z (inner: 1, 2, 3 with current 2), D (4).
    expect($statuses[1])->toBe(['completed', 'completed', 'active', 'completed', 'active', 'pending', 'pending'])
        ->and($totals[1])->toBe(['4', '4'])
        ->and(app('tallkit')->state('component-state')->getArrayCopy())->toBe([]);
});

test('a stepper that failed to render leaves nothing to the next one', function () {
    rescue(fn () => Blade::render('<tk:stepper compact><tk:stepper.step label="A" /><tk:stepper.step label="B" />@php throw new \Exception("boom") @endphp</tk:stepper>'), report: false);

    $html = Blade::render('<tk:stepper compact><tk:stepper.step label="C" status="active" /></tk:stepper>');

    $this->assertStringContainsString('Step 1 of 1 · C', $html);
});
