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

test('toast message text keeps 4.5:1 on the toast surface, inverted or not', function () {
    $html = Blade::render('<tk:toast />');

    $this->assertStringContainsString("? 'text-zinc-300 dark:text-zinc-500'", $html);
    $this->assertStringContainsString(": 'text-zinc-500 dark:text-zinc-300'", $html);
});

test('the toast progress shrinks toward the inline start side', function () {
    $this->assertStringContainsString('origin-left rtl:origin-right', Blade::render('<tk:toast />'));
});

test('toast area renders the toast template once for every position', function () {
    $html = Blade::render('<tk:toast :flashed="false" />');

    $this->assertSame(1, substr_count($html, 'x-bind:'.TALLKit::dataKey('toast-id').'="toast.id"'));
    $this->assertSame(3, substr_count($html, 'x-for='));
    $this->assertLessThan(20000, strlen($html));
});
