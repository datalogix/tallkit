<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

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

test('dropdown button leaves popup aria to the script', function () {
    $html = Blade::render('<tk:dropdown.button :arrow="false" label="Open" />');

    $this->assertStringNotContainsString('aria-haspopup', $html);
    $this->assertStringNotContainsString('<svg', $html);
});

test('popover panel is focusable by script', function () {
    $this->assertStringContainsString('tabindex="-1"', Blade::render('<tk:popover>Panel</tk:popover>'));
});

test('command modal shows default trigger for a slot without content', function () {
    $html = Blade::render('<tk:command.modal trigger:class="trigger-x">{{-- note --}}</tk:command.modal>');

    $this->assertStringContainsString('Search', $html);
    $this->assertStringContainsString('trigger-x', $html);

    $custom = Blade::render('<tk:command.modal :focus-on-open="false" :close-on-select="false"><button>Mine</button></tk:command.modal>');

    $this->assertStringContainsString('Mine', $custom);
    $this->assertStringNotContainsString('x-on:opened', $custom);
    $this->assertStringNotContainsString('x-on:selected', $custom);
});

test('command modal default trigger shows its shortcut', function () {
    $html = Blade::render('<tk:command.modal shortcut="mod.k" />');

    $this->assertMatchesRegularExpression('/<kbd[^>]*>.*⌘K.*Ctrl K.*<\/kbd>/s', $html);
    $this->assertStringContainsString('mod.k', $html);

    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal shortcut="mod.k" trigger:kbd="" />'));
    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal />'));
    $this->assertStringNotContainsString('<kbd', Blade::render('<tk:command.modal shortcut="mod.k"><button>Mine</button></tk:command.modal>'));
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

test('button menu is a ghost icon button that opens the items', function () {
    $html = Blade::render('<tk:button.menu menu:class="xx-menu" :items="[[\'label\' => \'Edit\']]" />');

    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="More options"/', $html);
    $this->assertMatchesRegularExpression('/xx-menu[^"]*"[^<]*role="menu"/', $html);
    $this->assertMatchesRegularExpression('/role="menuitem"[^<]*>.*Edit/s', $html);
});

test('button menu with a label has no tooltip', function () {
    $html = Blade::render('<tk:button.menu label="Actions" />');

    $this->assertStringNotContainsString('More options', $html);
    $this->assertStringContainsString('Actions', $html);
});

test('avatar menu shows the avatar in the button and the profile in the menu', function () {
    $html = Blade::render('<tk:avatar.menu name="Ada Lovelace" :items="[[\'label\' => \'Sign out\', \'href\' => \'/logout\']]" />');

    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Account menu"[^>]*>\s*<span[^>]*aria-label="Ada Lovelace"/', $html);
    $this->assertMatchesRegularExpression('/role="menu".*Ada Lovelace.*role="separator".*href="\/logout"/s', $html);
});

test('avatar menu with a profile shows it in the button only', function () {
    $html = Blade::render('<tk:avatar.menu name="Ada Lovelace" profile />');

    $this->assertStringNotContainsString('Account menu', $html);
    $this->assertSame(1, substr_count($html, 'Ada Lovelace'));
    $this->assertStringNotContainsString('role="separator"', $html);
});

test('appearance menu without items gives its attributes to the toggle', function () {
    $html = Blade::render('<tk:appearance.menu class="xx-root" toggle:class="xx-toggle" />');

    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*xx-root[^"]*xx-toggle/', $html);
});

test('appearance menu with items keeps its attributes on the menu', function () {
    $html = Blade::render('<tk:appearance.menu class="xx-root" control="toggle" toggle:class="xx-toggle" :items="[[\'label\' => \'Profile\']]" />');

    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*xx-toggle/', $html);
    $this->assertDoesNotMatchRegularExpression('/class="[^"]*xx-root[^"]*xx-toggle/', $html);
    $this->assertStringContainsString('xx-root', $html);
});

test('appearance menu item keeps the menu open and holds the selector', function () {
    $html = Blade::render('<tk:menu><tk:appearance.menu-item selector:class="xx-selector" /></tk:menu>');

    $this->assertMatchesRegularExpression('/<div[^<]*role="menuitem"[^<]*data-keep-open/', $html);
    $this->assertMatchesRegularExpression('/Theme\s*<\/span>\s*<div\s'.TALLKit::dataKey('button-group').'/', $html);
    $this->assertMatchesRegularExpression('/xx-selector[^"]*"[^<]*role="radiogroup"/', $html);
});

test('switcher renders the title as a heading button that opens a searchable list', function () {
    $this->get('/clients/1');

    $html = Blade::render('<tk:switcher label="Acme Inc." :items="$items" />', [
        'items' => [
            ['label' => 'Acme Inc.', 'href' => '/clients/1'],
            ['label' => 'Globex', 'href' => '/clients/2'],
        ],
    ]);

    $this->assertMatchesRegularExpression('/<h1[^>]*>\s*<button[^>]*aria-label="Switch from Acme Inc\."/s', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*min-h-11[^>]*data-tallkit-control/s', $html);
    $this->assertStringContainsString(':aria-expanded="opened"', $html);
    $this->assertStringContainsString('data-keep-open', $html);
    $this->assertStringContainsString('x-on:selected="close()"', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*role="combobox"[^>]*autofocus/s', $html);
    $this->assertMatchesRegularExpression('/role="listbox"[^>]*>|aria-label="Acme Inc\."/', $html);
    $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
    $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    $this->assertMatchesRegularExpression('/<a[^>]*wire:navigate=""[^>]*href="\/clients\/2"/s', $html);
    $this->assertMatchesRegularExpression('/aria-selected="true".*href="\/clients\/1".*<svg.*href="\/clients\/2"/s', $html);
});

test('switcher takes its level, label, arrow and items written by hand', function () {
    $html = Blade::render('<tk:switcher label="Project" level="2" aria-label="Change project" :arrow="false" trigger:class="trigger-x" item:class="item-x"><tk:switcher.item href="/projects/9" current>Mine</tk:switcher.item><tk:switcher.item href="/projects/8" :current="false" /></tk:switcher>');

    $this->assertMatchesRegularExpression('/<h2[^>]*>\s*<button[^>]*aria-label="Change project"/s', $html);
    $this->assertStringContainsString('trigger-x', $html);
    $this->assertStringNotContainsString('item-x', $html);
    $this->assertStringNotContainsString('rotate-180', $html);
    $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
    $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    $this->assertStringContainsString('Mine', $html);
});

test('switcher item marks the current record whatever the query, unless asked to match it', function () {
    $this->get('/clients/1?tab=notes');

    $this->assertStringContainsString('aria-current="page"', Blade::render('<tk:switcher.item href="/clients/1?tab=invoices" label="Acme" />'));
    $this->assertStringNotContainsString('aria-current', Blade::render('<tk:switcher.item href="/clients/1?tab=invoices" match-query label="Acme" />'));
    $this->assertStringNotContainsString('aria-current', Blade::render('<tk:switcher.item href="/clients/12" label="Initech" />'));
});
