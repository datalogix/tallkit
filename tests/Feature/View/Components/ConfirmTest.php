<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('confirm is an alertdialog with overridable buttons', function () {
    $html = Blade::render('<tk:modal.confirm name="c" title="Sure?" cancel:label="Nope" />');

    $this->assertStringContainsString('role="alertdialog"', $html);
    $this->assertStringContainsString('Nope', $html);
    $this->assertStringContainsString('autofocus', $html);
});

test('confirm phrase asks to type it before Confirm is enabled, untranslated', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:modal.confirm name="c" phrase=" Cancel " phrase:class="font-mono" />');

    $this->assertStringContainsString('x-data="confirmPhrase(&#039;Cancel&#039;)"', $html);
    $this->assertStringContainsString('Digite Cancel para confirmar', $html);
    $this->assertStringContainsString('x-bind:disabled="! matched"', $html);
    $this->assertStringContainsString('x-ref="confirm"', $html);
    $this->assertStringContainsString('font-mono', $html);
    $this->assertStringNotContainsString('name="typed"', $html);
    $this->assertStringNotContainsString('phrase=', $html);
    // The field comes first, so the dialog's first autofocus is on it, not on Cancel.
    $this->assertLessThan(strpos($html, 'Cancelar'), strpos($html, 'autofocus'));

    $plain = Blade::render('<tk:modal.confirm name="c" />');

    $this->assertStringNotContainsString('confirmPhrase', $plain);
    $this->assertStringNotContainsString('matched', $plain);
});

test('the shared confirm dialog asks for a phrase only when the question has one', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:confirm />');

    $this->assertStringContainsString('phraseHint', $html);
    $this->assertStringContainsString('Digite :text para confirmar', $html);
    $this->assertStringContainsString('<template x-if="phrase">', $html);
    $this->assertSame(2, substr_count($html, 'x-bind:disabled="! matched"'));
});
