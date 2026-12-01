@props([
    'nonce' => null,
])
@php
    $toasts = TALLKit::pullFlashedToasts();
@endphp
{{-- Outside the area: a persisted toast area ignores its new markup. --}}
@if ($toasts !== [])
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        (function (toasts) {
            toasts.forEach(function (detail) {
                if (window.tallkit) return window.tallkit.toast(detail);

                (window.__tallkitToastQueue = window.__tallkitToastQueue || []).push({
                    event: {{ Js::from(TALLKit::eventName('toast')) }},
                    detail: detail,
                });
            });
        })({{ Js::from($toasts) }});
    </script>
@endif
