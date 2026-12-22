<?php

namespace TALLKit\View\Compilers;

// Blaze keeps the slots of a component it compiles in a variable of its own, not in Blade's component stack, where
// @scope puts its closure. So a @scope right inside such a component becomes @scopeInto, which writes to that variable.
// Runs after Blaze and Blade have compiled the component tags, when both mark where each component starts and ends.
class ScopeCompiler
{
    protected const TOKENS = '/
        (?<blazeOpen>\$__slots[0-9a-f]+)\ =\ \[\];
        | (?<blazeClose>\$__blaze->pushSlots\()
        | (?<bladeClose>@endcomponent)
        | (?<bladeOpen>@component(?:First)?\s*\()
        | (?<![@\w])(?<scope>@scope\s*\()
    /xi';

    /**
     * Internal: a Blade precompiler, run after the component tags are compiled: turns each @scope written right inside
     * a component compiled by Blaze into @scopeInto with that component's slots variable. Views without Blaze
     * components are returned untouched.
     */
    public static function compile(string $value): string
    {
        if (! str_contains($value, '@scope') || ! str_contains($value, '$__blaze->pushSlots(')) {
            return $value;
        }

        // The open components, innermost last: the slots variable of one compiled by Blaze, null for a Blade one.
        $open = [];

        return (string) preg_replace_callback(self::TOKENS, function (array $match) use (&$open) {
            if ($match['scope'] !== null) {
                $slots = end($open);

                return $slots ? "@scopeInto({$slots}, " : $match[0];
            }

            if ($match['blazeClose'] !== null || $match['bladeClose'] !== null) {
                array_pop($open);
            } else {
                $open[] = $match['blazeOpen'];
            }

            return $match[0];
        }, $value, flags: PREG_UNMATCHED_AS_NULL);
    }
}
