<?php

namespace TALLKit\View\Compilers;

use Illuminate\Support\Str;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;

// Fixes Blade bugs with forwarded props: a bound value escaped twice, a kebab-case one never reaching its camelCase,
// the tag's value beating the forwarded one.
class PropsCompiler
{
    // Prop names by the hash of their @props array, whose keys are literal: compile-time constants, safe across requests.
    protected static array $names = [];

    /**
     * Internal: rewrites each @props of a package view (or of its override in resources/views/tallkit/) to call
     * unescape() first, and starts the view with prepare(); $component, the tallkit.defaults key, is null for a view
     * that is not the package's, which then gets no prepare().
     */
    public static function compile(string $value, ?string $component = null): string
    {
        $offset = 0;
        $found = false;
        $package = $component !== null;
        $component = $component === null ? 'null' : \var_export($component, true);

        while (\preg_match('/(?<![\w@])@props[ \t]*\(/', $value, $match, PREG_OFFSET_CAPTURE, $offset)) {
            [$directive, $start] = $match[0];
            $open = $start + \strlen($directive) - 1;
            $end = static::closingParenthesis($value, $open);

            if ($end === null) {
                break;
            }

            $props = static::expandSpreads(\substr($value, $open + 1, $end - $open - 1));
            $hash = \var_export(\hash('xxh128', $props), true);
            // @props gets the array as written: Blaze reads its keys at compile time.
            $compiled = static::prelude($component)."\$__tkProps = {$props}; "
                ."foreach (\\TALLKit\\View\\Compilers\\PropsCompiler::unescape(get_defined_vars(), \$__tkProps, {$hash}) as \$__tkName => \$__tkValue) { \$\$__tkName = \$__tkValue; } "
                .'unset($__tkName, $__tkValue, $__tkProps); ?>'."\n"
                ."@props({$props})\n"
                // Like Blade after @props, unsets the variables named as an attribute that isn't a prop: Blaze keeps them.
                .'<?php if (isset($__blaze)) { foreach (\\array_keys($attributes->getAttributes()) as $__tkKey) { if (! \\in_array($__tkKey, [\'attributes\', \'slot\', \'__env\', \'__blaze\'], true)) { unset($$__tkKey); } } unset($__tkKey); } ?>';
            $value = \substr_replace($value, $compiled, $start, $end + 1 - $start);
            $offset = $start + \strlen($compiled);
            $found = true;
            // Only the first @props merges the defaults.
            $component = 'null';
        }

        // A package view without @props still marks the request and gets its defaults.
        return $package && ! $found ? static::prelude($component).'?>'.$value : $value;
    }

    protected static function prelude(string $component): string
    {
        return "<?php \$attributes = \\TALLKit\\View\\Compilers\\PropsCompiler::prepare({$component}, \$attributes); ";
    }

    /**
     * Internal: runs at the start of every compiled package view. Marks the request as rendering a component (the
     * 'auto' script injection), cheaper than a wildcard view composer, and merges
     * config('tallkit.defaults')[$component] into the bag first, so whatever the tag writes wins (classes are joined).
     * The flag and the defaults are read once per request, kept in tallkit.state.
     */
    public static function prepare(?string $component, ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        $state = app('tallkit.state');

        if (! isset($state['component-defaults'])) {
            app('tallkit')->state('assets')['components'] = true;
            $state['component-defaults'] = new \ArrayObject((array) config('tallkit.defaults', []));
        }

        $defaults = $component === null ? null : $state['component-defaults'][$component] ?? null;

        return $defaults ? $attributes->merge($defaults) : $attributes;
    }

    /**
     * Internal: run by the compiled @props: the bag with each prop decoded one level (every string in a bag is HTML)
     * and under its camelCase name, plus the view variables to set again when Blade escaped one or the tag's own value
     * hid one forwarded through :attributes (a slot still wins). Empty when nothing changes. $hash memoizes the prop
     * names, which are compile-time constants.
     */
    public static function unescape(array $vars, array $props, ?string $hash = null): array
    {
        $attributes = $vars['attributes'] ?? null;

        if (! $attributes instanceof ComponentAttributeBag) {
            return [];
        }

        [$propNames, $declared] = $hash === null ? static::names($props) : static::$names[$hash] ??= static::names($props);
        $bag = $attributes->getAttributes();

        // No prop reached the bag: nothing to decode or rename.
        if (! \array_intersect_key($bag, $propNames)) {
            return [];
        }

        $values = [];
        $unescaped = [];
        $changed = false;

        foreach ($bag as $key => $value) {
            if (! \is_string($key) || ! isset($propNames[$key])) {
                $values[$key] = $value;

                continue;
            }

            // Every string in a bag is HTML: written as is on the tag, or escaped by Blade (bound) or by withProps().
            $decoded = \is_string($value) ? \htmlspecialchars_decode($value, ENT_QUOTES) : $value;
            $camel = $propNames[$key];
            $variable = $camel !== $key && isset($declared[$camel]) ? $camel : $key;
            $name = $variable !== $key && ! \array_key_exists($camel, $bag) ? $camel : $key;

            if ($decoded !== $value || $name !== $key) {
                $changed = true;

                if (\is_string($value) && ($vars[$variable] ?? null) === $value) {
                    $unescaped[$variable] = $decoded;
                }
            }

            // The tag's own value reaches the bag as written or, when bound, escaped by Blade;
            // a value from :attributes wins, except over a slot.
            if (\array_key_exists($variable, $vars) && $vars[$variable] !== $value && ! $vars[$variable] instanceof ComponentSlot
                && ($vars[$variable] === null || $value !== BladeCompiler::sanitizeComponentAttribute($vars[$variable]))) {
                $changed = true;
                $unescaped[$variable] = $decoded;
            }

            $values[$name] = $decoded;
        }

        return $changed ? ['attributes' => new ($attributes::class)($values)] + $unescaped : [];
    }

    // Each prop name as Blade looks for it in the bag (as declared and in kebab-case) with its camelCase, and the
    // declared names.
    protected static function names(array $props): array
    {
        $names = [];
        $declared = [];

        foreach (ComponentAttributeBag::extractPropNames($props) as $name) {
            $names[$name] = Str::camel($name);
        }

        foreach ($props as $key => $value) {
            $declared[\is_string($key) ? $key : $value] = true;
        }

        return [$names, $declared];
    }

    // ...TALLKit::elementProps(), fieldProps() and fieldControlProps() become their keys, written out.
    protected static function expandSpreads(string $props): string
    {
        return \preg_replace_callback('/\.\.\.\s*\\\\?TALLKit::(elementProps|fieldProps|fieldControlProps)\(\)\s*(,?)/', function (array $match) {
            $group = app('tallkit')->{$match[1]}();

            return \implode(', ', \array_map(fn ($key, $value) => \var_export($key, true).' => '.\var_export($value, true), \array_keys($group), $group)).$match[2];
        }, $props);
    }

    protected static function closingParenthesis(string $value, int $open): ?int
    {
        $depth = 0;
        $quote = null;

        for ($i = $open, $length = \strlen($value); $i < $length; $i++) {
            $char = $value[$i];

            if ($quote !== null) {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '/' && ($value[$i + 1] ?? '') === '/' || $char === '#') {
                $i = ($newline = \strpos($value, "\n", $i)) === false ? $length : $newline;

                continue;
            }

            if ($char === '/' && ($value[$i + 1] ?? '') === '*') {
                $i = ($close = \strpos($value, '*/', $i + 2)) === false ? $length : $close + 1;

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')' && --$depth === 0) {
                return $i;
            }
        }

        return null;
    }
}
