<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('element props are all null defaults', function () {
    $props = TALLKit::elementProps();

    $this->assertSame(
        ['ariaLabel', 'iconDot', 'label', 'icon', 'prefix', 'suffix', 'iconTrailing', 'badge', 'prepend', 'append', 'kbd'],
        array_keys($props),
    );
    $this->assertSame([], array_filter($props, fn ($value) => $value !== null));
});
