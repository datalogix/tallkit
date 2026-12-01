<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Blade;

test('modal title zero names the dialog', function () {
    $html = Blade::render('<tk:modal name="m" title="0" />');

    $this->assertMatchesRegularExpression('/aria-labelledby="([^"]+)"/', $html);
    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);
});

test('modal with an empty title slot has no dangling reference', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:modal name="m">
            <x-slot:title>
                @if (false)
                    x
                @endif
            </x-slot:title>
            <x-slot:subtitle>
                @if (false)
                    y
                @endif
            </x-slot:subtitle>
            Body
        </tk:modal>
        BLADE);

    $this->assertStringNotContainsString('aria-labelledby', $html);
    $this->assertStringNotContainsString('aria-describedby', $html);
});

test('confirm is an alertdialog with overridable buttons', function () {
    $html = Blade::render('<tk:modal.confirm name="c" title="Sure?" cancel:label="Nope" />');

    $this->assertStringContainsString('role="alertdialog"', $html);
    $this->assertStringContainsString('Nope', $html);
    $this->assertStringContainsString('autofocus', $html);
});

test('notification item links a top level url', function () {
    $html = Blade::render('<tk:notification.item :notification="[\'id\' => 1, \'title\' => \'A\', \'url\' => \'https://example.com/a\']" />');

    $this->assertStringContainsString('href="https://example.com/a"', $html);
});

test('notification bell keeps its dot color and counts unread', function () {
    $items = [['id' => 1, 'title' => 'A'], ['id' => 2, 'title' => 'B']];

    $html = Blade::render('<tk:notification :items="$items" trigger:icon-dot:class="ring-2" />', ['items' => $items]);

    $this->assertMatchesRegularExpression('/class="[^"]*bg-blue-500![^"]*ring-2|class="[^"]*ring-2[^"]*bg-blue-500!/', $html);
    $this->assertStringContainsString('Notifications (2 unread)', $html);
});

test('notification panel title follows size and keeps header padding', function () {
    $tabs = Blade::render('<tk:notification.panel size="lg" section:header:class="px-9" />');
    $plain = Blade::render('<tk:notification.panel size="lg" :tabs="false" />');

    preg_match('/<h\d[^>]*class="([^"]*)"[^>]*>\s*Notifications/', $tabs, $tabsTitle);
    preg_match('/<h\d[^>]*class="([^"]*)"[^>]*>\s*Notifications/', $plain, $plainTitle);

    $this->assertSame($plainTitle[1] ?? null, $tabsTitle[1] ?? null);
    $this->assertStringContainsString('items-center', $tabs);
    $this->assertStringContainsString('px-9', $tabs);
});

test('notification item uses the notification id and dates over the ones in data', function () {
    $notification = (new DatabaseNotification)->forceFill([
        'id' => '9b1f-uuid',
        'data' => ['id' => 1042, 'title' => 'Order shipped', 'created_at' => '2020-01-01 00:00:00'],
        'created_at' => now(),
        'read_at' => null,
    ]);

    $html = Blade::render('<tk:notification.item :notification="$n" :actions="true" />', ['n' => $notification]);

    $this->assertStringContainsString('9b1f-uuid', $html);
    $this->assertStringNotContainsString('1042', $html);
    $this->assertStringNotContainsString('2020', $html);
});
