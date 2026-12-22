<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('charts and calendars keep their render init as a default', function () {
    $chart = Blade::render('<tk:chartjs :options="[\'type\' => \'bar\']" />');
    $none = Blade::render('<tk:chartjs />');
    $calendar = Blade::render('<tk:full-calendar x-init="mine()" />');

    $this->assertSame(1, substr_count($chart, 'x-init="render('));
    $this->assertStringNotContainsString('render(serverOptions()', $none);
    $this->assertStringNotContainsString('x-init="render()"', $calendar);
    $this->assertStringContainsString('x-init="mine()"', $calendar);
    $this->assertSame(1, substr_count(Blade::render('<tk:frappe-charts class="xx" />'), 'xx'));
});
