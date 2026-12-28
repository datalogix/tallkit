<?php

namespace TALLKit\Concerns;

trait InteractsWithScope
{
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

    public function hideScope(string $scope, bool $hide = true): void
    {
        $key = 'hidden|'.$scope.'|'.$this->scopeData($scope)['scope'];
        $state = $this->state('component-state');
        $count = ($state[$key] ?? 0) + ($hide ? 1 : -1);

        if ($count > 0) {
            $state[$key] = $count;
        } else {
            unset($state[$key]);
        }
    }

    private function scopeHidden(string $scope, ?int $id): bool
    {
        return isset($this->state('component-state')['hidden|'.$scope.'|'.$id]);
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
