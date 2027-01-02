<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('time shows the relative time with a markers only slot', function () {
    $html = Blade::render('<tk:time value="2020-01-01">'.MARKERS.'</tk:time>');

    $this->assertMatchesRegularExpression('/<time[^>]*>[^<]*ago<\/time>/', preg_replace('/\sclass="[^"]*"/', '', $html));
    $this->assertStringContainsString('>0<', Blade::render('<tk:time fallback="0" />'));
});

test('time says just now for the current moment', function () {
    $this->freezeTime();
    $text = fn ($value) => trim(strip_tags(Blade::render('<tk:time :value="$v" />', ['v' => $value])));

    $this->assertSame('just now', $text(now()));
    $this->assertSame('5 seconds ago', $text(now()->subSeconds(5)));

    app()->setLocale('pt_BR');

    $this->assertSame('agora', $text(now()));
    $this->assertSame('há 5 segundos', $text(now()->subSeconds(5)));
});

test('time elapsed counts from the value as a timer, and stops at end', function () {
    $this->freezeTime();
    $start = now()->subSeconds(5025);

    $live = Blade::render('<tk:time :value="$start" elapsed class="x" />', compact('start'));

    $this->assertMatchesRegularExpression('/<time[^>]*>01:23:45<\/time>/', $live);
    foreach (['role="timer"', 'x-data="timeElapsed"', 'data-tallkit-time-elapsed="5025"', 'class="tabular-nums x"'] as $attribute) {
        $this->assertStringContainsString($attribute, $live);
    }
    $this->assertStringNotContainsString('time-rendered', $live);
    $this->assertStringContainsString('datetime="'.$start->toIso8601String().'"', $live);

    $ended = Blade::render('<tk:time :value="$start" :end="$end" elapsed />', ['start' => $start, 'end' => $start->copy()->addSeconds(90)]);

    $this->assertMatchesRegularExpression('/<time[^>]*role="timer"[^>]*>00:01:30<\/time>/', $ended);
    $this->assertStringNotContainsString('x-data', $ended);
    $this->assertStringContainsString('>00:00:00<', Blade::render('<tk:time :value="now()->addHour()" :end="now()" elapsed />'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:time :value="$start" elapsed>Running</tk:time>', compact('start')));
});

test('time elapsed with a value in the future sends the signed seconds and shows zero until then', function () {
    $this->freezeTime();

    $html = Blade::render('<tk:time :value="now()->addSeconds(90)" elapsed />');

    $this->assertStringContainsString('data-tallkit-time-elapsed="-90"', $html);
    $this->assertMatchesRegularExpression('/<time[^>]*>00:00:00<\/time>/', $html);
    $this->assertStringNotContainsString('tabular-nums', Blade::render('<tk:time :value="now()" />'));
});

test('time shows the fallback for a value that is not a date', function () {
    $this->assertSame('Never', trim(strip_tags(Blade::render('<tk:time value="soon" fallback="Never" />'))));
});

test('time falls back to english for a locale carbon has no translation for', function () {
    $this->freezeTime();
    app()->setLocale('jp');

    $value = now()->subMinutes(5);
    $html = Blade::render('<tk:time :value="$v" format="LL" />', ['v' => $value]);

    $this->assertStringContainsString('>5 minutes ago<', $html);
    $this->assertStringContainsString('title="'.$value->isoFormat('LL').'"', $html);
});

test('live relative time updates in the browser from the seconds of the server', function () {
    $this->freezeTime();
    $value = now()->subMinutes(5);

    $live = Blade::render('<tk:time :value="$value" live />', compact('value'));

    $this->assertStringContainsString('x-data="timeRelative"', $live);
    $this->assertStringContainsString('data-tallkit-time-relative="300"', $live);
    $this->assertStringContainsString('title="'.$value->isoFormat('LLL').'"', $live);
    $this->assertMatchesRegularExpression('/>5 minutes ago<\/time>/', $live);
    $this->assertStringNotContainsString('role=', $live);

    $this->assertStringContainsString('data-tallkit-time-relative="-7200"', Blade::render('<tk:time :value="now()->addHours(2)" live />'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:time :value="$value" />', compact('value')));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:time :value="$value" live>Mine</tk:time>', compact('value')));
    $this->assertStringContainsString('x-data="timeElapsed"', Blade::render('<tk:time :value="$value" live elapsed />', compact('value')));
});

test('live relative time can be the default of every time', function () {
    config(['tallkit.defaults' => ['time' => ['live' => true]]]);

    $this->assertStringContainsString('x-data="timeRelative"', Blade::render('<tk:time :value="now()->subHour()" />'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:time :value="now()->subHour()" :live="false" />'));
});
