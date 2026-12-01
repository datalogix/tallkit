<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;
use TALLKit\Livewire\DateRangePreset;

test('trigger is labelled by the label and the date or by its own aria label', function () {
    foreach (['date-picker', 'time-picker'] as $picker) {
        $labelled = tags(Blade::render("<tk:{$picker} name=\"d\" id=\"d\" label=\"0\" />"));
        $unlabelled = tags(Blade::render("<tk:{$picker} name=\"d\" :label=\"false\" trigger:aria-label=\"Birthday\" />"));

        $this->assertStringContainsString('aria-labelledby="d-label d-value"', $labelled, $picker);
        $this->assertMatchesRegularExpression('/<button(?=[^>]*aria-label="Birthday")(?![^>]*aria-labelledby)/', $unlabelled, $picker);
    }
});

test('date picker panel is a named dialog', function () {
    $html = tags(Blade::render('<tk:date-picker name="d" id="d" label="When" />'));
    $unnamed = tags(Blade::render('<tk:date-picker name="d" :label="false" />'));

    $this->assertMatchesRegularExpression('/role="dialog"(?=[^>]*aria-labelledby="d-label")|aria-labelledby="d-label"[^>]*role="dialog"/', $html);
    $this->assertMatchesRegularExpression('/<[^>]*role="dialog"[^>]*aria-label="Calendar"|<[^>]*aria-label="Calendar"[^>]*role="dialog"/', $unnamed);
});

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

test('presets drop unknown keys and need a range', function () {
    $this->assertArrayNotHasKey('allTime', DateRangePreset::pickerLabels());
    $this->assertArrayNotHasKey('custom', DateRangePreset::pickerLabels());

    $html = Blade::render('<tk:date-picker name="d" range presets="today nope" />');

    $this->assertStringContainsString("isPresetActive('today')", $html);
    $this->assertStringNotContainsString("isPresetActive('nope')", $html);
    $this->assertStringContainsString('aria-pressed', $html);
    $this->assertStringNotContainsString('isPresetActive', Blade::render('<tk:date-picker name="d" presets />'));
});

test('values with a time are cut to the picker format', function () {
    $date = tags(Blade::render('<tk:date-picker name="d" value="2026-10-20 23:30:00" />'));
    $time = tags(Blade::render('<tk:time-picker name="t" value="2026-10-20 23:30:00" />'));

    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="hidden")(?=[^>]*value="2026-10-20")/', $date);
    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="hidden")(?=[^>]*value="23:30")/', $time);
});

test('utc strings are read in the app timezone', function () {
    config(['app.timezone' => 'Asia/Tokyo']);

    $this->assertSame('2026-10-20', TALLKit::fieldDateValue('2026-10-19T15:00:00.000000Z'));
});

test('class stays off the hidden input and limits are exposed to the script', function () {
    foreach (['date-picker' => 'min="2026-10-01"', 'time-picker' => 'min="08:00"'] as $picker => $min) {
        $html = tags(Blade::render("<tk:{$picker} name=\"d\" class=\"xx-box\" {$min} />"));

        $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*type="hidden")[^>]*xx-box/', Blade::render("<tk:{$picker} name=\"d\" class=\"xx-box\" />"), $picker);
        $this->assertMatchesRegularExpression('/<script type="application\/json" '.TALLKit::dataKey('options').'[^>]*>\s*\{"min":/', $html, $picker);
    }
});

test('time picker without dropdown has no listbox', function () {
    $html = Blade::render('<tk:time-picker name="t" :dropdown="false" />');

    $this->assertStringNotContainsString('role="listbox"', $html);
    $this->assertStringNotContainsString('aria-haspopup', $html);
});
