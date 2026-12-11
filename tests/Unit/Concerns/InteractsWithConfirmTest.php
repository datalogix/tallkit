<?php

namespace TALLKit\Tests\Unit\Concerns;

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
