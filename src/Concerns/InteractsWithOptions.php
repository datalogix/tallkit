<?php

namespace TALLKit\Concerns;

use BackedEnum;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\View\ComponentAttributeBag;
use UnitEnum;

trait InteractsWithOptions
{
    /**
     * Internal: pulls options and the option-* mappings from the bag and gives the value => label list (a group label
     * => such a list for a group) a select, radio group or listbox renders. Options may be an enum class, a model class
     * (queried), a query, a collection, a model, a list or a keyed array; a list of scalars uses each value as its key,
     * and a keyed array without mappings is a set of groups.
     */
    public function parseOptions(ComponentAttributeBag $attributes): array
    {
        $options = $attributes->pull('options');
        $optionValue = $attributes->pull('option-value');
        $optionLabel = $attributes->pull('option-label');
        $optionGroupLabel = $attributes->pull('option-group-label');
        $optionGroupChildren = $attributes->pull('option-group-children');
        $optionGroupChildrenValue = $attributes->pull('option-group-children-value');
        $optionGroupChildrenLabel = $attributes->pull('option-group-children-label');

        if (is_string($options) && is_subclass_of($options, UnitEnum::class)) {
            return Arr::mapWithKeys($options::cases(), fn ($enum) => $this->enumOption($enum));
        }

        // Any other class name is text, never instantiated.
        if (is_string($options) && is_subclass_of($options, Model::class)) {
            $options = $options::query();
        }

        if (is_string($options)) {
            $options = $options === '' ? [] : [$options];
        }

        if ($options instanceof Model) {
            $options = [$options];
        }

        if ($options instanceof QueryBuilder) {
            $options = $options->get();
        }

        // Unwrapped, not toArray(): models keep their accessors.
        if ($options instanceof Enumerable) {
            $options = $options->all();
        }

        $useValueAsKey = is_array($options)
            && array_is_list($options)
            && collect($options)->every(fn ($value) => is_scalar($value));
        // As a key a float is cut to an int (0.5 and 0.25 both become 0): keep it as text.
        $keyOf = fn ($value) => is_float($value) ? (string) $value : (is_bool($value) ? (int) $value : $value);
        // Keyed arrays without mapping attributes are groups, even when an option has a key like `name` or `id`.
        $nativeGroups = is_array($options) && ! array_is_list($options) && ! $optionValue && ! $optionLabel && ! $optionGroupChildren;

        return collect($options)->mapWithKeys(function ($value, $key) use (
            $useValueAsKey,
            $keyOf,
            $nativeGroups,
            $optionValue,
            $optionLabel,
            $optionGroupLabel,
            $optionGroupChildren,
            $optionGroupChildrenValue,
            $optionGroupChildrenLabel,
        ) {
            if ($value instanceof UnitEnum) {
                return $this->enumOption($value);
            }

            if (is_scalar($value)) {
                return [$useValueAsKey ? $keyOf($value) : $key => $value];
            }

            $nativeGroup = $nativeGroups && is_array($value);

            if (! $nativeGroup) {
                $itemValue = $this->optionField($value, $optionValue, ['id', 'value'])
                    ?? ($value instanceof Model ? $value->getKey() : ($useValueAsKey ? $value : $key));
                $itemLabel = $this->optionField($value, $optionLabel, ['name', 'label', 'title', 'text'])
                    ?? $this->optionFallbackLabel($value);

                if (! $optionGroupChildren && ! is_array($itemLabel)) {
                    return [$itemValue => $itemLabel];
                }
            }

            $groupLabel = $nativeGroup ? $key : data_get($value, $optionGroupLabel ?? $optionLabel ?? 'name', $key);
            $groupChildren = collect($nativeGroup ? $value : data_get($value, $optionGroupChildren));

            if ($groupChildren->isEmpty()) {
                return [];
            }

            $childrenUseValueAsKey = array_is_list($groupChildren->all())
                && $groupChildren->every(fn ($value) => is_scalar($value));

            return [
                $groupLabel => $groupChildren->mapWithKeys(function ($value, $key) use (
                    $childrenUseValueAsKey,
                    $keyOf,
                    $optionGroupChildrenValue,
                    $optionGroupChildrenLabel,
                    $optionValue,
                    $optionLabel,
                ) {
                    $itemValue = $this->optionField($value, $optionGroupChildrenValue ?? $optionValue, ['id', 'value'])
                        ?? ($value instanceof Model ? $value->getKey() : ($childrenUseValueAsKey ? $keyOf($value) : $key));
                    $itemLabel = $this->optionField($value, $optionGroupChildrenLabel ?? $optionLabel, ['name', 'label', 'title', 'text'])
                        ?? $this->optionFallbackLabel($value);

                    return [$itemValue => $itemLabel];
                })->toArray(),
            ];
        })->all();
    }

    protected function optionField(mixed $option, ?string $path, array $defaults): mixed
    {
        if ($path !== null) {
            return data_get($option, $path);
        }

        foreach ($defaults as $default) {
            if (($found = data_get($option, $default)) !== null) {
                return $found;
            }
        }

        return null;
    }

    protected function optionFallbackLabel(mixed $option): mixed
    {
        return $option instanceof Model ? $option->getKey() : $option;
    }

    /**
     * Internal: a selected value as the options key it: an enum's value (its name when not backed), each item of an
     * array or collection, anything else as is.
     */
    public function optionValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof Collection, is_array($value) => collect($value)->map(fn ($item) => $this->optionValue($item))->all(),
            default => $value,
        };
    }

    protected function enumOption(UnitEnum $enum): array
    {
        return [
            ($enum instanceof BackedEnum ? $enum->value : $enum->name) => $this->valueDisplay($enum)['label'],
        ];
    }

    /**
     * What a value shows of itself, for a badge of a status or a type: the label, color and icon an enum or any
     * object gives through its label(), color() and icon() methods (an enum without label() shows its name), or
     * a scalar as the label. A color or icon that is not a non-empty string counts as none.
     *
     * @return array{label: mixed, color: ?string, icon: ?string}
     */
    public function valueDisplay(mixed $value): array
    {
        $call = fn (string $method) => is_object($value) && method_exists($value, $method) ? $value->{$method}() : null;
        $string = fn (mixed $result) => is_string($result) && $result !== '' ? $result : null;

        return [
            'label' => $call('label') ?? match (true) {
                $value instanceof UnitEnum => $value->name,
                is_object($value) => null,
                default => $value,
            },
            'color' => $string($call('color')),
            'icon' => $string($call('icon')),
        ];
    }
}
