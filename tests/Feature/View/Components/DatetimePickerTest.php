<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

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

test('the error is tied to the date and time pickers', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['at' => ['Pick a time']])));

    $html = Blade::render('<tk:datetime-picker name="at" label="Starts at" />');

    preg_match('/id="([^"]+)"[^>]*data-tallkit-error|data-tallkit-error[^>]*id="([^"]+)"/', $html, $match);
    $errorId = ($match[1] ?? '') ?: ($match[2] ?? '');

    $this->assertNotSame('', $errorId);
    $this->assertSame(2, preg_match_all('/<button[^>]*aria-describedby="'.preg_quote($errorId, '/').'"[^>]*aria-invalid="true"|<button[^>]*aria-invalid="true"[^>]*aria-describedby="'.preg_quote($errorId, '/').'"/s', $html));
});

test('a date picker adds the aria-describedby it is given to its own', function () {
    $html = Blade::render('<tk:date-picker name="d" help="Help" aria-describedby="extra" />');

    $this->assertMatchesRegularExpression('/<button[^>]*aria-describedby="extra tallkit-field-d-help"/s', $html);
    $this->assertDoesNotMatchRegularExpression('/type="hidden"[^>]*aria-describedby/', $html);
});
