<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\View\PropValues;

trait InteractsWithDebug
{
    public function isDebugging(): bool
    {
        $state = $this->state('debug');

        return $state['on'] ??= (bool) config('app.debug');
    }

    // Once per message and request: a component in a loop would log the same mistake on every row.
    public function debugWarning(string $message): void
    {
        $logged = $this->state('debug-warnings');

        if (! $this->isDebugging() || isset($logged[$message])) {
            return;
        }

        $logged[$message] = true;
        Log::warning('TALLKit: '.$message);
    }

    // A typo in variant, size or color falls back to the default look without a word: in debug, it is logged.
    public function checkPropValues(string $component, ComponentAttributeBag $attributes): void
    {
        foreach (['variant', 'size', 'color'] as $prop) {
            $value = $attributes->get($prop);

            if (! is_string($value) || $value === '' || ($known = $this->knownPropValues($component, $prop, $value)) === null) {
                continue;
            }

            $this->debugWarning("unknown {$prop} \"{$value}\" on <tk:{$component}>, which falls back to its default. Known values: ".implode(', ', $known).'.');
        }
    }

    protected function knownPropValues(string $component, string $prop, string $value): ?array
    {
        $known = match ($prop) {
            'variant' => PropValues::VARIANTS[$component] ?? null,
            'size' => in_array($component, PropValues::SIZED, true) && ! is_numeric($value) ? PropValues::SIZES : null,
            default => in_array($component, PropValues::COLORED, true) ? [...$this->colors(), 'accent', 'inverse', ...PropValues::COLOR_EXTRAS[$component] ?? []] : null,
        };

        if ($known === null || in_array($value, $known, true)) {
            return null;
        }

        return $prop === 'variant' && in_array($component, PropValues::COLOR_VARIANTS, true) && $this->isColor($value) ? null : $known;
    }
}
