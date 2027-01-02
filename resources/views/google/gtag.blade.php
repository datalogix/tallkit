@props([
    'id' => true,
    'nonce' => null,
])
@php
    $nonce ??= Vite::cspNonce();
    $id = $id === true ? config('services.google.gtag') : $id;
@endphp
@if ($id)
    <script
        @if ($nonce) nonce="{{ $nonce }}" @endif
        async
        src="https://www.googletagmanager.com/gtag/js?id={{ $id }}"
    ></script>
    {{-- gtag.js reads only an Arguments object from dataLayer: an array from rest parameters is ignored. --}}
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        window.dataLayer = window.dataLayer || [];
        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', {{ Js::from($id) }});
    </script>
@endif
