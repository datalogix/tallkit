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
    public static function compile(string $value, ?string $component = null): string
    {
        $offset = 0;
        // Defaults from tallkit.defaults go into the bag first, so whatever the tag writes wins.
        $defaults = $component === null ? '' : '$attributes = \\TALLKit\\View\\Compilers\\PropsCompiler::defaults('.\var_export($component, true).', $attributes); ';

        while (\preg_match('/(?<![\w@])@props[ \t]*\(/', $value, $match, PREG_OFFSET_CAPTURE, $offset)) {
            [$directive, $start] = $match[0];
            $open = $start + \strlen($directive) - 1;
            $end = static::closingParenthesis($value, $open);

            if ($end === null) {
                break;
            }

            $props = static::expandSpreads(\substr($value, $open + 1, $end - $open - 1));
            // Marks the request as rendering a component (script injection): cheaper than a wildcard view composer.
            // @props gets the array as written: Blaze reads its keys at compile time.
            $compiled = "<?php app('tallkit')->state('assets')['components'] = true; {$defaults}\$__tkProps = {$props}; "
                .'foreach (\\TALLKit\\View\\Compilers\\PropsCompiler::unescape(get_defined_vars(), $__tkProps) as $__tkName => $__tkValue) { $$__tkName = $__tkValue; } '
                .'unset($__tkName, $__tkValue, $__tkProps); ?>'."\n"
                ."@props({$props})\n"
                // Like Blade after @props, unsets the variables named as an attribute that isn't a prop: Blaze keeps them.
                .'<?php if (isset($__blaze)) { foreach (\\array_keys($attributes->getAttributes()) as $__tkKey) { if (! \\in_array($__tkKey, [\'attributes\', \'slot\', \'__env\', \'__blaze\'], true)) { unset($$__tkKey); } } unset($__tkKey); } ?>';
            $value = \substr_replace($value, $compiled, $start, $end + 1 - $start);
            $offset = $start + \strlen($compiled);
            $defaults = '';
        }

        return $value;
    }

    public static function defaults(string $component, ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        $defaults = config('tallkit.defaults')[$component] ?? null;

        return $defaults ? $attributes->merge($defaults) : $attributes;
    }

    public static function unescape(array $vars, array $props): array
    {
        $attributes = $vars['attributes'] ?? null;

        if (! $attributes instanceof ComponentAttributeBag) {
            return [];
        }

        $propNames = ComponentAttributeBag::extractPropNames($props);
        $declared = [];

        foreach ($props as $key => $value) {
            $declared[\is_string($key) ? $key : $value] = true;
        }

        $values = [];
        $unescaped = [];
        $changed = false;

        foreach ($attributes->getAttributes() as $key => $value) {
            if (! \is_string($key) || ! \in_array($key, $propNames, true)) {
                $values[$key] = $value;

                continue;
            }

            // Every string in a bag is HTML: written as is on the tag, or escaped by Blade (bound) or by withProps().
            $decoded = \is_string($value) ? \htmlspecialchars_decode($value, ENT_QUOTES) : $value;
            $camel = Str::camel($key);
            $variable = $camel !== $key && isset($declared[$camel]) ? $camel : $key;
            $name = $variable !== $key && ! $attributes->has($camel) ? $camel : $key;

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
