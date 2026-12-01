<?php

namespace TALLKit\View\Compilers;

class PreviewSourceCompiler
{
    /**
     * Gives each <tk:preview> (or <tallkit:preview>, <x-tallkit::preview>, <x-tk::preview>) the Blade written inside it (base64, in `source`), so it can show the
     * code of what it renders. It runs before Blade stores the @php and @verbatim blocks and before
     * the tk: tags are compiled, so the source is the text as written. What sits between
     * `{{-- demo --}}` and `{{-- /demo --}}` renders but stays out of the source.
     */
    public static function compile(string $value): string
    {
        if (! preg_match('/<'.ComponentTagCompiler::TAG_PREFIX.'preview/', $value)) {
            return $value;
        }

        $attributes = '((?:[^>"\']|"[^"]*"|\'[^\']*\')*)';

        // Blade comments and @verbatim blocks are matched first and left as they are: a <tk:preview>
        // written in them is not a preview, and would take the closing tag of the next one.
        return preg_replace_callback(
            '/\{\{--.*?--\}\}|@verbatim.*?@endverbatim|<('.ComponentTagCompiler::TAG_PREFIX.')preview(?![\w.:-])'.$attributes.'(?<!\/)>(.*?)<\/\1preview>/s',
            function (array $match) {
                if (! isset($match[3]) || preg_match('/(^|\s):?(source|code)=/', $match[2])) {
                    return $match[0];
                }

                $source = static::dedent(static::withoutDemo($match[3]));

                return '<'.$match[1].'preview source="'.base64_encode($source).'"'.$match[2].'>'.$match[3].'</'.$match[1].'preview>';
            },
            $value,
        );
    }

    protected static function withoutDemo(string $code): string
    {
        $code = preg_replace('/^[ \t]*\{\{--\s*demo\s*--\}\}.*?\{\{--\s*\/demo\s*--\}\}[ \t]*(\n|$)/ms', '', $code);
        $code = preg_replace('/\{\{--\s*demo\s*--\}\}.*?\{\{--\s*\/demo\s*--\}\}/s', '', (string) $code);

        return (string) preg_replace('/\n{3,}/', "\n\n", (string) $code);
    }

    protected static function dedent(string $code): string
    {
        $lines = explode("\n", trim($code, "\n"));
        $indents = array_map(
            fn (string $line) => strlen($line) - strlen(ltrim($line)),
            array_filter($lines, fn (string $line) => trim($line) !== ''),
        );
        $indent = $indents ? min($indents) : 0;

        return rtrim(implode("\n", array_map(fn (string $line) => substr($line, $indent), $lines)));
    }
}
