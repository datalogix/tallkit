<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('password takes its name from wire model', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['form.password' => ['Wrong']])));

    $html = Blade::render('<tk:password wire:model="form.password" />');

    $this->assertStringContainsString('aria-invalid="true"', $html);
    $this->assertStringContainsString('Wrong', $html);
});
