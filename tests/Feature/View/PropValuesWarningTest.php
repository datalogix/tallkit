<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;

test('in debug an unknown variant, size or color is logged once per value', function () {
    config(['app.debug' => true]);
    Log::spy();

    Blade::render(<<<'BLADE'
        <tk:button variant="primay" label="A" />
        <tk:button variant="primay" label="B" />
        <tk:badge size="huge" color="grene" label="C" />
        <tk:modal name="x" variant="flyot">D</tk:modal>
        <tk:header variant="blue" />
        <tk:select size="5" name="s" :options="['a']" />
        <tk:avatar color="auto" name="Ana" />
        <tk:button variant="soft" size="sm" color="red" label="Fine" />
        BLADE);

    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'unknown variant "primay" on <tk:button>') && str_contains($message, 'outline, filled'))->once();
    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'unknown size "huge" on <tk:badge>'))->once();
    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'unknown color "grene" on <tk:badge>'))->once();
    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'unknown variant "flyot" on <tk:modal>'))->once();
    Log::shouldHaveReceived('warning')->times(4);
});

test('an unknown value in the config defaults is logged too, and nothing outside debug', function () {
    config(['app.debug' => true, 'tallkit.defaults.button' => ['variant' => 'ghostly']]);
    Log::spy();

    Blade::render('<tk:button label="A" />');

    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'unknown variant "ghostly" on <tk:button>'))->once();
});

test('nothing is logged outside debug', function () {
    config(['app.debug' => false]);
    Log::spy();

    Blade::render('<tk:button variant="primay" size="huge" color="grene" label="A" />');

    Log::shouldNotHaveReceived('warning');
});
