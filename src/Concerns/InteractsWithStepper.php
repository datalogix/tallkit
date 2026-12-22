<?php

namespace TALLKit\Concerns;

use Illuminate\View\Factory;

trait InteractsWithStepper
{
    public function advanceStepperPosition(): int
    {
        $counts = $this->state('component-state');
        $key = 'stepper-step|'.$this->stepperStackIndex();

        return $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    public function stepperData(): array
    {
        static $data;

        $data ??= new \ReflectionProperty(Factory::class, 'componentData');

        return $data->getValue(app('view'))[$this->stepperStackIndex()] ?? [];
    }

    public function resetStepperPosition(): int
    {
        $counts = $this->state('component-state');
        // Runs in stepper.blade after its own pop: count() equals the stepper's index seen by its steps.
        $key = 'stepper-step|'.count($this->viewComponentStack());
        $count = $counts[$key] ?? 0;
        unset($counts[$key]);

        return $count;
    }

    /**
     * Records the state of a step written by hand, for the compact line of its stepper: the first active step, the
     * first pending one, and the label of each (string labels only).
     */
    public function recordStepperStatus(int $position, ?string $status, mixed $label): void
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.$this->stepperStackIndex();
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        $record['labels'][$position] = is_string($label) && filled($label) ? $label : null;

        if ($status === 'active' || $status === 'pending') {
            $record[$status] ??= $position;
        }

        $counts[$key] = $record;
    }

    /**
     * What recordStepperStatus() kept for the stepper rendering now, and forgets it. Runs in stepper.blade after its own pop.
     */
    public function pullStepperStatus(): array
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.count($this->viewComponentStack());
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        unset($counts[$key]);

        return $record;
    }

    protected function stepperStackIndex(): ?int
    {
        return array_key_last(array_filter($this->viewComponentStack(), fn ($view) => is_string($view) && str_ends_with($view, '::stepper.stepper')));
    }

    protected function viewComponentStack(): array
    {
        static $stack;

        $stack ??= new \ReflectionProperty(Factory::class, 'componentStack');

        return $stack->getValue(app('view'));
    }
}
