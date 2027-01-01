<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('group is labelled by its heading with unique ids', function () {
    $html = Blade::render('<tk:menu.group label="First" /><tk:menu.group label="Second" />');

    preg_match_all('/aria-labelledby="([^"]+)"/', $html, $matches);

    $this->assertCount(2, array_unique($matches[1]));

    foreach ($matches[1] as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }
});

test('choices render their role and value', function () {
    $radio = Blade::render('<tk:menu.choice-group type="radio" :items="[\'a\' => \'Alpha\']" value="a" />');
    $checkbox = Blade::render('<tk:menu.checkbox value="x" label="X" />');

    $this->assertStringContainsString('role="menuitemradio"', $radio);
    $this->assertStringContainsString('Alpha', $radio);
    $this->assertStringContainsString('role="menuitemcheckbox"', $checkbox);
    $this->assertMatchesRegularExpression('/value="x"|&quot;x&quot;|\'x\'/', $checkbox);
});

test('submenu keeps the rtl chevron with custom classes', function () {
    $html = Blade::render('<tk:menu.submenu label="More" icon-trailing:class="text-red-500"><tk:menu.item label="A" /></tk:menu.submenu>');

    $this->assertStringContainsString('rtl:rotate-180', $html);
    $this->assertStringContainsString('text-red-500', $html);
    $this->assertStringContainsString('data-keep-open', $html);
});

test('items separator becomes a separator not an attribute', function () {
    $html = Blade::render('<tk:menu :items="[[\'label\' => \'A\', \'separator\' => true], [\'label\' => \'B\']]" />');

    $this->assertDoesNotMatchRegularExpression('/\sseparator=/', $html);
    $this->assertStringContainsString('role="separator"', $html);
});

test('item data beats the item prefix', function () {
    $html = Blade::render('<tk:menu :items="[[\'label\' => \'A\', \'href\' => \'/a\'], [\'label\' => \'B\']]" item:href="/default" />');

    $this->assertStringContainsString('href="/a"', $html);
    $this->assertStringContainsString('href="/default"', $html);
    $this->assertSame(1, substr_count($html, 'href="/default"'));

    foreach (['nav', 'breadcrumb'] as $component) {
        $html = Blade::render("<tk:{$component} :items=\"[['label' => 'A', 'href' => '/a'], ['label' => 'B']]\" item:href=\"/default\" />");

        $this->assertStringContainsString('href="/a"', $html, $component);
    }
});

test('separator label zero is content', function () {
    $html = Blade::render('<tk:menu.separator label="0" />');

    $this->assertStringNotContainsString('my-[.4rem] h-px', $html);
    $this->assertStringContainsString('0', $html);
});

test('checkbox group renders checkbox items with its value', function () {
    $html = Blade::render('<tk:menu.checkbox.group label="Columns" :items="[\'a\' => \'Alpha\', \'b\' => \'Beta\']" :value="[\'a\']" />');

    $this->assertSame(2, substr_count($html, 'role="menuitemcheckbox"'));
    $this->assertStringNotContainsString('menuitemradio', $html);
    $this->assertStringContainsString('value\\u0022:[\\u0022a\\u0022]', $html);
    $this->assertMatchesRegularExpression('/aria-labelledby="([^"]+)".*id="\1"[^>]*>\s*Columns/s', $html);
});

test('radio group renders radio items with a single value', function () {
    $html = Blade::render('<tk:menu.radio.group :items="[\'a\' => \'Alpha\', \'b\' => \'Beta\']" value="a" />');

    $this->assertSame(2, substr_count($html, 'role="menuitemradio"'));
    $this->assertStringNotContainsString('menuitemcheckbox', $html);
    $this->assertStringContainsString('value\\u0022:\\u0022a\\u0022', $html);
});

test('radio written by hand is a checked radio item', function () {
    $html = Blade::render('<tk:menu.radio.group><tk:menu.radio value="x" label="X" checked /></tk:menu.radio.group>');

    $this->assertMatchesRegularExpression('/role="menuitemradio"[^<]*x-data="menuRadio\(true\)"[^<]*value="x"/', $html);
});

test('menu heading and trailing icon keep their contrast on the popover surface', function () {
    $html = Blade::render('<tk:menu><tk:menu.heading>Group</tk:menu.heading><tk:menu.item icon-trailing="mdi:chevron-right">Item</tk:menu.item></tk:menu>');

    $this->assertStringContainsString('dark:text-[color:var(--tallkit-subtle-dark,var(--color-zinc-400))]', $html);
    $this->assertStringContainsString('[--tallkit-subtle-dark:var(--color-zinc-300)]', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*text-zinc-500 dark:text-zinc-400 \[\[data-tallkit-icon\]:hover_/', $html);
});

test('prepend and append stay outside the menu role', function () {
    $html = Blade::render('<tk:menu aria-label="Account"><x-slot:prepend><p id="pre">Maria</p></x-slot:prepend><tk:menu.item>Profile</tk:menu.item><x-slot:append><p id="post">v2</p></x-slot:append></tk:menu>');

    $this->assertSame(1, substr_count($html, 'role="menu"'));
    $this->assertMatchesRegularExpression('/data-tallkit-menu="[^"]*"[^>]*>\s*<p id="pre">Maria<\/p>\s*<div[^<]*role="menu"\s*>.*Profile.*<\/div>\s*<p id="post">/s', $html);
    $this->assertMatchesRegularExpression('/<div\s+aria-label="Account"[^<]*role="menu"/', $html);
    $this->assertSame(1, substr_count($html, 'aria-label="Account"'));

    $plain = Blade::render('<tk:menu><tk:menu.item>Profile</tk:menu.item></tk:menu>');
    $this->assertMatchesRegularExpression('/role="menu"[^>]*data-tallkit-menu|data-tallkit-menu[^>]*role="menu"/', $plain);
});

test('subtle text reads on the dark popover surface, also in a menu shown in place', function () {
    $subtle = 'dark:[:where(&)]:text-[color:var(--tallkit-subtle-dark,var(--color-zinc-400))]';

    $menu = Blade::render('<tk:menu><tk:menu.heading>Group</tk:menu.heading><tk:menu.item suffix="Pro">Billing</tk:menu.item></tk:menu>');
    $this->assertStringContainsString('[--tallkit-subtle-dark:var(--color-zinc-300)]', $menu);
    $this->assertStringContainsString($subtle, $menu);
    $this->assertStringContainsString('dark:text-[color:var(--tallkit-subtle-dark,var(--color-zinc-400))]', Blade::render('<tk:menu.heading>Group</tk:menu.heading>'));
    $this->assertStringContainsString($subtle, Blade::render('<tk:notification.list :items="[]" />'));
});
