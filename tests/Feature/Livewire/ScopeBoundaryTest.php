<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

class ScopeBoundaryField extends Component
{
    public function mount()
    {
        $this->addError('code', 'Bad code');
    }

    public function render()
    {
        return '<div><tk:input name="code" id="code" :label="false" /></div>';
    }
}

class ScopeBoundarySteps extends Component
{
    public function render()
    {
        return '<div><tk:stepper.step label="X" /><tk:stepper.step label="Y" /></div>';
    }
}

class ScopeBoundaryGroup extends Component
{
    public function render()
    {
        return '<div><tk:field.group><livewire:scope-boundary-field /><tk:input name="code" id="outer" :label="false" /></tk:field.group></div>';
    }
}

beforeEach(function () {
    Livewire::component('scope-boundary-field', ScopeBoundaryField::class);
    Livewire::component('scope-boundary-steps', ScopeBoundarySteps::class);
});

test('a field in a livewire component inside a field group keeps its error', function () {
    $html = Blade::render('<tk:field.group><livewire:scope-boundary-field /><tk:button>Go</tk:button></tk:field.group>');

    $this->assertSame(1, substr_count($html, 'id="code-error"'));
    $this->assertMatchesRegularExpression('/id="code-error".*<\/button>/s', $html);
    $this->assertStringContainsString('aria-describedby="code-error"', $html);
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('a field group in a livewire component takes the errors of its own fields only', function () {
    $html = Livewire::test(ScopeBoundaryGroup::class)->html();

    // The child's field shows its own error; the parent's field has none in the parent's bag.
    $this->assertSame(1, substr_count($html, 'Bad code'));
    $this->assertStringNotContainsString('outer-error', $html);
});

test('steps in a livewire component inside a stepper are not counted by it', function () {
    $html = Blade::render('<tk:stepper current="2" compact><tk:stepper.step label="A" /><livewire:scope-boundary-steps /><tk:stepper.step label="B" /></tk:stepper>');

    preg_match_all('/data-status="([a-z]+)"/', $html, $statuses);

    // A and B are the outer stepper's 1 and 2; X and Y number on their own, without a current step.
    $this->assertStringContainsString('Step 2 of 2 · B', $html);
    expect($statuses[1])->toBe(['completed', 'pending', 'pending', 'active'])
        ->and(array_keys(app('tallkit')->state('component-state')->getArrayCopy()))->each->not->toEndWith('|1');
});
