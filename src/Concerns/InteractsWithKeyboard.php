<?php

namespace TALLKit\Concerns;

trait InteractsWithKeyboard
{
    /**
     * Internal: whether a value is a shortcut written as Alpine key modifiers with at least one modifier key: `mod.k`,
     * `ctrl.shift.p`.
     */
    public function isShortcut(mixed $value): bool
    {
        return is_string($value) && preg_match('/^(?:(?:mod|ctrl|cmd|super|meta|alt|shift)\.)+[a-z0-9-]+$/', $value) === 1;
    }

    /**
     * Internal: whether the request comes from macOS or iOS, for the shortcut labels rendered on the server: a guess
     * from the request headers; the script corrects it in the browser.
     */
    public function isApplePlatform(): bool
    {
        $request = request();
        $platform = trim((string) $request->header('Sec-CH-UA-Platform'), '"');

        return preg_match('/mac|iphone|ipad|ipod/i', $platform !== '' ? $platform : (string) $request->userAgent()) === 1;
    }

    /**
     * Internal: the keys of a shortcut in Alpine syntax as shown on a platform: `mod.k` is "⌘K" on Apple and "Ctrl K"
     * elsewhere.
     */
    public function shortcutKeys(string $shortcut, bool $apple): string
    {
        $modifiers = [];
        $keys = [];

        foreach (explode('.', strtolower($shortcut)) as $key) {
            $key = match ($key) {
                'mod' => $apple ? 'meta' : 'ctrl',
                'cmd', 'super' => 'meta',
                default => $key,
            };

            if (in_array($key, ['ctrl', 'alt', 'shift', 'meta'], true)) {
                $modifiers[$key] = true;
            } elseif ($key !== '') {
                $keys[] = $this->shortcutKeyName($key, $apple);
            }
        }

        // Apple's order is ⌃⌥⇧⌘, the others write Ctrl, Alt, Shift and then the key.
        $names = $apple
            ? ['ctrl' => '⌃', 'alt' => '⌥', 'shift' => '⇧', 'meta' => '⌘']
            : ['ctrl' => 'Ctrl', 'alt' => 'Alt', 'shift' => 'Shift', 'meta' => 'Meta'];

        $parts = [...array_values(array_intersect_key($names, $modifiers)), ...$keys];

        return implode($apple ? '' : ' ', $parts);
    }

    protected function shortcutKeyName(string $key, bool $apple): string
    {
        return match ($key) {
            'slash' => '/',
            'period' => '.',
            'comma' => ',',
            'equal' => '=',
            'minus' => '-',
            'underscore' => '_',
            'space', 'spacebar' => 'Space',
            'esc', 'escape' => 'Esc',
            'enter' => $apple ? '↩' : 'Enter',
            'tab' => $apple ? '⇥' : 'Tab',
            'backspace' => $apple ? '⌫' : 'Backspace',
            'delete' => $apple ? '⌦' : 'Del',
            'up', 'arrow-up' => '↑',
            'down', 'arrow-down' => '↓',
            'left', 'arrow-left' => '←',
            'right', 'arrow-right' => '→',
            default => mb_strlen($key) === 1 ? mb_strtoupper($key) : ucwords(str_replace('-', ' ', $key)),
        };
    }
}
