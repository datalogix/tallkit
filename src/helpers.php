<?php

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

if (! function_exists('route_detect')) {
    function route_detect(array|string|null $routes, $parameters = null, ?string $default = '/'): ?string
    {
        return TALLKit::routeDetect($routes, $parameters, $default);
    }
}

if (! function_exists('has_content')) {
    function has_content(mixed ...$values): bool
    {
        foreach ($values as $value) {
            if (TALLKit::hasContent($value)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('string_value')) {
    function string_value(mixed $value, mixed $default = null): mixed
    {
        return is_string($value) && $value !== '' ? $value : $default;
    }
}

if (! function_exists('make_model')) {
    function make_model(string $class)
    {
        if (class_exists($class)) {
            return app($class);
        }

        try {
            return app(app()->getNamespace().'Models\\'.Str::studly($class));
        } catch (BindingResolutionException|RuntimeException) {
        }

        return null;
    }
}

if (! function_exists('in_livewire')) {
    function in_livewire(): bool
    {
        return TALLKit::isRenderingLivewire();
    }
}

if (! function_exists('unless_livewire')) {
    /**
     * Drops the value inside Livewire, where wire:model fills the field. With $attributes, only
     * a field bound by wire:model (explicit, or the automatic $wireModel) loses it.
     */
    function unless_livewire(mixed $value, ?ComponentAttributeBag $attributes = null, mixed $wireModel = null): mixed
    {
        if (! in_livewire()) {
            return $value;
        }

        if ($attributes === null) {
            return null;
        }

        return $wireModel || $attributes->whereStartsWith('wire:model')->isNotEmpty() ? null : $value;
    }
}

if (! function_exists('toast')) {
    function toast(...$args): ?object
    {
        return TALLKit::toast(...$args);
    }
}

if (! function_exists('alert')) {
    function alert(...$args): ?object
    {
        return TALLKit::alert(...$args);
    }
}
