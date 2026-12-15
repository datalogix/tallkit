<?php

use Illuminate\Support\Facades\Blade;

test('boost guideline renders the way Boost renders it', function () {
    $content = file_get_contents(__DIR__.'/../../resources/boost/guidelines/core.blade.php');

    // The placeholders Laravel Boost (RendersBladeGuidelines) swaps in before Blade::render.
    $placeholders = [
        '`' => '___SINGLE_BACKTICK___',
        '<?php' => '___OPEN_PHP_TAG___',
        '@volt' => '___VOLT_DIRECTIVE___',
        '@endvolt' => '___ENDVOLT_DIRECTIVE___',
        '@can' => '___CAN_DIRECTIVE___',
        '@include' => '___INCLUDE_DIRECTIVE___',
        '@props' => '___PROPS_DIRECTIVE___',
        '</x-' => '___BLADE_COMPONENT_CLOSE___',
        '<x-' => '___BLADE_COMPONENT_OPEN___',
    ];

    $rendered = Blade::render(str_replace(array_keys($placeholders), array_values($placeholders), $content));
    $rendered = str_replace(array_values($placeholders), array_keys($placeholders), html_entity_decode($rendered, ENT_QUOTES | ENT_HTML5));

    $this->assertStringContainsString('written as `<tk:name>` tags (`<tallkit:name>`, `<x-tallkit::name>` and `<x-tk::name>` work too)', $rendered);
    $this->assertStringContainsString('<tk:button type="submit"', $rendered);
});
