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

test('join parts trims each part across the morph markers and joins the ones with content by one space', function () {
    $block = '<!--[if BLOCK]><![endif]-->';
    $end = '<!--[if ENDBLOCK]><![endif]-->';

    $this->assertSame('', TALLKit::joinParts());
    $this->assertSame('a b', TALLKit::joinParts("\n  a\n", '', "\n", ' b '));
    $this->assertSame($block.$end.$block.'a '.$block.'x'.$end.$end.' '.$block.'b'.$end, TALLKit::joinParts(
        $block."\n    ".$end,
        "\n".$block."\n    a ".$block.'x'.$end."\n".$end."\n",
        $block.' b '.$end,
    ));
    $this->assertSame('<!--[if IE]>a<![endif]--> b', TALLKit::joinParts(' <!--[if IE]>a<![endif]--> ', 'b'));
});
