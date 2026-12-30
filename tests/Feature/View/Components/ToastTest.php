<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use TALLKit\Facades\TALLKit;

test('flashed toasts render a safe script with nonce', function () {
    $this->startSession();

    TALLKit::flashToast(['title' => '</script><b>x</b>']);

    $html = Blade::render('<tk:toast.flashed nonce="abc" />');

    $this->assertStringContainsString('nonce="abc"', $html);
    // Queued where the script's TOAST_QUEUE_KEY reads them when it loads after.
    $this->assertStringContainsString("'__tallkitToastQueue'", str_replace('\u0022', "'", $html));
    $this->assertSame(1, substr_count($html, '</script>'));
    $this->assertSame('', trim(Blade::render('<tk:toast.flashed />')));
});

test('toast container marks each toast with its id', function () {
    $html = Blade::render('<tk:toast :flashed="false" />');

    $this->assertStringContainsString('x-bind:'.TALLKit::dataKey('toast-id').'="toast.id"', $html);
});

test('flashed toasts fall back to the vite nonce', function () {
    $this->startSession();
    Vite::useCspNonce('vite-nonce');

    TALLKit::flashToast(['title' => 'Saved']);

    $this->assertStringContainsString('nonce="vite-nonce"', Blade::render('<tk:toast.flashed />'));
});
