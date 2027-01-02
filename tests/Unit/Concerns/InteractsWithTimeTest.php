<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('parse date reads a date or a string, and gives null for anything else', function () {
    $date = new \DateTimeImmutable('2024-01-05 10:00:00');

    $this->assertSame('2024-01-05 10:00:00', TALLKit::parseDate($date)->format('Y-m-d H:i:s'));
    $this->assertSame('2024-01-05 10:00:00', TALLKit::parseDate('2024-01-05 10:00:00')->format('Y-m-d H:i:s'));
    $this->assertNull(TALLKit::parseDate(null));
    $this->assertNull(TALLKit::parseDate('  '));
    $this->assertNull(TALLKit::parseDate(true));
    $this->assertNull(TALLKit::parseDate(false));
    $this->assertNull(TALLKit::parseDate('not a date'));
});

test('relative time says how long ago a date is, in the app locale', function () {
    $this->travelTo('2024-01-05 10:00:00');

    $this->assertSame('just now', TALLKit::relativeTime('2024-01-05 10:00:00'));
    $this->assertSame('5 minutes ago', TALLKit::relativeTime(now()->subMinutes(5)));
    $this->assertSame('2 days from now', TALLKit::relativeTime('2024-01-07 10:00:00'));
    $this->assertNull(TALLKit::relativeTime(null));
    $this->assertNull(TALLKit::relativeTime('not a date'));

    app()->setLocale('pt_BR');

    $this->assertSame('há 5 minutos', TALLKit::relativeTime(now()->subMinutes(5)));
});

test('notification date reads created_at, then data.created_at, else now', function () {
    $this->travelTo('2024-01-05 10:00:00');

    $this->assertSame('2024-01-01', TALLKit::notificationDate(['created_at' => '2024-01-01'])->toDateString());
    $this->assertSame('2024-01-02', TALLKit::notificationDate(['data' => ['created_at' => '2024-01-02']])->toDateString());
    $this->assertSame('2024-01-05 10:00:00', TALLKit::notificationDate([])->toDateTimeString());
    $this->assertSame('2024-01-05 10:00:00', TALLKit::notificationDate(['created_at' => 'soon'])->toDateTimeString());
});

test('to milliseconds reads a duration as the script does', function (mixed $value, int|float|null $expected) {
    $this->assertSame($expected, TALLKit::toMilliseconds($value, null));
})->with([
    [300, 300],
    [1.5, 1.5],
    ['500', 500],
    ['500ms', 500],
    ['5s', 5000],
    [' 1.5 s ', 1500],
    ['2S', 2000],
    ['.5s', 500],
    ['10m', 10],
    ['-5s', 0],
    ['soon', null],
    ['', null],
    [null, null],
    [true, null],
    [[], null],
]);

test('to milliseconds falls back without a number', function () {
    $this->assertSame(0, TALLKit::toMilliseconds(null));
    $this->assertSame(5000, TALLKit::toMilliseconds('soon', 5000));
    $this->assertSame(5000, TALLKit::toMilliseconds(INF, 5000));
});

test('format elapsed as hours, minutes and seconds', function () {
    $this->assertSame('00:00:00', TALLKit::formatElapsed(-5));
    $this->assertSame('00:00:59', TALLKit::formatElapsed(59.9));
    $this->assertSame('01:23:45', TALLKit::formatElapsed(5025));
    $this->assertSame('26:00:01', TALLKit::formatElapsed(93601));
});

test('relative time falls back when carbon has no translation for the locale', function () {
    $this->travelTo('2024-01-05 10:00:00');
    app()->setLocale('jp');

    $this->assertSame('5 minutes ago', TALLKit::relativeTime(now()->subMinutes(5)));

    config(['app.fallback_locale' => 'pt_BR']);

    $this->assertSame('há 5 minutos', TALLKit::relativeTime(now()->subMinutes(5)));
});
