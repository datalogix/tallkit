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

    public static function compile(string $value): string
    {
        if (! \preg_match('/<\/?\s*'.static::TAG_PREFIX.'/', $value)) {
            return $value;
        }

        $parts = \preg_split('/(\{\{--.*?--\}\}|(?<!@)@verbatim\b.*?@endverbatim\b|(?<!@)@php\b(?!\s*\().*?@endphp\b)/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = static::compileTags($part);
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
}
