<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;
use TALLKit\Livewire\DateRangePreset;

test('trigger is labelled by the label and the date or by its own aria label', function () {
    foreach (['date-picker', 'time-picker'] as $picker) {
        $labelled = tags(Blade::render("<tk:{$picker} name=\"d\" id=\"d\" label=\"0\" />"));
        $unlabelled = tags(Blade::render("<tk:{$picker} name=\"d\" :label=\"false\" trigger:aria-label=\"Birthday\" />"));

        // The placeholder while empty (its visible text), the value once picked.
        $this->assertStringContainsString('aria-labelledby="d-label d-placeholder"', $labelled, $picker);
        $this->assertStringContainsString('x-bind:aria-labelledby="formatted() ? &#039;d-label d-value&#039; : &#039;d-label d-placeholder&#039;"', $labelled, $picker);
        $this->assertMatchesRegularExpression('/<span[^>]*id="d-placeholder"/', $labelled, $picker);
        $this->assertMatchesRegularExpression('/<button(?=[^>]*aria-label="Birthday")(?![^>]*aria-labelledby)/', $unlabelled, $picker);
    }
});

test('date picker panel is a named dialog', function () {
    $html = tags(Blade::render('<tk:date-picker name="d" id="d" label="When" />'));
    $unnamed = tags(Blade::render('<tk:date-picker name="d" :label="false" />'));

    $this->assertMatchesRegularExpression('/role="dialog"(?=[^>]*aria-labelledby="d-label")|aria-labelledby="d-label"[^>]*role="dialog"/', $html);
    $this->assertMatchesRegularExpression('/<[^>]*role="dialog"[^>]*aria-label="Calendar"|<[^>]*aria-label="Calendar"[^>]*role="dialog"/', $unnamed);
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

test('date picker preset labels are translated once', function () {
    app('translator')->addLines(['*.Today' => 'Hoje', '*.Hoje' => 'TWICE'], 'en');

    $html = Blade::render('<tk:date-picker name="d" range presets="today" />');

    $this->assertStringContainsString('Hoje', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('a required date picker moves the check to the visible control', function () {
    $html = withoutClasses(Blade::render('<tk:date-picker name="d" required />'));

    $this->assertDoesNotMatchRegularExpression('/type="hidden"[^>]*data-tallkit-required-message/', $html);
    $this->assertMatchesRegularExpression('/<button(?![^>]*aria-required)(?=[^>]*data-tallkit-required-message="Fill in this field.")/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*>/', $html);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*disabled/', $html);
    $this->assertStringContainsString('data-tallkit-required-proxy', $html);

    $input = withoutClasses(Blade::render('<tk:date-picker name="d" required trigger="input" />'));

    $this->assertMatchesRegularExpression('/role="combobox"(?=[^>]*aria-required="true")(?=[^>]*data-tallkit-required-message)/', $input);
    $this->assertStringNotContainsString('data-tallkit-required-proxy', $input);

    $this->assertStringNotContainsString('required-message', Blade::render('<tk:date-picker name="d" required readonly />'));

    // Rendered disabled, so a Livewire update that makes the field required has a proxy to enable.
    $optional = withoutClasses(Blade::render('<tk:date-picker name="d" />'));
    $this->assertStringNotContainsString('aria-required', $optional);
    $this->assertMatchesRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*disabled/', $optional);
});

test('a typed date picker opens a number keyboard and shows the typing pattern', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:date-picker name="d" trigger="input" />');

    $this->assertMatchesRegularExpression('/role="combobox"[^>]*inputmode="numeric"/s', withoutClasses($html));
    $this->assertStringContainsString('x-bind:placeholder="typedPlaceholder()"', $html);
    $this->assertStringContainsString('\u0022year\u0022:\u0022aaaa\u0022', $html);
    $this->assertStringContainsString('Informe uma data válida.', withoutUnicodeEscapes($html));

    $this->assertStringNotContainsString('typedPlaceholder', Blade::render('<tk:date-picker name="d" trigger="input" placeholder="Pick" />'));
    $this->assertStringNotContainsString('inputmode', Blade::render('<tk:date-picker name="d" />'));
});

test('a range or multiple date picker asks for dates', function () {
    $this->assertStringContainsString('>Select dates</span>', Blade::render('<tk:date-picker name="d" range />'));
    $this->assertStringContainsString('>Select dates</span>', Blade::render('<tk:date-picker name="d" multiple />'));
    $this->assertStringContainsString('>Select date</span>', Blade::render('<tk:date-picker name="d" />'));

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('>Selecione as datas</span>', Blade::render('<tk:date-picker name="d" range />'));
});

test('the typed field is ignored by Livewire, so each update does not add mask listeners', function () {
    $this->assertMatchesRegularExpression('/<input[^>]*wire:ignore[^>]*x-mask:dynamic/s', Blade::render('<tk:date-picker name="d" trigger="input" />'));
});

test('a read-only picker button has no aria-readonly, which a button does not take, but a mark its script reads', function () {
    foreach (['date-picker', 'time-picker'] as $picker) {
        $html = tags(Blade::render("<tk:{$picker} name=\"d\" readonly />"));

        $this->assertMatchesRegularExpression('/<button(?![^>]*aria-readonly)(?=[^>]*data-tallkit-readonly)/', $html, $picker);
    }
});
