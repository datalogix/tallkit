<?php

namespace TALLKit\Concerns;

trait InteractsWithStepper
{
    public function stepperData(): array
    {
        return $this->scopeData('tallkitStepper', ['current', 'items', 'size', 'vertical']);
    }

    // Without a scope (a view of v1.3 or earlier), the nearest stepper's, which is what the views pass.
    public function advanceStepperPosition(?int $scope = null): int
    {
        $scope ??= $this->stepperScope();

        return $this->updateScopeState('stepper-step', $scope, 0, fn (int $count) => $count + 1);
    }

    public function pullStepperPosition(?int $scope = null): int
    {
        $scope ??= $this->stepperScope();

        return $this->pullScopeState('stepper-step', $scope, 0);
    }

    public function recordStepperStatus(?int $scope = null, int $position = 0, ?string $status = null, mixed $label = null): void
    {
        $scope ??= $this->stepperScope();
        $this->updateScopeState('stepper-status', $scope, $this->emptyStepperStatus(), function (array $record) use ($position, $status, $label) {
            $record['labels'][$position] = $this->stringOr($label);

            if ($status === 'active' || $status === 'pending') {
                $record[$status] ??= $position;
            }

            return $record;
        });
    }

    public function pullStepperStatus(?int $scope = null): array
    {
        $scope ??= $this->stepperScope();

        return $this->pullScopeState('stepper-status', $scope, $this->emptyStepperStatus());
    }

    private function stepperScope(): ?int
    {
        return $this->scopeData('tallkitStepper')['scope'];
    }

    private function emptyStepperStatus(): array
    {
        return ['active' => null, 'pending' => null, 'labels' => []];
    }
}
