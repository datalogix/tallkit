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

    public function errorKey(string $name): string
    {
        if (isset(static::$errorKeys[$name])) {
            return static::$errorKeys[$name];
        }

        if (count(static::$errorKeys) >= 1000) {
            static::$errorKeys = [];
        }

        return static::$errorKeys[$name] = Str::replace(
            ['[', ']'],
            ['.', ''],
            Str::replace('[]', '[*]', Str::beforeLast(Str::finish($name, '[]'), '[]')),
        );
    }

    public function hasError(string $name, ?string $bag = null): bool
    {
        $key = $this->errorKey($name);
        $errorBag = $this->errorBag($bag);

        return $errorBag->has($key) || $errorBag->has($key.'.*');
    }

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
