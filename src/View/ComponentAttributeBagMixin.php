<?php

namespace TALLKit\View;

use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

/**
 * @mixin ComponentAttributeBag
 */
class ComponentAttributeBagMixin
{
    // Prop names in kebab-case, by name: withProps() runs on most renders over dozens of names.
    public static array $kebab = [];

    public function pull()
    {
        return function (string $key, $default = null) {
            $result = $this->get($key);

            $this->offsetUnset($key);

            return $result ?? ($default instanceof \Closure ? $default() : $default);
        };
    }

    public function classes()
    {
        return function (...$classes) {
            $attributes = clone $this;
            $attributes->offsetSet('class', ClassCache::merge(ClassBuilder::join($classes), (string) $this->get('class', '')));

            return $attributes;
        };
    }

    public function isEnabled()
    {
        return fn (string $key): bool => TALLKit::isAttributeEnabled($this->get($key));
    }

    public function translateAriaLabel()
    {
        return function () {
            $label = $this->get('aria-label');

            if (! \is_string($label) || $label === '') {
                return $this;
            }

            // A bag holds HTML: the translation key is the decoded text.
            $text = html_entity_decode($label, ENT_QUOTES | ENT_HTML5);
            $translated = TALLKit::translate($text);

            if ($translated === $text) {
                return $this;
            }

            $attributes = clone $this;
            $attributes->offsetSet('aria-label', e($translated));

            return $attributes;
        };
    }

    // The value at $key as plain text: a bag holds HTML, so a string is decoded before it is translated; a
    // TALLKit::translated() one is kept. $default, translated, when the value has no text.
    public function plainText()
    {
        return function (string $key, ?string $default = null) {
            $value = $this->get($key);

            return TALLKit::plainText(\is_string($value) ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5) : $value, $default);
        };
    }

    // Merges the label's translated text (or the default's) as aria-label, nothing when both are empty; an aria-label already in the bag wins, translated.
    public function ariaLabel()
    {
        return function (mixed $label, ?string $default = null) {
            $attributes = $this->translateAriaLabel();
            $text = TALLKit::plainText($label, $default);

            return $text === '' ? $attributes : $attributes->merge(['aria-label' => $text]);
        };
    }

    public function withProps()
    {
        return function (array $scope, array ...$sets) {
            $props = [];
            $except = [];

            foreach ($sets as $set) {
                foreach ($set as $name => $default) {
                    if (isset($props[$name])) {
                        continue;
                    }

                    $key = ComponentAttributeBagMixin::$kebab[$name] ??= Str::kebab($name);
                    // A bag holds HTML like Blade's attributes: view variables are escaped, PropsCompiler decodes them.
                    $value = \is_string($scope[$name] ?? null) ? e($scope[$name]) : $scope[$name] ?? $this->get($key);

                    if ($value !== null) {
                        $props[$name] = $value;
                        $except[] = $key;
                    }
                }
            }

            return $this->except($except)->merge($props, escape: false);
        };
    }

    public function withElementProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::elementProps(), ...$sets);
    }

    public function withFieldProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::fieldProps(), ...$sets);
    }

    public function withFieldControlProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::fieldControlProps(), ...$sets);
    }

    public function withoutFieldPrefixes()
    {
        return fn (array $extra = []) => $this->whereDoesntStartWith([
            'field:', 'label:', 'info:', 'badge:', 'description:',
            'group:', 'prefix:', 'suffix:',
            'help:', 'error:',
            'control:',
            'prepend:', 'icon:', 'append:', 'loading:', 'icon-trailing:', 'kbd:', 'tooltip:',
            ...$extra,
        ]);
    }

    public function fieldContext()
    {
        return fn (mixed $label = null, ?string $id = null, array $scope = []) => TALLKit::fieldContext($this, $label, $id, $scope);
    }

    public function wireKey()
    {
        return fn (mixed $key) => TALLKit::inLivewire() && $key !== null ? $this->merge(['wire:key' => $key]) : $this;
    }

    public function prefixed()
    {
        return function (string $prefix, string|bool $keepPrefix = false, array $with = []) {
            $values = [];

            foreach ($this->whereStartsWith($prefix)->getAttributes() as $key => $value) {
                $key = substr($key, \strlen($prefix));
                $values[$keepPrefix === false ? $key : (\is_string($keepPrefix) ? $keepPrefix : $prefix).$key] = $value;
            }

            // A copy keeps the bag's class: Blaze's BlazeAttributeBag stays one.
            $prefixed = clone $this;
            $prefixed->setAttributes($values);

            foreach ($with as $as => $withPrefix) {
                $prefixed = $prefixed->merge(
                    $this->prefixed($withPrefix, keepPrefix: \is_string($as) ? $as : true)->getAttributes(),
                    escape: false,
                );
            }

            return $prefixed;
        };
    }

    public function dataKey()
    {
        return fn (?string $key = null, mixed $value = true) => $this->when($key, fn ($attrs) => $attrs->merge([TALLKit::dataKey($key) => $value]));
    }
}
