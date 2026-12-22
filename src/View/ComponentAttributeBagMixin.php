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

    /**
     * $attributes->pull($key, $default): the value at $key, removed from the bag in place (the bag is changed, not
     * copied); $default (a closure is called) when it is null or missing.
     */
    public function pull()
    {
        return function (string $key, $default = null) {
            $result = $this->get($key);

            $this->offsetUnset($key);

            return $result ?? ($default instanceof \Closure ? $default() : $default);
        };
    }

    /**
     * $attributes->classes(...$classes): a copy of the bag with the classes given (as ClassBuilder takes them) merged
     * before the bag's own class by tailwind-merge, so the caller's class wins a conflict. Results are cached across
     * requests by ClassCache.
     */
    public function classes()
    {
        return function (...$classes) {
            $attributes = clone $this;
            $attributes->offsetSet('class', ClassCache::merge(ClassBuilder::join($classes), (string) $this->get('class', '')));

            return $attributes;
        };
    }

    /**
     * $attributes->isEnabled($key): whether the attribute is on, as TALLKit::isAttributeEnabled() reads it: anything
     * but missing, null, false, '', '0', 0 or 'false'.
     */
    public function isEnabled()
    {
        return fn (string $key): bool => TALLKit::isAttributeEnabled($this->get($key));
    }

    /**
     * $attributes->translateAriaLabel(): a copy with the bag's aria-label translated (decoded first, since a bag holds
     * HTML, then escaped again); the same bag when there is none or it doesn't change. Call it once, where the bag is
     * printed on an HTML element, or the label is looked up twice.
     */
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

    /**
     * $attributes->plainText($key, $default): the value at $key as plain text: a bag holds HTML, so a string is decoded
     * before it is translated; a TALLKit::translated() one is kept as written. $default, translated, when the value has
     * no text; '' when neither has.
     */
    public function plainText()
    {
        return function (string $key, ?string $default = null) {
            $value = $this->get($key);

            return TALLKit::plainText(\is_string($value) ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5) : $value, $default);
        };
    }

    /**
     * $attributes->ariaLabel($label, $default): a copy with the accessible name of $label (a string, a TranslatedText
     * or a slot; see TALLKit::plainText()) or of $default as aria-label, nothing added when both are empty. An
     * aria-label already in the bag wins, translated.
     */
    public function ariaLabel()
    {
        return function (mixed $label, ?string $default = null) {
            $attributes = $this->translateAriaLabel();
            $text = TALLKit::plainText($label, $default);

            return $text === '' ? $attributes : $attributes->merge(['aria-label' => $text]);
        };
    }

    /**
     * $attributes->withProps(get_defined_vars(), ...$sets): Internal: puts the view's own props back in the bag for the
     * next component, for each name in $sets (name => default), the first set naming it wins. The view's value, escaped
     * since a bag holds HTML, or else the bag's kebab-case key; null values are left out, so the child keeps its own
     * default. A value written on the tag after it is only forced with ->except().
     */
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

    /**
     * Internal: withProps() over TALLKit::elementProps() and $sets, for a view that forwards its bag to tk:element.
     */
    public function withElementProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::elementProps(), ...$sets);
    }

    /**
     * Internal: withProps() over TALLKit::fieldProps() and $sets, for a control that forwards its bag to tk:field.
     */
    public function withFieldProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::fieldProps(), ...$sets);
    }

    /**
     * Internal: withProps() over TALLKit::fieldControlProps() and $sets, for a field that forwards its bag to its
     * control (tk:input...).
     */
    public function withFieldControlProps()
    {
        return fn (array $scope, array ...$sets) => $this->withProps($scope, TALLKit::fieldControlProps(), ...$sets);
    }

    /**
     * Internal: the bag without the prefixed attributes tk:field and its parts take (field:, label:, error:, icon:...)
     * plus the $extra prefixes, for the control's own element.
     */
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

    /**
     * Internal: TALLKit::fieldContext() for this bag: [name, error key, label, placeholder, invalid, auto wire:model,
     * id]. Pulls name, placeholder, bag, invalid and wire-model out of the bag in place.
     */
    public function fieldContext()
    {
        return fn (mixed $label = null, ?string $id = null, array $scope = []) => TALLKit::fieldContext($this, $label, $id, $scope);
    }

    /**
     * Internal: a copy with wire:key set to $key inside a Livewire component; the same bag outside one or when $key is
     * null.
     */
    public function wireKey()
    {
        return fn (mixed $key) => TALLKit::inLivewire() && $key !== null ? $this->merge(['wire:key' => $key]) : $this;
    }

    /**
     * $attributes->prefixed('icon:'): a copy with only the attributes that start with $prefix, the prefix removed (or
     * kept with $keepPrefix true, or replaced by it when a string), for a sub-element. $with merges other prefixes in:
     * [as => prefix] renames them, a list keeps them. Keeps the bag's class (Blaze's BlazeAttributeBag).
     */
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

    /**
     * Internal: a copy with the data-tallkit-<$key> attribute set to $value (TALLKit::dataKey()); the same bag when
     * $key is empty.
     */
    public function dataKey()
    {
        return fn (?string $key = null, mixed $value = true) => $this->when($key, fn ($attrs) => $attrs->merge([TALLKit::dataKey($key) => $value]));
    }
}
