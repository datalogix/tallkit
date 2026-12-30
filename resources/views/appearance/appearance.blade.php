@props([
    'nonce' => null,
    'initial' => null,
])
@php
    $nonce ??= Vite::cspNonce();
    $modes = ['system', 'light', 'dark'];
    $initial ??= config('tallkit.appearance', 'system');
    $initial = in_array($initial, $modes, true) ? $initial : 'system';
@endphp
<style
    {{ $attributes->prefixed('style:')->when($nonce, fn ($attrs, $value) => $attrs->merge(['nonce' => $value])) }}
    data-navigate-once
>
    :root.dark {
        color-scheme: dark;
    }
</style>
{{-- The same storage key and values as appearance.js; the initial appearance is used when nothing valid is stored. --}}
<script
    {{ $attributes->prefixed('script:')->when($nonce, fn ($attrs, $value) => $attrs->merge(['nonce' => $value])) }}
    data-navigate-once
>
    (function () {
        var mode = {{ Js::from($initial) }};
        try {
            var stored = window.localStorage.getItem({{ Js::from(TALLKit::storageKey('appearance')) }});
            if ({{ Js::from($modes) }}.indexOf(stored) !== -1) mode = stored;
        } catch (e) {}
        var dark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();

    if (window.tallkit) {
        window.tallkit.appearance.init({{ Js::from($initial) }});
    } else {
        document.addEventListener({{ Js::from(TALLKit::eventName('init')) }}, () => window.tallkit.appearance.init({{ Js::from($initial) }}), {
            once: true,
        });
    }
</script>
