<?php

namespace TALLKit\Concerns;

trait InteractsWithScope
{
    // The component slots open at this point of the render (ComponentTagCompiler), on Blade and on Blaze alike.
    public static int $slotDepth = 0;

    public function nextScope(string $scope): int
    {
        return ($this->scopeData($scope)['scope'] ?? 0) + 1;
    }

    public function scopeData(string $scope, array $keys = []): array
    {
        $readers = array_filter([
            app()->bound('blaze.runtime') ? app('blaze.runtime')->getConsumableData(...) : null,
            app('view')->getConsumableComponentData(...),
        ]);

        foreach ($readers as $read) {
            if (($id = $read($scope)) !== null) {
                return ['scope' => (int) $id] + array_combine($keys, array_map($read, $keys));
            }
        }

        $values = [];

        foreach ($keys as $key) {
            foreach ($readers as $read) {
                $values[$key] ??= $read($key);
            }
        }

        return ['scope' => null] + $values;
    }

    private function updateScopeState(string $kind, ?int $scope, mixed $default, \Closure $update): mixed
    {
        $state = $this->state('component-state');

        return $state[$kind.'|'.$scope] = $update($state[$kind.'|'.$scope] ?? $default);
    }

    private function pullScopeState(string $kind, ?int $scope, mixed $default): mixed
    {
        $state = $this->state('component-state');
        $value = $state[$kind.'|'.$scope] ?? $default;
        unset($state[$kind.'|'.$scope]);

        return $value;
    }
}
