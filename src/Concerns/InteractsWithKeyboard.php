<?php

namespace TALLKit\Concerns;

trait InteractsWithKeyboard
{
    public function isShortcut(mixed $value): bool
    {
        return is_string($value) && preg_match('/^(?:(?:mod|ctrl|cmd|super|meta|alt|shift)\.)+[a-z0-9-]+$/', $value) === 1;
    }

    public function isApplePlatform(): bool
    {
        $request = request();
        $platform = trim((string) $request->header('Sec-CH-UA-Platform'), '"');

        return preg_match('/mac|iphone|ipad|ipod/i', $platform !== '' ? $platform : (string) $request->userAgent()) === 1;
    }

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
            : ['ctrl' => __('Ctrl'), 'alt' => __('Alt'), 'shift' => __('Shift'), 'meta' => __('Meta')];

        $parts = [...array_values(array_intersect_key($names, $modifiers)), ...$keys];

        return implode($apple ? '' : ' ', $parts);
    }

    // The same names as shortcutKeys() in resources/js/utils/shortcut.js, which shows what the server translated.
    protected function shortcutKeyName(string $key, bool $apple): string
    {
        return match ($key) {
            'slash' => '/',
            'period' => '.',
            'comma' => ',',
            'equal' => '=',
            'minus' => '-',
            'underscore' => '_',
            'space', 'spacebar' => __('Space'),
            'esc', 'escape' => __('Esc'),
            'enter' => $apple ? '↩' : __('Enter'),
            'tab' => $apple ? '⇥' : __('Tab'),
            'backspace' => $apple ? '⌫' : __('Backspace'),
            'delete' => $apple ? '⌦' : __('Del'),
            'up', 'arrow-up' => '↑',
            'down', 'arrow-down' => '↓',
            'left', 'arrow-left' => '←',
            'right', 'arrow-right' => '→',
            default => mb_strlen($key) === 1 ? mb_strtoupper($key) : __(ucwords(str_replace('-', ' ', $key))),
        };
    }
}
