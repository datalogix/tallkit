<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('tab and panel ids pair up across groups with the same names', function () {
    $group = '<tk:tab.group><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs><tk:tab.panels><tk:tab.panel name="a">Panel</tk:tab.panel></tk:tab.panels></tk:tab.group>';

    $html = Blade::render($group.$group);

    preg_match_all('/role="tab"[^>]*|<[^>]*role="tab"/', preg_replace('/\sclass="[^"]*"/', '', $html), $tabs);
    preg_match_all('/:aria-controls="panelOf\(\'([^\']+)\'\)"/', $html, $controls);
    preg_match_all('/aria-labelledby="([^"]+)"/', $html, $labelledBy);

    $this->assertCount(2, array_unique($controls[1]));
    $this->assertCount(2, array_unique($labelledBy[1]));

    foreach ($controls[1] as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }

    foreach ($labelledBy[1] as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }
});

test('tab without a selection keeps the first tab reachable', function () {
    $html = Blade::render('<tk:tab label="A" />');

    $this->assertStringContainsString('! tabs().some((tab) => isSelected(tab.dataset.name))', $html);
});

test('tab group color reaches the selected tab in every variant', function () {
    $tab = fn (string $variant, string $color) => Blade::render('<tk:tab.group variant="'.$variant.'" color="'.$color.'"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $line = $tab('line', 'blue');
    $this->assertStringContainsString('tallkit-color-blue', $line);
    $this->assertStringContainsString('[&[data-selected]]:border-(--tallkit-fill)', $line);
    $this->assertStringNotContainsString('[&[data-selected]]:border-zinc-800', $line);

    $pills = $tab('pills', 'blue');
    $this->assertStringContainsString('[&[data-selected]]:bg-(--tallkit-solid)', $pills);
    $this->assertStringNotContainsString('[&[data-selected]]:bg-zinc-800', $pills);

    $this->assertStringContainsString('[&[data-selected]]:text-(--tallkit-text)', $tab('segmented', 'blue'));
    $this->assertStringContainsString('[&[data-selected]]:bg-[var(--color-accent)]', $tab('default', 'accent'));
    $this->assertStringContainsString('[&[data-selected]]:bg-zinc-800', $tab('default', 'nope'));
});

test('tabs take the inverse palette as color', function () {
    $html = Blade::render('<tk:tab.group color="inverse"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $this->assertStringContainsString('tallkit-color-inverse [&[data-selected]]:bg-(--tallkit-solid)', $html);
});

test('a colored segmented tab keeps its text readable on the dark selected surface', function () {
    $html = Blade::render('<tk:tab.group variant="segmented" color="indigo"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $this->assertStringContainsString('dark:[&[data-selected]]:text-(--tallkit-on-soft)', $html);
});

test('a colored line tab underlines in the fill shade, which keeps 3:1 in every palette', function () {
    $html = Blade::render('<tk:tab.group variant="line" color="yellow"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $this->assertStringContainsString('[&[data-selected]]:border-(--tallkit-fill)', $html);
    $this->assertStringNotContainsString('[&[data-selected]]:border-(--tallkit-solid)', $html);
});

test('vertical tabs put their borders on the inline end side, for right-to-left pages', function () {
    $tabs = fn (string $variant) => Blade::render('<tk:tab.group orientation="vertical" variant="'.$variant.'"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $line = $tabs('line');
    $this->assertStringContainsString('-me-px border-e-2', $line);
    $this->assertStringContainsString('flex-col border-e', $line);

    $default = $tabs('default');
    $this->assertStringContainsString('rounded-s-lg border border-e-0', $default);

    foreach ([$line, $default] as $html) {
        $this->assertDoesNotMatchRegularExpression('/[\s"](-mr-px|border-r(-\d)?|rounded-l-lg)[\s"]/', $html);
    }
});

test('the selected segmented tab is white on its dark surface, also in a popover', function () {
    $html = Blade::render('<tk:tab.group variant="segmented"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');

    $this->assertStringContainsString('dark:[&[data-selected]]:text-white', $html);
});
