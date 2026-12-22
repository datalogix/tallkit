<?php

namespace TALLKit\Concerns;

trait InteractsWithScope
{
    /**
     * The id of a component its children must find (a stepper, a field group): its depth among the open ones of its
     * kind. ComponentTagCompiler writes it on the tag, so it is in the component's data before its slot renders, on Blade
     * (which evaluates it twice: data and attributes) as on Blaze. Two that follow each other share it: each forgets what
     * its children kept for it before the next one starts.
     */
    public function nextScope(string $scope): int
    {
        return ($this->scopeData($scope)['scope'] ?? 0) + 1;
    }

    /**
     * The id of the nearest parent that holds $scope in its data (null outside one), and the given keys read as @aware
     * reads them: from the engine whose stack holds the scope (Blaze, then Blade), else from either.
     */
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
}
