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
        return $this->updateScopeState('stepper-step', $scope, 0, fn (int $count) => $count + 1);
    }

    public function resetStepperPosition(?int $scope): int
    {
        return $this->pullScopeState('stepper-step', $scope, 0);
    }

    public function recordStepperStatus(?int $scope, int $position, ?string $status, mixed $label): void
    {
        $this->updateScopeState('stepper-status', $scope, $this->emptyStepperStatus(), function (array $record) use ($position, $status, $label) {
            $record['labels'][$position] = $this->stringValue($label);

            if ($status === 'active' || $status === 'pending') {
                $record[$status] ??= $position;
            }

            return $record;
        });
    }

    public function pullStepperStatus(?int $scope): array
    {
        return $this->pullScopeState('stepper-status', $scope, $this->emptyStepperStatus());
    }

    private function emptyStepperStatus(): array
    {
        return ['active' => null, 'pending' => null, 'labels' => []];
    }
}
