<?php

namespace TALLKit\View\Compilers;

use Illuminate\Support\Str;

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
                [\w\-:.@%]+ (?: = (?: "[^"]*" | \'[^\']*\' | (?:[^\'"=<>\s\/]|\/(?!>))+ ) )?
            )
        )*
    ';

    // The props each of these parents gives the children in its slot through @aware. Its tag always holds them (the
    // configured default when not written, else the value given here), or a child would climb to an unrelated
    // parent's (a card's color) or, for a step, to an outer stepper's. A key the parent reads itself through @aware
    // (a menu's animation) stays out, or its own tag would hide the ancestor's.
    public const AWARE_PROPS = [
        'accordion' => ['size', 'collapse', 'reversed', 'border', 'disabled', 'level', 'region'],
        'avatar.group' => ['size', 'square'],
        'breadcrumb' => ['size', 'separator'],
        // size: for its arrows' buttons, which would take an unrelated parent's.
        'carousel' => ['fade', 'arrows', 'arrowsPosition', 'size'],
        'comment.group' => ['size', 'variant'],
        'data-list' => ['size', 'inline', 'divided', 'placeholder' => '—'],
        'item.group' => ['size', 'sortable'],
        'kanban' => ['size', 'board' => true],
        'listbox' => ['size'],
        'menu' => ['size'],
        'nav' => ['list', 'size', 'variant', 'color', 'indicator'],
        'otp' => ['charset', 'private', 'size', 'color'],
        'skeleton.group' => ['animate'],
        'status.group' => ['size', 'variant'],
        'stepper' => ['current', 'items', 'size', 'vertical'],
        'tab.group' => ['size', 'variant', 'color', 'orientation'],
        'timeline' => ['size', 'variant'],
        'tree' => ['size', 'checkable'],
    ];

    // The keys a parent nested in one of its kind takes from the outer one when not written (documented: a nested
    // accordion inherits its item's props, a nested stepper the outer one's size and vertical). Each of these
    // parents holds a scope on its tag (tallkit-accordion, tallkit-stepper) by which the nested one finds it.
    public const NESTED_AWARE_PROPS = [
        'accordion' => ['size', 'collapse', 'reversed', 'border', 'disabled', 'level', 'region'],
        'stepper' => ['size', 'vertical'],
    ];

    public static function awareProps(string $component): array
    {
        $props = [];

        foreach (static::AWARE_PROPS[$component] ?? [] as $key => $value) {
            \is_int($key) ? $props[$value] = null : $props[$key] = $value;
        }

        return $props;
    }

    protected const OPEN_SLOT = '<?php \\TALLKit\\TALLKit::$slotDepth++; ?>';

    protected const CLOSE_SLOT = '<?php \\TALLKit\\TALLKit::$slotDepth--; ?>';

    protected const CLOSE_TAG = '<?php \\array_pop(\\TALLKit\\TALLKit::$tagPath); ?>';

    // The file being compiled and the number of package tags written in it so far: each tag gets a key of its own.
    protected static string $file = '';

    protected static int $tags = 0;

    public static function compile(string $value, ?string $path = null): string
    {
        if (! \preg_match('/<\/?\s*'.static::TAG_PREFIX.'/', $value)) {
            return $value;
        }

        static::$file = $path === null || $path === '' ? '' : \substr(\md5(static::relativePath($path)), 0, 6);
        static::$tags = 0;

        $parts = \preg_split('/(\{\{--.*?--\}\}|(?<!@)@verbatim\b.*?@endverbatim\b|(?<!@)@php\b(?!\s*\().*?@endphp\b)/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE);

        $open = [];

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = static::compileScopes(static::compileTags($part), $open);
            }
        }

        return \implode('', $parts);
    }

    // The same key on every server of a deployment, wherever the app sits.
    protected static function relativePath(string $path): string
    {
        $base = \rtrim(base_path(), '/\\').DIRECTORY_SEPARATOR;

        return \str_starts_with($path, $base) ? \substr($path, \strlen($base)) : $path;
    }

    // Each package tag pushes its key while it renders (its slot included), so a generated id inside Livewire comes
    // from where its tag is written rather than from how many came before it: a field shown by @if above another
    // doesn't change the other's id, which Livewire's morph uses as the element's key.
    protected static function openTag(string $name): string
    {
        if (! \str_starts_with($name, 'x-tallkit::')) {
            return '';
        }

        $key = (static::$file !== '' ? static::$file.':' : '').++static::$tags;

        return '<?php \\TALLKit\\TALLKit::$tagPath[] = \''.$key.'\'; ?>';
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
    // component's own view runs. The slot of every component counts its depth at runtime, the same on both engines
    // and across included views, so a field group takes the errors of the fields one slot down only (its direct
    // children and the views they render). $open holds the component tags still open, across the parts.
    protected static function compileScopes(string $value, array &$open): string
    {
        return \preg_replace_callback('/<\/\s*(?<close>(?:x-|flux:)[\w\-:.]+)\s*>|<(?<name>(?:x-|flux:)[\w\-:.]+)(?<attributes>'.static::ATTRIBUTES.')(?<end>\s*(?<self>\/)?>)/x', function (array $matches) use (&$open) {
            if (($matches['close'] ?? '') !== '') {
                return static::closeTag($matches[0], $matches['close'], $open);
            }

            $kind = static::tagKind($matches['name']);
            $attributes = static::tagAttributes($kind, $matches['attributes']);

            $push = static::openTag($matches['name']);

            if (($matches['self'] ?? '') !== '') {
                return $push.'<'.$matches['name'].$attributes.$matches['end'].($push !== '' ? static::CLOSE_TAG : '');
            }

            $open[] = ['name' => $matches['name'], 'kind' => $kind, 'pushed' => $push !== ''];

            return $push.'<'.$matches['name'].$attributes.$matches['end'].($kind !== 'slot' ? static::OPEN_SLOT : '');
        }, $value);
    }

    protected static function tagKind(string $name): string
    {
        $component = \str_starts_with($name, 'x-tallkit::') ? \substr($name, 11) : null;

        return match (true) {
            $component === 'field.group' || isset(static::AWARE_PROPS[$component]) => $component,
            \str_starts_with($name, 'x-slot') => 'slot',
            default => 'component',
        };
    }

    protected static function closeTag(string $tag, string $name, array &$open): string
    {
        $slot = static::tagKind($name) === 'slot';

        for ($index = \count($open) - 1; $index >= 0; $index--) {
            if ($slot ? $open[$index]['kind'] === 'slot' : $open[$index]['name'] === $name) {
                // Tags left open inside it (malformed) are closed with it.
                $pushed = \count(\array_filter(\array_splice($open, $index), fn (array $tag) => $tag['pushed']));

                return ($slot ? '' : static::CLOSE_SLOT).$tag.\str_repeat(static::CLOSE_TAG, $pushed);
            }
        }

        return $tag;
    }

    protected static function tagAttributes(string $kind, string $attributes): string
    {
        // Names only: a key inside a value (aria-label="Pick a color") isn't written on the tag.
        $names = \preg_replace('/"[^"]*"|\'[^\']*\'/', '""', $attributes);
        $missing = \array_values(\array_filter(
            \array_keys(static::awareProps($kind)),
            fn (string $key) => ! \preg_match('/(?<=\s):{0,2}\$?(?:'.$key.'|'.Str::kebab($key).')(?![\w\-:.])/', $names),
        ));

        // In the bag the tag forwards (or a new one), where @aware finds them on both engines: a key written on a tag
        // that also forwards a bag would beat the bag's value for the children, not for the parent.
        if ($missing && ! \preg_match('/(?<=\s):attributes=\'/', $attributes)) {
            $call = fn (string $bag = '') => 'app(\'tallkit\')->awareDefaults(\''.$kind.'\', [\''.\implode('\', \'', $missing).'\']'.($bag !== '' ? ', '.$bag : '').')';
            $attributes = \preg_replace_callback(
                '/(?<=\s)(?::attributes="([^"]*)"|\{\{\s*(\$attributes[^}]*?)\s*\}\})/',
                fn (array $bag) => ':attributes="'.$call(($bag[2] ?? '') !== '' ? $bag[2] : $bag[1]).'"',
                $attributes,
                1,
                $count,
            );
            $attributes .= $count ? '' : ' :attributes="'.$call().'"';
        }

        return match ($kind) {
            'accordion' => $attributes.' :tallkit-accordion="app(\'tallkit\')->nextScope(\'tallkitAccordion\')"',
            'stepper' => $attributes.' :tallkit-stepper="app(\'tallkit\')->nextScope(\'tallkitStepper\')"',
            'field.group' => $attributes.' :tallkit-field-group="app(\'tallkit\')->nextScope(\'tallkitFieldGroup\')" :tallkit-field-group-depth="\\TALLKit\\TALLKit::$slotDepth"',
            default => $attributes,
        };
    }
}
