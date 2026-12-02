<?php

namespace TALLKit\Tests\Unit\View\Compilers;

use TALLKit\View\Compilers\PreviewSourceCompiler;

test('captures the source in every tag prefix', function (string $prefix) {
    $this->assertSame(
        "<{$prefix}preview source=\"".base64_encode('<tk:badge>Paid</tk:badge>')."\"><tk:badge>Paid</tk:badge></{$prefix}preview>",
        PreviewSourceCompiler::compile("<{$prefix}preview><tk:badge>Paid</tk:badge></{$prefix}preview>"),
    );
})->with(['tk:', 'tallkit:', 'x-tk::', 'x-tallkit::']);
