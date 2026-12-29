<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;
use TALLKit\View\Compilers\PropsCompiler;

trait InteractsWithScope
{
    // The component slots open at this point of the render (ComponentTagCompiler), on Blade and on Blaze alike.
    public static int $slotDepth = 0;

    // A new id for each stepper or field group of the request: what one that failed to render left in the state
    // (its steps, its children's errors) is never read by the next.
    public function nextScope(string $scope): int
    {
        $ids = $this->state('scope-ids');

        return $ids[$scope] = ($ids[$scope] ?? 0) + 1;
    }

    public function awareDefaults(string $component, array $keys, mixed $attributes = null): mixed
    {
        if ($attributes !== null && ! $attributes instanceof ComponentAttributeBag) {
            return $attributes;
        }

        $attributes ??= new ComponentAttributeBag;
        $defaults = PropsCompiler::defaults($component);
        $missing = [];

        foreach ($keys as $key) {
            if (! $attributes->has($key)) {
                $missing[$key] = $defaults[$key] ?? null;
            }
        }

        return $missing ? new ($attributes::class)($attributes->getAttributes() + $missing) : $attributes;
    }

    public function scopeData(string $scope, array $keys = []): array
    {
        // Read for every named field: the engines are looked up once per request.
        $readers = app('tallkit.state')['scope-readers'] ??= array_values(array_filter([
            app()->bound('blaze.runtime') ? app('blaze.runtime')->getConsumableData(...) : null,
            app('view')->getConsumableComponentData(...),
        ]));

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
