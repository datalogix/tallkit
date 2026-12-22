<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentSlot;

trait InteractsWithErrorBags
{
    // Error keys by field name: pure, and asked several times per field.
    protected static array $errorKeys = [];

    /**
     * Internal: the bag of validation errors fields read: $bag, else the errorBag of the tk:form around (read from
     * Blaze's data stack, then Blade's), else "default". An empty bag when there are no errors.
     */
    public function errorBag(?string $bag = null): MessageBag
    {
        $errors = app('view')->shared('errors') ?? session('errors') ?? new ViewErrorBag;

        return $errors->getBag($this->errorBagName($bag) ?? 'default');
    }

    protected function errorBagName(?string $bag = null): ?string
    {
        // A component compiled by Blaze passes its data on Blaze's stack, not Blade's.
        return $bag ?: ((app()->bound('blaze.runtime') ? app('blaze.runtime')->getConsumableData('errorBag') : null)
            ?: app('view')->getConsumableComponentData('errorBag') ?: null);
    }

    /**
     * Internal: a field name as the dotted key its errors and old input are under: items[0][name] => items.0.name,
     * items[][name] => items.*.name, files[] => files.
     */
    public function errorKey(string $name): string
    {
        return static::$errorKeys[$name] ??= Str::replace(
            ['[', ']'],
            ['.', ''],
            Str::replace('[]', '[*]', Str::beforeLast(Str::finish($name, '[]'), '[]')),
        );
    }

    /**
     * Internal: whether the field $name (in any of its notations) has an error, its own or one of its items' ($key.*).
     */
    public function hasError(string $name, ?string $bag = null): bool
    {
        $key = $this->errorKey($name);
        $errorBag = $this->errorBag($bag);

        return $errorBag->has($key) || $errorBag->has($key.'.*');
    }

    /**
     * Internal: the first error of the field $name, or of its items when it has none of its own; without a name, $slot
     * as given. Null or "" when there is none.
     */
    public function errorMessage(
        ?string $name = null,
        ?ComponentSlot $slot = null,
        ?string $bag = null,
    ): string|ComponentSlot|null {
        $errorBag = $this->errorBag($bag);
        $key = $name ? $this->errorKey($name) : null;
        $message = $key ? $errorBag->first($key) : $slot;

        if ($key && $message === '') {
            $message = $errorBag->first($key.'.*');
        }

        return $message;
    }
}
