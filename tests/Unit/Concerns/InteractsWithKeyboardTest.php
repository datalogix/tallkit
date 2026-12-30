<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

dataset('namedKeys', fn () => [
    ['slash', '/', '/'],
    ['period', '.', '.'],
    ['comma', ',', ','],
    ['equal', '=', '='],
    ['minus', '-', '-'],
    ['underscore', '_', '_'],
    ['space', 'Space', 'Space'],
    ['spacebar', 'Space', 'Space'],
    ['esc', 'Esc', 'Esc'],
    ['escape', 'Esc', 'Esc'],
    ['enter', '↩', 'Enter'],
    ['tab', '⇥', 'Tab'],
    ['backspace', '⌫', 'Backspace'],
    ['delete', '⌦', 'Del'],
    ['up', '↑', '↑'],
    ['arrow-up', '↑', '↑'],
    ['down', '↓', '↓'],
    ['arrow-down', '↓', '↓'],
    ['left', '←', '←'],
    ['arrow-left', '←', '←'],
    ['right', '→', '→'],
    ['arrow-right', '→', '→'],
    ['k', 'K', 'K'],
    ['page-up', 'Page Up', 'Page Up'],
]);

test('shortcut keys name each key on apple and on other platforms', function (string $key, string $apple, string $other) {
    expect(TALLKit::shortcutKeys('mod.'.$key, true))->toBe('⌘'.$apple)
        ->and(TALLKit::shortcutKeys('mod.'.$key, false))->toBe('Ctrl '.$other);
})->with('namedKeys');

test('shortcut keys keep the platform order of the modifiers', function () {
    expect(TALLKit::shortcutKeys('shift.mod.alt.ctrl.enter', true))->toBe('⌃⌥⇧⌘↩')
        ->and(TALLKit::shortcutKeys('cmd.shift.p', false))->toBe('Shift Meta P');
});

test('shortcut key names are translated', function () {
    app()->setLocale('pt_BR');

    expect(TALLKit::shortcutKeys('mod.space', false))->toBe('Ctrl Espaço')
        ->and(TALLKit::shortcutKeys('mod.space', true))->toBe('⌘Espaço')
        ->and(TALLKit::shortcutKeys('alt.page-down', false))->toBe('Alt Page Down');
});
