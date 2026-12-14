<?php

namespace TALLKit\Tests\Unit\View;

use TALLKit\View\Compilers\ScopeCompiler;

test('a scope goes to the innermost component, when Blaze compiles it', function () {
    $compiled = ScopeCompiler::compile(implode("\n", [
        "@scope('outside')",
        '<?php $__slotsa1 = []; ?>',
        "@scope('blaze', \$item)",
        "##BEGIN-COMPONENT-CLASS##@component('App', 'x')",
        "@scope('blade')",
        '@endComponentClass##END-COMPONENT-CLASS##',
        '<?php $__slotsb2 = []; ?>',
        "@scope ('nested')",
        '<?php $__blaze->pushSlots($__slotsb2); ?>',
        "@scope('again') @@scope('escaped')",
        '<?php $__blaze->pushSlots($__slotsa1); ?>',
        "@scope('after')",
    ]));

    $this->assertSame(implode("\n", [
        "@scope('outside')",
        '<?php $__slotsa1 = []; ?>',
        "@scopeInto(\$__slotsa1, 'blaze', \$item)",
        "##BEGIN-COMPONENT-CLASS##@component('App', 'x')",
        "@scope('blade')",
        '@endComponentClass##END-COMPONENT-CLASS##',
        '<?php $__slotsb2 = []; ?>',
        "@scopeInto(\$__slotsb2, 'nested')",
        '<?php $__blaze->pushSlots($__slotsb2); ?>',
        "@scopeInto(\$__slotsa1, 'again') @@scope('escaped')",
        '<?php $__blaze->pushSlots($__slotsa1); ?>',
        "@scope('after')",
    ]), $compiled);
});

test('a view without Blaze stays as it is', function () {
    $this->assertSame("@scope('row')", ScopeCompiler::compile("@scope('row')"));
});
