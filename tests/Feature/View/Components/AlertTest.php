<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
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

test('alert color replaces the type color but not its icon or role', function () {
    $html = Blade::render('<tk:alert type="success" color="purple" message="Saved" />');

    $this->assertStringContainsString('tallkit-color-purple', $html);
    $this->assertStringNotContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('role="status"', $html);
    $this->assertStringContainsString('tallkit-color-green', Blade::render('<tk:alert type="success" color="nope" message="Saved" />'));
});

test('session alert translates a text once and shows a translated one as is', function () {
    $this->startSession();
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    TALLKit::alert('A');
    TALLKit::alert(TALLKit::translated("Tom's & co"), title: 'A');

    $html = Blade::render('<tk:alert.session />');

    $this->assertStringContainsString('>B<', $html);
    $this->assertStringContainsString('Tom&#039;s &amp; co', $html);
    $this->assertStringNotContainsString('&amp;#039;', $html);
    $this->assertStringNotContainsString('TWICE', $html);
    $this->assertStringNotContainsString(' html=', $html);
});

test('alert duration reads milliseconds or seconds', function () {
    $duration = fn (string $attribute) => json_decode(Str::match(
        '/\\\\u0022duration\\\\u0022:(\d+|true)/',
        Blade::render('<tk:alert message="Saved" '.$attribute.' />'),
    ));

    $this->assertSame(5000, $duration('duration="5s"'));
    $this->assertSame(1500, $duration('duration="1.5 s"'));
    $this->assertSame(500, $duration('duration="500ms"'));
    $this->assertSame(300, $duration(':duration="300"'));
    $this->assertTrue($duration('duration'));
    $this->assertSame(0, $duration('duration="soon"'));
    $this->assertSame(0, $duration(''));
});

test('solid alert fills the box with the strong color, its icon, border and close button in the light text', function () {
    $html = Blade::render('<tk:alert type="danger" variant="solid" message="M" border="left" closable progress="top" duration="3s" />');

    $this->assertStringContainsString('tallkit-frame tallkit-color-red bg-(--tallkit-solid) text-(--tallkit-on-solid)', $html);
    $this->assertStringContainsString('border-black/20 dark:border-white/25', $html);
    $this->assertStringContainsString('text-current hover:bg-current/15 focus-visible:ring-current', $html);
    $this->assertStringContainsString('bg-current/40', $html);
    $this->assertStringNotContainsString('text-(--tallkit-text)', $html);
    $this->assertStringNotContainsString('bg-(--tallkit-soft)', $html);
    $this->assertStringContainsString('tallkit-color-blue bg-(--tallkit-solid)', Blade::render('<tk:alert variant="solid" color="blue" message="M" />'));
});

test('inverse soft alert is an inverted surface; subtle and outline stay neutral', function () {
    $box = fn (string $html) => preg_match('/<div[^>]*data-tallkit-alert[^>]*>/', $html, $m) ? $m[0] : '';

    $soft = $box(Blade::render('<tk:alert color="inverse" title="T" />'));
    $this->assertStringContainsString('tallkit-scheme-inverse tallkit-color-inverse bg-(--tallkit-frame) text-(--tallkit-on-frame)', $soft);
    $this->assertStringNotContainsString('--tallkit-soft', $soft);
    $this->assertStringContainsString('border-black/20 dark:border-white/25', $box(Blade::render('<tk:alert color="inverse" border title="T" />')));
    $this->assertStringContainsString('border-(--tallkit-border)', $box(Blade::render('<tk:alert color="blue" border title="T" />')));
    $this->assertStringNotContainsString('tallkit-scheme', $box(Blade::render('<tk:alert color="inverse" variant="subtle" title="T" />')));
    $this->assertStringNotContainsString('tallkit-scheme', $box(Blade::render('<tk:alert color="inverse" variant="outline" title="T" />')));
});

test('inverse soft alert close button takes the surface text color', function () {
    $close = fn (string $html) => preg_match('/<button[^>]*data-tallkit-alert-close[^>]*>/', $html, $m) ? $m[0] : '';

    $this->assertStringContainsString('text-current hover:bg-current/15', $close(Blade::render('<tk:alert color="inverse" title="T" closable />')));
    $this->assertStringContainsString('text-(--tallkit-on-soft)', $close(Blade::render('<tk:alert color="blue" title="T" closable />')));
});
