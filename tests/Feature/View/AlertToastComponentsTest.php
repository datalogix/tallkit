<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('alert role follows the type and the tag wins', function () {
    $danger = Blade::render('<tk:alert type="danger" message="Oops" />');
    $note = Blade::render('<tk:alert role="note" aria-live="off" message="Hi" />');

    $this->assertStringContainsString('role="alert"', $danger);
    $this->assertStringContainsString('aria-live="assertive"', $danger);
    $this->assertStringContainsString('role="note"', $note);
    $this->assertStringContainsString('aria-live="off"', $note);
});

test('alert icon class adds to shrink', function () {
    $html = Blade::render('<tk:alert icon:class="text-pink-500" message="Hi" />');

    $this->assertMatchesRegularExpression('/<svg[^>]*class="[^"]*shrink-0[^"]*text-pink-500/', $html);
    $this->assertStringNotContainsString('icon:class', $html);
});

test('alert close keeps its icon with a comment only slot', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:alert.close>{{-- note --}}<!-- x --></tk:alert.close>');

    $this->assertStringContainsString('<svg', $html);
    $this->assertStringContainsString('aria-label="Fechar"', $html);
});

test('session alert escapes and numbers ids', function () {
    $this->startSession();

    session()->flash('status', '<img src=x onerror=alert(1)>');

    $html = Blade::render('<tk:alert.session />');

    $this->assertStringContainsString('&lt;img', $html);
    $this->assertStringNotContainsString('<img', $html);

    session()->flash('status', [['message' => 'A'], ['message' => 'B', 'type' => 'warning']]);

    $html = Blade::render('<tk:alert.session id="x" />');

    $this->assertStringContainsString('id="x"', $html);
    $this->assertStringContainsString('id="x-2"', $html);
    $this->assertStringContainsString('role="alert"', $html);
});

test('flashed toasts render a safe script with nonce', function () {
    $this->startSession();

    TALLKit::flashToast(['title' => '</script><b>x</b>']);

    $html = Blade::render('<tk:toast.flashed nonce="abc" />');

    $this->assertStringContainsString('nonce="abc"', $html);
    $this->assertSame(1, substr_count($html, '</script>'));
    $this->assertSame('', trim(Blade::render('<tk:toast.flashed />')));
});

test('toast container marks each toast with its id', function () {
    $html = Blade::render('<tk:toast :flashed="false" />');

    $this->assertStringContainsString('x-bind:'.TALLKit::dataKey('toast-id').'="toast.id"', $html);
});

test('alert color replaces the type color but not its icon or role', function () {
    $html = Blade::render('<tk:alert type="success" color="purple" message="Saved" />');

    $this->assertStringContainsString('tallkit-color-purple', $html);
    $this->assertStringNotContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('role="status"', $html);
    $this->assertStringContainsString('tallkit-color-green', Blade::render('<tk:alert type="success" color="nope" message="Saved" />'));
});
