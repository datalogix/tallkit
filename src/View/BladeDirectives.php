<?php

namespace TALLKit\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

class BladeDirectives
{
    /**
     * Internal: registers @scope, @scopeInto and @endscope, called from the service provider's boot().
     */
    public static function register()
    {
        Blade::directive('scope', static::scope(...));
        Blade::directive('scopeInto', static::scopeInto(...));
        Blade::directive('endscope', static::endscope(...));
    }

    /**
     * Opens a slot written as a closure, @scope('row_name', $row) ... @endscope: fills the named slot of the current
     * component with a closure that renders the Blade inside it. The arguments after the name are its parameters, or
     * a parenthesized list followed by one of uses: @scope('row_name', ($row), ($team)). $errors is always available.
     */
    public static function scope($expression)
    {
        return static::compileScope(static::splitArguments($expression), fn (string $name, string $closure) => "\$__env->slot({$name}, {$closure}");
    }

    /**
     * The @scope of a component compiled by Blaze (ScopeCompiler writes it), whose slots are in a variable, the first argument.
     */
    public static function scopeInto($expression)
    {
        $arguments = static::splitArguments($expression);
        $slots = array_shift($arguments);

        // In parentheses, so @endscope closes it as it closes the call above.
        return static::compileScope($arguments, fn (string $name, string $closure) => "{$slots}[{$name}] = ({$closure}");
    }

    /**
     * @param  array<int, string>  $arguments
     * @param  callable(string, string): string  $assign
     */
    protected static function compileScope(array $arguments, callable $assign): string
    {
        $arguments = array_pad($arguments, 2, '()');

        [$name, $functionArguments, $functionUses] = Str::startsWith($arguments[1], '(')
            ? array_pad($arguments, 3, null)
            : [$arguments[0], '('.implode(', ', array_slice($arguments, 1)).')', null];

        $functionUses = array_filter(array_map(trim(...), explode(',', trim($functionUses ?? '', '()'))), fn ($use) => $use !== '');
        // A name already taken by a parameter or a use (even &$errors) can't be used again.
        preg_match_all('/\$\w+/', $functionArguments.' '.implode(' ', $functionUses), $taken);
        $functionUses = implode(', ', [...$functionUses, ...array_diff(['$__env', '$__bladeCompiler', '$__blaze', '$errors'], $taken[0])]);

        return '<?php $__bladeCompiler = $__bladeCompiler ?? null; $__blaze = $__blaze ?? null; $errors = $errors ?? null; '
            .$assign($name, "function {$functionArguments} use ({$functionUses}) { ?>");
    }

    protected static function splitArguments(string $expression): array
    {
        $parts = [''];
        $depth = 0;

        foreach (array_slice(token_get_all('<?php '.$expression), 1) as $token) {
            $text = is_array($token) ? $token[1] : $token;

            if ($text === ',' && $depth === 0) {
                $parts[] = '';

                continue;
            }

            if (in_array($text, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($text, [')', ']', '}'], true)) {
                $depth--;
            }

            $parts[array_key_last($parts)] .= $text;
        }

        return array_map(trim(...), $parts);
    }

    /**
     * Closes the closure that @scope or @scopeInto opened.
     */
    public static function endscope()
    {
        return '<?php }); ?>';
    }
}
