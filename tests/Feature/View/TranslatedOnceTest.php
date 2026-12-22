<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;

test('the pagination page tooltip is looked up once', function () {
    app('translator')->addLines(['*.Go to page :page' => 'P :page', '*.P 2' => 'TWICE'], 'en');

    $html = Blade::render('<tk:pagination :$paginator />', ['paginator' => new LengthAwarePaginator(range(1, 5), 50, 5)]);

    $this->assertStringContainsString('data-tallkit-tooltip="P 2"', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

// Each text with replacements is translated where it is built; the component it goes to must not look the result up again.
test('texts translated with replacements are looked up once', function (array $lines, string $blade, array $data, string $expected) {
    app('translator')->addLines(collect($lines)->mapWithKeys(fn ($line, $key) => ['*.'.$key => $line])->all(), 'en');

    $html = Blade::render($blade, $data);

    $this->assertStringContainsString($expected, $html);
    $this->assertStringNotContainsString('TWICE', $html);
})->with([
    'otp digits' => [
        ['Digit :n of :total' => 'D :n/:total', 'D 1/6' => 'TWICE'],
        '<tk:otp name="code" />',
        [],
        'aria-label="D 1/6"',
    ],
    'otp digit groups' => [
        ['Digit :n of :total' => 'D :n/:total', 'D 1/4' => 'TWICE'],
        '<tk:otp name="code" format="99-99" />',
        [],
        'aria-label="D 1/4"',
    ],
    'switcher trigger' => [
        ['Switch from :label' => 'From :label', 'From Acme & Co' => 'TWICE'],
        '<tk:switcher label="Acme &amp; Co" />',
        [],
        'aria-label="From Acme &amp; Co"',
    ],
    'file preview download' => [
        ['Download :name' => 'Get :name', 'Get report' => 'TWICE'],
        '<tk:file.preview url="https://example.com/report" />',
        [],
        'aria-label="Get report"',
    ],
    'avatar group overflow' => [
        [':count more' => ':count extra', '1 extra' => 'TWICE'],
        '<tk:avatar.group :items="$items" :max="1" />',
        ['items' => [['name' => 'Ana'], ['name' => 'Bia']]],
        'aria-label="1 extra"',
    ],
    'similar message' => [
        ['Do you want to create ":value" anyway?' => 'Create ":value"?', 'Create "Food"?' => 'TWICE'],
        '<tk:similar :items="[[\'id\' => 1, \'name\' => \'Foods\']]" value="Food" />',
        [],
        'Create &quot;Food&quot;?',
    ],
    'notification bell' => [
        ['Notifications (:count unread)' => 'N :count', 'N 2' => 'TWICE'],
        '<tk:notification :items="$items" />',
        ['items' => [['id' => 1, 'title' => 'A'], ['id' => 2, 'title' => 'B']]],
        'aria-label="N 2"',
    ],
]);
