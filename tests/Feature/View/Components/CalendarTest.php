<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('calendar grid is multiselectable for ranges and multiple', function () {
    $this->assertStringContainsString('aria-multiselectable="true"', Blade::render('<tk:calendar range />'));
    $this->assertStringContainsString('aria-multiselectable="true"', Blade::render('<tk:calendar multiple />'));
    $this->assertStringNotContainsString('aria-multiselectable', Blade::render('<tk:calendar />'));
    $this->assertStringContainsString('isInRange(day.iso)', Blade::render('<tk:calendar range />'));
});

test('calendar month aria label from the user is kept', function () {
    $html = Blade::render('<tk:calendar month:aria-label="Booking" />');

    $this->assertStringContainsString('aria-label="Booking"', $html);
    $this->assertStringNotContainsString('x-bind:aria-label="monthLabel', $html);
});

test('calendar hidden attributes are escaped once', function () {
    $html = Blade::render('<tk:calendar :hidden:data-x="$v" />', ['v' => 'A & B']);

    $this->assertStringContainsString('data-x="A &amp; B"', $html);
});

test('calendar weekdays and week numbers keep their contrast in a dark popover', function () {
    $html = Blade::render('<tk:calendar week-numbers />');

    $this->assertSame(2, substr_count($html, 'dark:[[popover]_&]:text-zinc-300'));
});

test('the calendar header wraps on a narrow screen', function () {
    $this->assertStringContainsString('flex flex-wrap items-center justify-between gap-2', Blade::render('<tk:calendar selectable-header week-numbers />'));
});
