<?php

namespace TALLKit\Tests\Unit\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\View\BladeDirectives;

test('directives are registered', function () {
    $directives = Blade::getCustomDirectives();

    $this->assertArrayHasKey('scope', $directives);
    $this->assertArrayHasKey('endscope', $directives);
});

test('scope with name only', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot('row', function () use (\$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>",
        BladeDirectives::scope("'row'"),
    );
});

test('scope with plain arguments', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot('row', function (\$item, \$index) use (\$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>",
        BladeDirectives::scope("'row', \$item, \$index"),
    );
});

test('scope with parenthesized arguments and uses', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot('row', function (\$item, array \$options = ['a' => [1, 2]]) use (\$user, \$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>",
        BladeDirectives::scope("'row', (\$item, array \$options = ['a' => [1, 2]]), (\$user, \$__env)"),
    );
});

test('scope keeps commas inside nested expressions', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot(\$names['a,b'] ?? f(1, 2), function (\$x) use (\$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>",
        BladeDirectives::scope("\$names['a,b'] ?? f(1, 2), \$x"),
    );
});

test('scope does not repeat a variable taken by a parameter or a use', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot('row', function (\$errors) use (\$__env, \$__bladeCompiler, \$__blaze) { ?>",
        BladeDirectives::scope("'row', \$errors"),
    );
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__env->slot('row', function (\$item) use (&\$errors, \$__env, \$__bladeCompiler, \$__blaze) { ?>",
        BladeDirectives::scope("'row', (\$item), (&\$errors)"),
    );
});

test('scope into the slots of a component compiled by Blaze', function () {
    $this->assertSame(
        "<?php \$__bladeCompiler = \$__bladeCompiler ?? null; \$__blaze = \$__blaze ?? null; \$errors = \$errors ?? null; \$__slotsa1['row'] = (function (\$item) use (\$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>",
        BladeDirectives::scopeInto("\$__slotsa1, 'row', \$item"),
    );
});

test('endscope', function () {
    $this->assertSame('<?php }); ?>', BladeDirectives::endscope());
});

test('compiled scope renders a callable slot', function () {
    $compiled = Blade::compileString("@scope('row', \$item)<b>{{ \$item }}</b>@endscope");

    $this->assertStringContainsString("\$__env->slot('row', function (\$item) use (\$__env, \$__bladeCompiler, \$__blaze, \$errors) { ?>", $compiled);
    $this->assertStringContainsString('<?php }); ?>', $compiled);
});
