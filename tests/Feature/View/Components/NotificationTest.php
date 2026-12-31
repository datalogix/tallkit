<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Blade;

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

test('notification panel tabs stay segmented under the inline variant of the notification', function () {
    $html = Blade::render('<tk:notification variant="inline" :items="[[\'id\' => 1, \'title\' => \'A\']]" />');

    preg_match_all('/<button[^>]*role="tab"[^>]*>/', $html, $tabs);

    $this->assertCount(2, $tabs[0]);

    foreach ($tabs[0] as $tab) {
        $this->assertStringContainsString('rounded-md', $tab);
        $this->assertStringNotContainsString('rounded-t-lg', $tab);
    }
});

test('notification bell shows 99+ past 99 unread and the full count in its name', function () {
    $items = fn (int $count) => collect(range(1, $count))->map(fn ($id) => ['id' => $id, 'title' => 'N'.$id])->all();
    $html = Blade::render('<tk:notification :items="$items" />', ['items' => $items(150)]);

    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*min-w-4[^"]*"[^>]*>99\+<\/span>/', $html);
    $this->assertStringContainsString('Notifications (150 unread)', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*\bw-4\b[^"]*"[^>]*>42<\/span>/', Blade::render('<tk:notification :items="$items" />', ['items' => $items(42)]));
});
