<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('items render as rows, grouped on one surface', function () {
    $html = Blade::render('<tk:item.group><tk:item title="Email" description="a@b.c"><x-slot:actions><tk:button>Edit</tk:button></x-slot:actions></tk:item><tk:item title="Password" /></tk:item.group>');

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-item-group[^>]*class="[^"]*divide-y/', $html);
    $this->assertSame(2, substr_count($html, 'data-tallkit-item="data-tallkit-item"'));
    $this->assertStringContainsString('Edit', $html);
});

test('a linked item stretches its title link over the row and keeps its actions above it', function () {
    $html = Blade::render('<tk:item.group><tk:item href="/tasks/1" title="Fix <b>" description="Due" title:class="custom" actions:class="end"><x-slot:actions><tk:badge>2h</tk:badge></x-slot:actions></tk:item></tk:item.group>');

    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*relative min-h-11[^"]*hover:bg-zinc-50[^"]*"[^>]*data-tallkit-item/', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*class="[^"]*after:absolute after:inset-0[^"]*custom"[^>]*wire:navigate[^>]*href="\/tasks\/1"[^>]*data-tallkit-item-link/', $html);
    $this->assertStringContainsString('Fix &lt;b&gt;', $html);
    $this->assertStringNotContainsString('Fix &amp;lt;', $html);
    $this->assertMatchesRegularExpression('/<div\s+class="[^"]*:z-10 end"\s*>/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*href=/', $html);
});

test('a read state of false marks the item unread, with a dot and the word for screen readers, after its actions', function () {
    $html = Blade::render('<tk:item href="/n/1" title="New request" title:class="custom" bullet:class="extra" :read="false"><x-slot:actions><tk:badge>2h</tk:badge></x-slot:actions></tk:item>');

    $this->assertMatchesRegularExpression('/2h.*<span\s+class="block shrink-0 rounded-full bg-accent[^"]*extra"\s+aria-hidden="true"\s*><\/span>\s*<span\s+id="(tallkit-item-state-\d+)"\s+class="sr-only"\s*>\(unread\)<\/span>/s', $html);
    $this->assertStringContainsString('data-tallkit-item-unread', $html);
    $this->assertStringNotContainsString('bullet:', $html);
    $this->assertStringNotContainsString('font-normal', $html);
});

test('an item without a read state (left out or null), or read, has no dot', function () {
    $none = Blade::render('<tk:item title="New request" />');
    $null = Blade::render('<tk:item title="New request" :read="null" />');
    $read = Blade::render('<tk:item title="New request" read />');
    $readAt = Blade::render('<tk:item title="New request" :read="now()->subHours(2)" />');
    $unparsable = Blade::render('<tk:item title="New request" read="yes" />');

    $this->assertStringNotContainsString('sr-only', $none);
    $this->assertStringNotContainsString('font-normal', $none);
    $this->assertSame($none, $null);
    $this->assertStringNotContainsString('bg-accent', $read);
    $this->assertStringContainsString('font-normal', $read);
    $this->assertStringNotContainsString('sr-only', $read);
    $this->assertMatchesRegularExpression('/<span\s+class="sr-only"\s*>\(read 2 hours ago\)<\/span>/', $readAt);
    $this->assertStringNotContainsString('sr-only', $unparsable);
    $this->assertStringNotContainsString('aria-describedby', $readAt);
});

test('a linked row, or a row with an action, points its title at the read state, which screen readers then read with it', function () {
    $linked = Blade::render('<tk:item href="/n/1" title="New request" title:aria-describedby="hint" :read="false" />');
    $acting = Blade::render('<tk:item wire:click="open(1)" title="New request" :read="now()->subHours(2)" />');

    preg_match('/<span\s+id="([^"]+)"\s+class="sr-only"\s*>\(unread\)/', $linked, $unread);
    $this->assertMatchesRegularExpression('/<a[^>]*aria-describedby="hint '.$unread[1].'"/', $linked);

    preg_match('/<span\s+id="([^"]+)"\s+class="sr-only"\s*>\(read 2 hours ago\)/', $acting, $read);
    $this->assertMatchesRegularExpression('/<button[^>]*wire:click="open\(1\)"[^>]*aria-describedby="'.$read[1].'"/', $acting);
    $this->assertNotSame($unread[1], $read[1]);
});

test('a read state given as a number marks the row read, without taking it for a timestamp', function () {
    $html = Blade::render('<tk:item title="New request" :read="1700000000" />');

    $this->assertStringContainsString('font-normal', $html);
    $this->assertStringNotContainsString('sr-only', $html);
    $this->assertStringNotContainsString('2023', $html);
});

test('read-action puts a mark as read button in place of the dot of an unread item', function () {
    $html = Blade::render('<tk:item href="/n/1" title="New request" :read="false" read-action="markAsRead(1)" read:class="extra" />');
    $read = Blade::render('<tk:item href="/n/1" title="New request" read read-action="markAsRead(1)" />');

    $this->assertStringContainsString('group/item', $html);
    $this->assertStringContainsString('wire:click="markAsRead(1)"', $html);
    $this->assertStringContainsString('group-hover/item:hidden', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*extra/', $html);
    $this->assertStringNotContainsString('read:class', $html);
    $this->assertStringNotContainsString('markAsRead', $read);
});

test('the mark as read button stops its click, so the action left on a row without a title does not run too', function () {
    $html = Blade::render('<tk:item wire:click="open(1)" :read="false" read-action="markAsRead(1)" />');

    $this->assertMatchesRegularExpression('/<div\s+class="[^"]*group\/item[^"]*"[^>]*wire:click="open\(1\)"/', $html);
    $this->assertMatchesRegularExpression('/wire:click="markAsRead\(1\)"[^\n]*x-on:click.stop=""/', $html);
});

test('an item without a link has no link state, and an external link skips wire:navigate', function () {
    $plain = Blade::render('<tk:item title="Email" />');
    $external = Blade::render('<tk:item href="https://example.com" target="_blank" title="Docs" />');

    $this->assertStringNotContainsString('min-h-11', $plain);
    $this->assertStringNotContainsString('<a', $plain);
    $this->assertMatchesRegularExpression('/<a[^>]*target="_blank"[^>]*href="https:\/\/example.com"/', $external);
    $this->assertStringNotContainsString('wire:navigate', $external);
});

test('a linked item sends current and confirm to its title link', function () {
    $current = Blade::render('<tk:item href="/tasks" current title="Tasks" />');
    $confirm = Blade::render('<tk:item href="/tasks/1" confirm="Leave?" title="Fix" />');

    $this->assertMatchesRegularExpression('/<a[^>]*aria-current="page"/', $current);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*aria-current=/', $current);
    $this->assertMatchesRegularExpression('/<a[^>]*x-on:click\.prevent="\$tallkit\.confirm/', $confirm);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*confirm=/', $confirm);
});

test('an item with an action stretches its title button over the row and keeps its actions above it', function () {
    $html = Blade::render('<tk:item.group><tk:item wire:click.prevent="markRead(1)" title="Fix <b>" title:class="custom"><x-slot:actions><tk:button wire:click="remove">Remove</tk:button></x-slot:actions></tk:item></tk:item.group>');
    $action = Blade::render('<tk:item action="open(1)" title="Open" />');

    $this->assertMatchesRegularExpression('/relative min-h-11[^"]*hover:bg-zinc-50[^"]*" data-tallkit-item="data-tallkit-item"\s*>/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*cursor-pointer[^"]*after:absolute after:inset-0[^"]*custom"[^>]*type="button"[^>]*wire:click\.prevent="markRead\(1\)"[^>]*data-tallkit-item-link/', $html);
    $this->assertStringContainsString('Fix &lt;b&gt;', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*wire:click/', $html);
    $this->assertMatchesRegularExpression('/:z-10"\s*>\s*<button[^"]*"[^"]*"[^>]*wire:click="remove"/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*wire:click="open\(1\)"[^>]*data-tallkit-item-link/', $action);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*action=/', $action);
});

test('an item with an action sends confirm to its title button, and without a title keeps the action on the row', function () {
    $confirm = Blade::render('<tk:item wire:click="remove(1)" confirm="Remove?" title="Fix" />');
    $untitled = Blade::render('<tk:item wire:click="open" description="No title" />');

    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="\$tallkit\.confirm\([^"]*\$wire\.remove\(1\)/', $confirm);
    $this->assertStringNotContainsString('wire:click', $confirm);
    $this->assertMatchesRegularExpression('/" data-tallkit-item="data-tallkit-item" wire:click="open"\s*>/', $untitled);
    $this->assertStringNotContainsString('min-h-11', $untitled);
    $this->assertStringNotContainsString('<button', $untitled);
});

test('an empty item group renders an empty state', function () {
    $this->assertStringContainsString('No records found', Blade::render('<tk:item.group />'));
    $this->assertStringContainsString('No tasks', Blade::render('<tk:item.group empty="No tasks" />'));
    $this->assertStringContainsString('<p>Nothing</p>', Blade::render('<tk:item.group><x-slot:empty><p>Nothing</p></x-slot:empty></tk:item.group>'));
    $this->assertSame('', trim(Blade::render('<tk:item.group :empty="false" />')));
});

test('sortable item group gives each keyed row a handle and reports the order', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:item.group sortable>
            <tk:item key="a" title="Email" icon="mdi:star" />
            <tk:item :key="2" title="Password" />
            <tk:item title="Fixed" />
        </tk:item.group>
    BLADE);

    $this->assertStringContainsString('x-data="sortableList(', $html);
    $this->assertStringContainsString('x-sort="sorted($item)"', $html);
    $this->assertStringContainsString('x-sort:config="{ draggable: &#039;[data-tallkit-sortable-item]&#039;, animation: matchMedia(&#039;(prefers-reduced-motion: reduce)&#039;).matches ? 0 : 150 }"', $html);
    $this->assertStringContainsString('data-tallkit-sortable="data-tallkit-sortable"', $html);
    $this->assertStringContainsString("x-sort:item=\"'a'\"", $html);
    $this->assertStringContainsString("x-sort:item=\"'2'\"", $html);
    $this->assertSame(2, substr_count($html, 'x-sort:handle="x-sort:handle"'));
    $this->assertSame(2, substr_count($html, 'data-tallkit-sortable-handle="'));
    $this->assertStringContainsString('aria-label="Move Email"', $html);
    $this->assertStringContainsString('aria-label="Move Password"', $html);
    $this->assertStringContainsString('data-tallkit-sortable-name="Email"', $html);
    $this->assertStringContainsString('aria-pressed="false"', $html);
    $this->assertStringContainsString('aria-description="Press Space to grab the row', $html);
    $this->assertStringContainsString('\u0022:name grabbed, position :position of :total.', $html);
    $this->assertStringNotContainsString('data-tallkit-sortable-field', $html);
    // The handle sits in the icon slot, which must not hide it from screen readers.
    $this->assertDoesNotMatchRegularExpression('/aria-hidden="true"[^>]*>\s*<button/', $html);
});

test('sortable item group in portuguese', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:item.group sortable><tk:item key="a" title="Email" /></tk:item.group>');

    $this->assertStringContainsString('aria-label="Mover E-mail"', $html);
    $this->assertStringContainsString('aria-description="Pressione Espaço', $html);
});

test('sortable item group binds the order to a model through a hidden field', function () {
    $html = Blade::render('<tk:item.group sortable x-model="order"><tk:item key="a" title="A" /></tk:item.group>');

    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+data-tallkit-sortable-field="data-tallkit-sortable-field" x-model="order"/', $html);
    $this->assertLessThan(strpos($html, 'data-tallkit-item="'), strpos($html, 'data-tallkit-sortable-field'));
    $this->assertSame(1, substr_count($html, 'x-model="order"'));
});

test('sortable item group in a form sends one input per key and restores the old order', function () {
    $html = Blade::render('<tk:item.group sortable name="steps"><tk:item key="a" title="A" /><tk:item key="b" title="B" /></tk:item.group>');

    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+data-tallkit-sortable-field="data-tallkit-sortable-field"\s*\/>/', $html);
    $this->assertMatchesRegularExpression('/<template x-for="key in value">\s*<input\s+type="hidden"\s+name="steps\[\]"\s+:value="key"/', $html);
    $this->assertStringContainsString('\u0022named\u0022:true,\u0022old\u0022:[]', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*name="steps"/', $html);

    withOldInput(['form' => ['steps' => ['b', 'a', ['x'], '']]]);

    $html = Blade::render('<tk:item.group sortable field:name="form[steps][]"><tk:item key="a" title="A" /></tk:item.group>');
    $this->assertStringContainsString('name="form[steps][]"', $html);
    $this->assertStringContainsString('\u0022old\u0022:[\u0022b\u0022,\u0022a\u0022]', $html);

    $this->assertStringNotContainsString('<template', Blade::render('<tk:item.group sortable><tk:item key="a" title="A" /></tk:item.group>'));
    $this->assertStringContainsString('name="steps"', Blade::render('<tk:item.group name="steps"><tk:item key="a" title="A" /></tk:item.group>'));
});

test('item outside a sortable group has no handle, even with a key', function () {
    $html = Blade::render('<tk:item.group><tk:item key="a" title="A" /></tk:item.group>');

    $this->assertStringNotContainsString('x-sort', $html);
    $this->assertStringNotContainsString('data-tallkit-sortable', $html);
    $this->assertStringNotContainsString('<button', $html);
});

test('sortable rows that link keep their handle above the stretched link', function () {
    $html = Blade::render('<tk:item.group sortable="true"><tk:item key="a" title="A" href="/a" handle:class="opacity-50" /></tk:item.group>');

    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*relative z-10[^"]*opacity-50/', $html);
    $this->assertStringContainsString('href="/a"', $html);
});

test('sortable row keeps an icon slot after its handle, hidden from screen readers', function () {
    $html = Blade::render('<tk:item.group sortable><tk:item key="a" title="Ana"><x-slot:icon><img src="https://example.com/a.png" alt=""></x-slot:icon></tk:item></tk:item.group>');

    $this->assertMatchesRegularExpression('/<\/button>\s*<span aria-hidden="true"><img src="https:\/\/example.com\/a.png" alt=""><\/span>/', $html);
});
