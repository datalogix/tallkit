<?php

namespace TALLKit\Concerns;

trait InteractsWithStepper
{
    /**
     * What a hand-written step reads from its stepper: the stepper's scope (null outside one), its current and items, and
     * the size and vertical it inherits (also from an outer stepper, as @aware gives them).
     */
    public function stepperData(): array
    {
        return $this->scopeData('tallkitStepper', ['current', 'items', 'size', 'vertical']);
    }

    /**
     * Counts the hand-written steps of a stepper: the position of the step rendering now.
     */
    public function advanceStepperPosition(?int $scope): int
    {
        $counts = $this->state('component-state');
        $key = 'stepper-step|'.$scope;

        return $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    /**
     * How many hand-written steps a stepper had, and forgets the count. Runs in stepper.blade, after its slot.
     */
    public function resetStepperPosition(?int $scope): int
    {
        $counts = $this->state('component-state');
        $key = 'stepper-step|'.$scope;
        $count = $counts[$key] ?? 0;
        unset($counts[$key]);

        return $count;
    }

    /**
     * Records the state of a step written by hand, for the compact line of its stepper: the first active step, the
     * first pending one, and the label of each (string labels only).
     */
    public function recordStepperStatus(?int $scope, int $position, ?string $status, mixed $label): void
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.$scope;
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        $record['labels'][$position] = is_string($label) && filled($label) ? $label : null;

        if ($status === 'active' || $status === 'pending') {
            $record[$status] ??= $position;
        }

        $counts[$key] = $record;
    }

    /**
     * What recordStepperStatus() kept for a stepper, and forgets it. Runs in stepper.blade, after its slot.
     */
    public function pullStepperStatus(?int $scope): array
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.$scope;
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        unset($counts[$key]);

        return $record;
    }
}
