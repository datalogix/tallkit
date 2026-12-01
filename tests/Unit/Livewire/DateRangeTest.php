<?php

namespace TALLKit\Tests\Unit\Livewire;

use Carbon\Carbon;
use TALLKit\Livewire\DateRange;
use TALLKit\Livewire\DateRangePreset;

beforeEach(function () {
    Carbon::setTestNow('2024-05-15 10:30:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

dataset('constructors', fn () => array_map(fn (DateRangePreset $preset) => [$preset->value, $preset], array_filter(
    DateRangePreset::cases(),
    fn (DateRangePreset $preset) => ! in_array($preset, [DateRangePreset::AllTime, DateRangePreset::Custom], true),
)));

test('between normalizes to whole days', function () {
    $range = DateRange::between('2024-01-05 13:00', '2024-01-10 08:00');

    $this->assertSame('2024-01-05 00:00:00', $range->start()->format('Y-m-d H:i:s'));
    $this->assertSame('2024-01-10 23:59:59', $range->end()->format('Y-m-d H:i:s'));
    $this->assertTrue($range->hasStart());
    $this->assertTrue($range->hasEnd());
    $this->assertFalse($range->hasPreset());
    $this->assertNull($range->preset());
    $this->assertFalse($range->isAllTime());
});

test('between swaps reversed dates', function () {
    $range = DateRange::between('2024-01-10', '2024-01-05');

    $this->assertSame('2024-01-05 00:00:00', $range->start()->format('Y-m-d H:i:s'));
    $this->assertSame('2024-01-10 23:59:59', $range->end()->format('Y-m-d H:i:s'));
});

test('between without end', function () {
    $range = DateRange::between('2024-01-05 13:00');

    $this->assertSame('2024-01-05 00:00:00', $range->start()->format('Y-m-d H:i:s'));
    $this->assertNull($range->end());
    $this->assertFalse($range->hasEnd());
    $this->assertSame(
        ['2024-01-05 00:00:00', '2024-01-05 23:59:59'],
        array_map(fn ($date) => $date->format('Y-m-d H:i:s'), $range->bounds()),
    );
});

test('bounds with end', function () {
    $range = DateRange::between('2024-01-05', '2024-01-06');

    $this->assertSame(
        ['2024-01-05 00:00:00', '2024-01-06 23:59:59'],
        array_map(fn ($date) => $date->format('Y-m-d H:i:s'), $range->bounds()),
    );
});

test('between without start returns null', function () {
    $this->assertNull(DateRange::between(null, '2024-01-05'));
    $this->assertNull(DateRange::between('', '2024-01-05'));
    $this->assertNull(DateRange::between('not a date'));
});

test('parse date', function () {
    $this->assertNull(DateRange::parseDate(null));
    $this->assertNull(DateRange::parseDate('  '));
    $this->assertNull(DateRange::parseDate('not a date'));
    $this->assertInstanceOf(Carbon::class, DateRange::parseDate('2024-01-05'));
    $this->assertSame('2024-01-05', DateRange::parseDate(Carbon::parse('2024-01-05'))->format('Y-m-d'));
});

test('custom', function () {
    $range = DateRange::custom('2024-01-05', '2024-01-10');

    $this->assertSame(DateRangePreset::Custom, $range->preset());
    $this->assertTrue($range->hasPreset());
    $this->assertSame('2024-01-05', $range->start()->format('Y-m-d'));
    $this->assertSame('2024-01-10', $range->end()->format('Y-m-d'));
    $this->assertNull(DateRange::custom(null));
});

test('from preset rejects all time', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('::allTime($start)');

    DateRange::fromPreset(DateRangePreset::AllTime);
});

test('from preset rejects custom', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('::custom($start, $end)');

    DateRange::fromPreset(DateRangePreset::Custom);
});

test('named constructors', function (string $method, DateRangePreset $preset) {
    $range = DateRange::{$method}();
    [$start, $end] = $preset->dates();

    $this->assertInstanceOf(DateRange::class, $range);
    $this->assertSame($preset, $range->preset());
    $this->assertEquals($start, $range->start());
    $this->assertEquals($end, $range->end());
})->with('constructors');

test('all time', function () {
    $range = DateRange::allTime('2020-03-04 15:00');

    $this->assertTrue($range->isAllTime());
    $this->assertSame('2020-03-04 00:00:00', $range->start()->format('Y-m-d H:i:s'));
    $this->assertSame('2024-05-15 23:59:59', $range->end()->format('Y-m-d H:i:s'));
});

test('all time without a valid start starts today', function () {
    $range = DateRange::allTime('nope');

    $this->assertSame('2024-05-15 00:00:00', $range->start()->format('Y-m-d H:i:s'));
});

test('all time never starts after today', function () {
    $range = DateRange::allTime('2030-01-01');

    $this->assertSame('2024-05-15', $range->start()->format('Y-m-d'));
    $this->assertSame('2024-05-15', $range->end()->format('Y-m-d'));
});

test('json and string', function () {
    $this->assertSame('{"start":"2024-05-15","end":"2024-05-15","preset":"today"}', json_encode(DateRange::today()));
    $this->assertSame('{"start":"2000-01-01","end":"2024-05-15","preset":"allTime"}', json_encode(DateRange::allTime('2000-01-01')));
    $this->assertSame('2024-01-05/2024-01-10', (string) DateRange::between('2024-01-05', '2024-01-10'));
    $this->assertSame('2024-01-05', (string) DateRange::between('2024-01-05'));
});

test('setting a date drops the preset', function () {
    $this->assertNull(DateRange::today()->setStartDate('2024-01-01')->preset());
    $this->assertNull(DateRange::lastMonth()->setEndDate('2024-12-31')->preset());
});
