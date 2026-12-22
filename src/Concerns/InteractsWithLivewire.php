<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFormObjects\Form;
use Livewire\Features\SupportQueryString\BaseUrl;
use Livewire\Livewire;
use Livewire\Mechanisms\ExtendBlade\ExtendBlade;

trait InteractsWithLivewire
{
    protected static ?bool $livewireInstalled = null;

    /**
     * Internal: whether Livewire is installed, checked once per process (kept across Octane requests).
     */
    public function isLivewireInstalled(): bool
    {
        return static::$livewireInstalled ??= class_exists(Livewire::class);
    }

    /**
     * Internal: whether a Livewire component's view is rendering now; false on a plain Blade page, also inside a
     * Livewire request.
     */
    public function inLivewire(): bool
    {
        return $this->isLivewireInstalled() && ExtendBlade::isRenderingLivewireComponent();
    }

    /**
     * Drops the value inside Livewire, where wire:model fills the field. With $attributes, only
     * a field bound by wire:model (explicit, or the automatic $wireModel) loses it.
     */
    public function unlessLivewire(mixed $value, ?ComponentAttributeBag $attributes = null, mixed $wireModel = null): mixed
    {
        if (! $this->inLivewire()) {
            return $value;
        }

        if ($attributes === null) {
            return null;
        }

        return $wireModel || $attributes->whereStartsWith('wire:model')->isNotEmpty() ? null : $value;
    }

    /**
     * Internal: the Livewire component rendering or running an action now, null outside one or without Livewire.
     */
    public function livewireComponent(): ?Component
    {
        return $this->isLivewireInstalled() ? (app('livewire')->current() ?: null) : null;
    }

    protected function isLivewireRequest(): bool
    {
        return $this->isLivewireInstalled() && app('livewire')->isLivewireRequest();
    }

    protected function livewireUrlProperties(Component $component): array
    {
        $properties = [];
        $targets = [$component];

        for ($i = 0; $i < count($targets); $i++) {
            foreach ((new \ReflectionObject($targets[$i]))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                if ($i === 0 && $property->isInitialized($component) && $property->getValue($component) instanceof Form) {
                    $targets[] = $property->getValue($component);

                    continue;
                }

                $url = $property->getAttributes(BaseUrl::class, \ReflectionAttribute::IS_INSTANCEOF)[0] ?? null;

                if ($url) {
                    $url = $url->newInstance();
                    $properties[$url->as ?? $property->getName()] = [$targets[$i], $property, $url];
                }
            }
        }

        return $properties;
    }

    /**
     * Internal: whether a Livewire component rendered in this request, for the 'auto' asset injection.
     */
    public function hasRenderedLivewireComponent(): bool
    {
        return $this->isLivewireInstalled() && Livewire::componentHasBeenRendered();
    }

    /**
     * Internal: the property a wire:model.live in the bag binds, null for a deferred wire:model, none, or without
     * Livewire.
     */
    public function livewireLiveModel(ComponentAttributeBag $attributes): ?string
    {
        if (! $this->isLivewireInstalled()) {
            return null;
        }

        $directive = $attributes->wire('model');

        return $directive->directive && $directive->hasModifier('live') ? $directive->value() : null;
    }

    /**
     * Internal: whether the property at $name (a dot path: form.date) of the current Livewire component is typed as
     * $class or a subclass, a union type included. False outside a component, or when the parent on the path is not an
     * object or lacks the property.
     */
    public function isLivewirePropertyOfType(string $name, string $class): bool
    {
        $component = $this->livewireComponent();
        $parent = str_contains($name, '.') ? data_get($component, Str::beforeLast($name, '.')) : $component;
        $property = Str::afterLast($name, '.');

        if (! is_object($parent) || ! property_exists($parent, $property)) {
            return false;
        }

        $type = (new \ReflectionProperty($parent, $property))->getType();
        $types = $type instanceof \ReflectionUnionType ? $type->getTypes() : array_filter([$type]);

        foreach ($types as $type) {
            if ($type instanceof \ReflectionNamedType && is_a($type->getName(), $class, true)) {
                return true;
            }
        }

        return false;
    }

    protected function isLivewirePropertyBindable(string $name): bool
    {
        $target = $this->livewireComponent();

        if (! $target) {
            return false;
        }

        // Past the component or a Form any key is accepted: an array, a model or an unset value can't be checked.
        foreach (explode('.', $name) as $segment) {
            if (! $target instanceof Component && ! $target instanceof Form) {
                return true;
            }

            if (! property_exists($target, $segment)) {
                return false;
            }

            $reflection = new \ReflectionProperty($target, $segment);

            if (! $reflection->isPublic() || $reflection->getAttributes(Locked::class) !== []) {
                return false;
            }

            $target = $reflection->isInitialized($target) ? $reflection->getValue($target) : null;
        }

        return true;
    }
}
