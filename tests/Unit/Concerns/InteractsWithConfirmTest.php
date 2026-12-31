<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

test('confirm options from true a message or an array', function () {
    app()->setLocale('pt_BR');

    $this->assertNull(TALLKit::confirmOptions(null));
    $this->assertNull(TALLKit::confirmOptions(false));
    $this->assertNull(TALLKit::confirmOptions(''));
    $this->assertSame(['danger' => false], TALLKit::confirmOptions(true));
    $this->assertSame(['danger' => true, 'message' => 'Cancelar'], TALLKit::confirmOptions('Cancel', danger: true));
    $this->assertSame(['danger' => false, 'title' => 'Excluir?', 'confirm' => 'Confirmar'], TALLKit::confirmOptions(['title' => 'Excluir?', 'confirm' => 'Confirm', 'danger' => false], danger: true));
});

test('danger confirm keeps a danger set by the confirm itself', function () {
    $danger = fn (array $attributes) => TALLKit::withDangerConfirm(new ComponentAttributeBag($attributes))->get('confirm');

    $this->assertSame(['danger' => true], $danger(['confirm' => true]));
    $this->assertSame(['message' => 'Sure?', 'danger' => true], $danger(['confirm' => 'Sure?']));
    $this->assertSame(['danger' => false], $danger(['confirm' => ['danger' => false]]));
    $this->assertNull($danger([]));
    $this->assertFalse($danger(['confirm' => false]));
});

test('confirm texts are translated once and a translated one is kept', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $this->assertSame(['danger' => false, 'message' => 'B'], TALLKit::confirmOptions('A'));
    $this->assertSame(['danger' => false, 'message' => 'A'], TALLKit::confirmOptions(TALLKit::translated('A')));
    $this->assertSame(['danger' => false, 'message' => "Tom's & co"], TALLKit::confirmOptions(TALLKit::translated("Tom's & co")));
    $this->assertSame(
        ['danger' => false, 'title' => 'A', 'message' => "Tom's & co", 'confirm' => 'B'],
        TALLKit::confirmOptions(['title' => TALLKit::translated('A'), 'message' => TALLKit::translated("Tom's & co"), 'confirm' => 'A']),
    );
});

test('a confirm phrase is kept as written, never translated', function () {
    app()->setLocale('pt_BR');

    $this->assertSame(['danger' => false, 'phrase' => 'Cancel'], TALLKit::confirmOptions(['phrase' => ' Cancel ']));
    $this->assertSame(['danger' => false, 'phrase' => "a<b & Tom's"], TALLKit::confirmOptions(['phrase' => "a<b & Tom's"]));
    $this->assertSame(['danger' => false, 'phrase' => 'Tom & co'], TALLKit::confirmOptions(['phrase' => new HtmlString('<b>Tom &amp; co</b>')]));
});
