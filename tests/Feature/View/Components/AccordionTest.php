<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('accordion level and region can be turned off', function () {
    $default = Blade::render('<tk:accordion><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');
    $plain = Blade::render('<tk:accordion :level="false" :region="false"><tk:accordion.item label="A">Body</tk:accordion.item></tk:accordion>');

    $this->assertStringContainsString('role="heading"', $default);
    $this->assertStringContainsString('role="region"', $default);
    $this->assertStringNotContainsString('role="heading"', $plain);
    $this->assertStringNotContainsString('role="region"', $plain);
});

test('label zero is rendered', function () {
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:accordion.item label="0">Body</tk:accordion.item>'));
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:tab label="0" />'));
    $this->assertStringContainsString('role="region"', Blade::render('<tk:carousel label="0" :slides="[[\'src\' => \'/a.jpg\']]" />'));
});
