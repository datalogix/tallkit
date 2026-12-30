@props([
    'nonce' => null,
])
@php
    $nonce ??= Vite::cspNonce();
    $toasts = TALLKit::pullFlashedToasts();
@endphp
{{-- Outside the area: a persisted toast area ignores its new markup. --}}
@if ($toasts !== [])
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        (function (toasts, queue) {
            toasts.forEach(function (detail) {
                if (window.tallkit) return window.tallkit.toast(detail);

                (window[queue] = window[queue] || []).push({
                    event: {{ Js::from(TALLKit::eventName('toast')) }},
                    detail: detail,
                });
            });
        })({{ Js::from($toasts) }}, {{ Js::from(TALLKit::globalKey('ToastQueue')) }});
    </script>
@endif
