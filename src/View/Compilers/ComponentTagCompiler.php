<?php

namespace TALLKit\View\Compilers;

// Rewrites <tk:foo>, <tallkit:foo> and <x-tk::foo> as <x-tallkit::foo> before Blade stores @php and @verbatim blocks,
// so Blade, Livewire's wire:key precompiler and Blaze (which only reads x- and flux: tags) all see a standard tag.
class ComponentTagCompiler
{
    public const TAG_PREFIX = '(?:tk:|tallkit:|x-tk::|x-tallkit::)';

    protected const ATTRIBUTES = '
        (?:
            \s+
            (?:
                @(?:class|style)(\( (?: (?>[^()]+) | (?-1) )* \))
                |
                \{\{\s*\$attributes(?:[^}]+?)?\s*\}\}
                |
                \:\$\w+
                |
                [\w\-:.@%]+ (?: = (?: "[^"]*" | \'[^\']*\' | [^\'"=<>]+ ) )?
            )
        )*
    ';

    protected const HIDE_GROUP = '<?php app(\'tallkit\')->hideScope(\'tallkitFieldGroup\'); ?>';

    protected const SHOW_GROUP = '<?php app(\'tallkit\')->hideScope(\'tallkitFieldGroup\', false); ?>';

    public static function compile(string $value): string
    {
        if (! \preg_match('/<\/?\s*'.static::TAG_PREFIX.'/', $value)) {
            return $value;
        }

        $parts = \preg_split('/(\{\{--.*?--\}\}|(?<!@)@verbatim\b.*?@endverbatim\b|(?<!@)@php\b(?!\s*\().*?@endphp\b)/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE);

        $open = [];

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = static::compileScopes(static::compileTags($part), $open);
            }
        }

        return \implode('', $parts);
    }

    protected static function compileTags(string $value): string
    {
        // A self-closing tag with slot="name" fills that slot of the parent component.
        $value = \preg_replace_callback('/<\s*'.static::TAG_PREFIX.'([\w\-:.]*)(?<attributes>'.static::ATTRIBUTES.')\s*\/>/x', function (array $matches) {
            if (! \preg_match('/(?<=\s)slot=(["\'])([\w\-:.]+)\1/', $matches['attributes'], $slot, PREG_OFFSET_CAPTURE)) {
                return '<x-tallkit::'.$matches[1].$matches['attributes'].' />';
            }

            $attributes = \substr_replace($matches['attributes'], '', $slot[0][1] - 1, \strlen($slot[0][0]) + 1);

            return '<x-slot:'.$slot[2][0].'><x-tallkit::'.$matches[1].$attributes.' /></x-slot:'.$slot[2][0].'>';
        }, $value);

        return \preg_replace(['/<\s*'.static::TAG_PREFIX.'([\w\-:.]*)/', '/<\/\s*'.static::TAG_PREFIX.'([\w\-:.]*)\s*>/'], ['<x-tallkit::$1', '</x-tallkit::$1>'], $value);
    }

    // A stepper and a field group get an id on their tag, and a nav its variant and color, which their children find
    // as @aware would (Blade's stack or Blaze's): the tag's data is set before its slot renders, unlike anything the
    // component's own view runs. The slot of a component placed in a field group hides the group from the fields in
    // it, so only its direct children (and the views they render) give it their errors. $open holds the component
    // tags still open, across the parts.
    protected static function compileScopes(string $value, array &$open): string
    {
        return \preg_replace_callback('/<\/\s*(?<close>(?:x-|flux:)[\w\-:.]+)\s*>|<(?<name>(?:x-|flux:)[\w\-:.]+)(?<attributes>'.static::ATTRIBUTES.')(?<end>\s*(?<self>\/)?>)/x', function (array $matches) use (&$open) {
            if (($matches['close'] ?? '') !== '') {
                return static::closeTag($matches[0], $matches['close'], $open);
            }

            $kind = static::tagKind($matches['name']);
            $attributes = static::tagAttributes($kind, $matches['attributes']);

            if (($matches['self'] ?? '') !== '') {
                return '<'.$matches['name'].$attributes.$matches['end'];
            }

            $parents = \array_filter($open, fn (array $tag) => $tag['kind'] !== 'slot');
            $hides = $kind !== 'slot' && $kind !== 'field.group' && (\end($parents)['kind'] ?? null) === 'field.group';
            $open[] = ['name' => $matches['name'], 'kind' => $kind, 'hides' => $hides];

            return '<'.$matches['name'].$attributes.$matches['end'].($hides ? static::HIDE_GROUP : '');
        }, $value);
    }

    protected static function tagKind(string $name): string
    {
        return match (true) {
            \in_array($name, ['x-tallkit::stepper', 'x-tallkit::field.group', 'x-tallkit::nav'], true) => \substr($name, 11),
            \str_starts_with($name, 'x-slot') => 'slot',
            default => 'component',
        };
    }

    protected static function closeTag(string $tag, string $name, array &$open): string
    {
        $slot = static::tagKind($name) === 'slot';

        for ($index = \count($open) - 1; $index >= 0; $index--) {
            if ($slot ? $open[$index]['kind'] === 'slot' : $open[$index]['name'] === $name) {
                $hides = $open[$index]['hides'];
                \array_splice($open, $index);

                return ($hides ? static::SHOW_GROUP : '').$tag;
            }
        }

        return $tag;
    }

    protected static function tagAttributes(string $kind, string $attributes): string
    {
        // A step reads its stepper's current and items, and a nav item its nav's variant and color, as @aware would:
        // with no key on the tag, it would climb to an outer stepper, or to any component given a color (a card...).
        $keys = match ($kind) {
            'stepper' => ['current' => 'null', 'items' => 'null'],
            'nav' => ['variant' => 'config(\'tallkit.defaults.nav.variant\')', 'color' => 'config(\'tallkit.defaults.nav.color\')'],
            default => [],
        };

        if ($keys && ! \preg_match('/(?<=\s)(?::attributes\b|\{\{\s*\$attributes)/', $attributes)) {
            foreach ($keys as $key => $value) {
                if (! \preg_match('/(?<=\s):{0,2}\$?'.$key.'(?![\w\-:.])/', $attributes)) {
                    $attributes .= ' :'.$key.'="'.$value.'"';
                }
            }
        }

        return match ($kind) {
            'stepper' => $attributes.' :tallkit-stepper="app(\'tallkit\')->nextScope(\'tallkitStepper\')"',
            'field.group' => $attributes.' :tallkit-field-group="app(\'tallkit\')->nextScope(\'tallkitFieldGroup\')"',
            default => $attributes,
        };
    }
}
