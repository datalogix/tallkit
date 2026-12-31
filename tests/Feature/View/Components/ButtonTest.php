<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('button with an empty badge stays square', function () {
    foreach (['false', "''", 'null'] as $badge) {
        $html = Blade::render('<tk:button icon="bell" :badge="'.$badge.'" tooltip="Alerts" />');

        $this->assertStringContainsString('w-10', $html, $badge);
    }

    $this->assertStringNotContainsString('w-10', Blade::render('<tk:button icon="bell" badge="3" tooltip="Alerts" />'));
});

test('button loading indicator is phrasing content', function () {
    $html = Blade::render('<tk:button type="submit">Save</tk:button>');

    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-button-loading-indicator/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*data-tallkit-button-loading-indicator/', $html);
});

test('a button with confirm asks before its action', function () {
    $html = Blade::render('<tk:button confirm="Can\'t undo?" action="delete(1)" x-on:click="done = true" label="Delete" />');

    $this->assertStringContainsString('x-data=""', $html);
    $this->assertStringContainsString('x-on:click="$tallkit.confirm(', $html);
    $this->assertStringContainsString('Can\\\\u0027t undo?', $html);
    $this->assertStringContainsString("(() => { Alpine.evaluate(\$el, 'done = true', { scope: { \$event }, params: [\$event] }); \$wire.delete(1) })()", $html);
    $this->assertStringNotContainsString('wire:click', $html);
    $this->assertStringContainsString('wire:target="delete(1)"', $html);
});

test('a confirm action is escaped as text', function () {
    $html = Blade::render('<tk:button confirm :action="$action" label="Find" />', ['action' => 'find(\'x" onfocus="alert(1)\')']);

    $this->assertStringNotContainsString('onfocus="alert', $html);
    $this->assertStringContainsString('$wire.find(&#039;x&quot; onfocus=&quot;alert(1)&#039;)', $html);
});

test('a confirm takes over clicks with modifiers and keeps prevent and stop', function () {
    $html = Blade::render('<tk:button confirm wire:click.prevent="delete" x-on:click.stop="remove" label="Delete" />');

    $this->assertStringContainsString('x-on:click.prevent.stop="$tallkit.confirm(', $html);
    $this->assertStringContainsString("Alpine.evaluate(\$el, 'remove'", $html);
    $this->assertStringContainsString('$wire.delete()', $html);
    $this->assertStringNotContainsString('wire:click', $html);
    $this->assertStringNotContainsString('x-on:click.stop=', $html);
    $this->assertStringContainsString('x-on:click.outside="open = false"', Blade::render('<tk:button confirm action="save" x-on:click.outside="open = false" label="Save" />'));
});

test('a confirm reaches wire click and a call without parentheses', function () {
    $this->assertStringContainsString('$wire.$refresh()', Blade::render('<tk:button confirm wire:click="$refresh" label="Reload" />'));
    $this->assertStringNotContainsString('wire:click', Blade::render('<tk:button confirm wire:click="$refresh" label="Reload" />'));
    $this->assertStringContainsString('$wire.save()', Blade::render('<div x-data="{}"><tk:button confirm action="save" label="Save" /></div>'));
    $this->assertStringNotContainsString('x-data=""', Blade::render('<tk:button confirm x-data="{ a: 1 }" action="save" label="Save" />'));
});

test('a danger button or menu item asks with a danger look', function () {
    $this->assertStringContainsString('danger\\u0022:true', Blade::render('<tk:button variant="danger" confirm action="delete" label="Delete" />'));
    $this->assertStringContainsString('danger\\u0022:true', Blade::render('<tk:menu.item variant="danger" confirm="Sure?" action="delete">Delete</tk:menu.item>'));
    $this->assertStringContainsString('danger\\u0022:false', Blade::render('<tk:button confirm action="save" label="Save" />'));
});

test('a submit button with confirm submits once confirmed', function () {
    $html = Blade::render('<tk:button type="submit" confirm label="Send" />');

    $this->assertStringContainsString('x-on:click.prevent="$tallkit.confirm(', $html);
    $this->assertStringContainsString('$el.form?.requestSubmit($el)', $html);
});

test('without confirm nothing asks', function () {
    $html = Blade::render('<tk:button action="save" label="Save" />');

    $this->assertStringNotContainsString('$tallkit.confirm', $html);
    $this->assertStringContainsString('wire:click="save"', $html);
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

test('a confirm given already translated asks with that text', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = html_entity_decode(Blade::render('<tk:button :confirm="TALLKit::translated(\'A\')" action="go" label="Go" />'), ENT_QUOTES);

    $this->assertStringContainsString('\u0022message\u0022:\u0022A\u0022', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('color accent or inverse alone is the variant of the same name', function () {
    foreach (['accent', 'inverse'] as $value) {
        $this->assertSame(
            Blade::render('<tk:button variant="'.$value.'">Go</tk:button>'),
            Blade::render('<tk:button color="'.$value.'">Go</tk:button>'),
        );
    }

    $this->assertStringContainsString('[:where(&)]:bg-[var(--color-accent)]', Blade::render('<tk:button color="accent">Go</tk:button>'));
});

test('color accent or inverse with a variant is that variant in the palette', function () {
    $html = Blade::render('<tk:button variant="ghost" color="accent">Go</tk:button>');

    $this->assertStringContainsString('tallkit-color-accent', $html);
    $this->assertStringContainsString('[:where(&)]:text-(--tallkit-text)', $html);
    $this->assertStringContainsString('tallkit-color-inverse', Blade::render('<tk:button variant="outline" color="inverse">Go</tk:button>'));
    $this->assertStringNotContainsString('tallkit-color-', Blade::render('<tk:button variant="accent" color="accent">Go</tk:button>'));
});

test('inverse surfaces flip the scheme of their content instead of restyling the buttons inside', function () {
    expect(Blade::render('<tk:button variant="primary" label="Save" />'))->not->toContain('tallkit-primary')
        ->and(Blade::render('<tk:button variant="outline" label="Save" />'))->not->toContain('tallkit-outline')
        ->and(Blade::render('<tk:card color="inverse">x</tk:card>'))->toContain('tallkit-scheme-inverse')->not->toMatch('/[\s"]tallkit-frame[\s"]/')
        ->and(Blade::render('<tk:header variant="accent">x</tk:header>'))->toContain('tallkit-frame-accent tallkit-scheme-inverse');
});

test('soft button is the filled one', function () {
    foreach (['', ' color="teal"', ' href="/x"', ' color="inverse"'] as $extra) {
        $this->assertSame(
            Blade::render('<tk:button variant="filled" label="Save"'.$extra.' />'),
            Blade::render('<tk:button variant="soft" label="Save"'.$extra.' />'),
            $extra,
        );
    }
});

test('an icon-only button and the icon of any button keep their size in a squeezed row', function () {
    $square = Blade::render('<tk:button icon="mdi:bell" aria-label="Notifications" />');
    $labeled = Blade::render('<tk:button icon="mdi:plus" label="New" />');

    $this->assertStringContainsString('[:where(&)]:shrink-0', $square);
    $this->assertStringNotContainsString('[:where(&)]:shrink-0', $labeled);
    $this->assertStringContainsString('[&_[data-tallkit-icon]]:shrink-0', $labeled);
});

test('an inverse button keeps its text readable on hover', function () {
    $html = Blade::render('<tk:button variant="inverse">Go</tk:button>');

    $this->assertStringContainsString(':hover:bg-zinc-600 ', $html);
    $this->assertStringContainsString(':hover:bg-zinc-300 ', $html);
    $this->assertStringNotContainsString('bg-zinc-600/75', $html);
    $this->assertStringNotContainsString('bg-zinc-300/75', $html);
});

test('a button group is a group unless it says otherwise', function () {
    $this->assertMatchesRegularExpression('/<div\b[^>]*role="group"[^>]*data-tallkit-button-group|<div\b[^>]*data-tallkit-button-group[^>]*role="group"/', Blade::render('<tk:button.group><tk:button label="A" /></tk:button.group>'));
    $this->assertStringContainsString('role="toolbar"', Blade::render('<tk:button.group role="toolbar"><tk:button label="A" /></tk:button.group>'));
    $this->assertStringNotContainsString('role="group"', Blade::render('<tk:appearance.selector />'));
});
