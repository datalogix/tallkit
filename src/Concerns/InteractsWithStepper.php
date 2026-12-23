<?php

namespace TALLKit\Concerns;

trait InteractsWithStepper
{
    public function stepperData(): array
    {
        return $this->scopeData('tallkitStepper', ['current', 'items', 'size', 'vertical']);
    }

    public function advanceStepperPosition(?int $scope): int
    {
        $counts = $this->state('component-state');
        $key = 'stepper-step|'.$scope;

        return $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    public function resetStepperPosition(?int $scope): int
    {
        $counts = $this->state('component-state');
        $key = 'stepper-step|'.$scope;
        $count = $counts[$key] ?? 0;
        unset($counts[$key]);

        return $count;
    }

    public function recordStepperStatus(?int $scope, int $position, ?string $status, mixed $label): void
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.$scope;
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        $record['labels'][$position] = $this->stringValue($label);

        if ($status === 'active' || $status === 'pending') {
            $record[$status] ??= $position;
        }

        $counts[$key] = $record;
    }

    public function pullStepperStatus(?int $scope): array
    {
        $counts = $this->state('component-state');
        $key = 'stepper-status|'.$scope;
        $record = $counts[$key] ?? ['active' => null, 'pending' => null, 'labels' => []];
        unset($counts[$key]);

        return $record;
    }
}
