<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('a datetime picker joins a date picker and a time picker', function () {
    $html = Blade::render('<tk:datetime-picker name="at" label="Starts at" value="2026-12-01 09:30" />');

    $this->assertStringContainsString('x-data="datetimePicker(', $html);
    $this->assertStringContainsString('2026-12-01 09:30', $html);
    $this->assertStringContainsString('data-tallkit-date-picker', $html);
    $this->assertStringContainsString('data-tallkit-time-picker', $html);
    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+name="at"/', $html);

    $range = Blade::render('<tk:datetime-picker name="stay" range value="2026-12-01 14:00/2026-12-05 11:00" />');
    $this->assertStringContainsString('\u0022range\u0022:true', $range);
    $this->assertSame(2, substr_count($range, 'data-tallkit-time-picker="data-tallkit-time-picker"'));
    $this->assertStringContainsString('2026-12-01 14:00', $range);
    $this->assertStringContainsString('2026-12-05 11:00', $range);

    $readonly = preg_replace('/class="[^"]*"/', '', Blade::render('<tk:datetime-picker name="at" readonly />'));
    $this->assertSame(2, preg_match_all('/<input[^>]*\sreadonly[\s>=]/', $readonly));
    $this->assertDoesNotMatchRegularExpression('/<fieldset[^>]*\sreadonly/', $readonly);
});

test('a required datetime picker requires its date', function () {
    $html = withoutClasses(Blade::render('<tk:datetime-picker name="at" required />'));

    $this->assertSame(1, substr_count($html, 'data-tallkit-required-message'));
    $this->assertDoesNotMatchRegularExpression('/<fieldset[^>]*required/', $html);
});
