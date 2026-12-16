@props([
    'nonce' => null,
])
@once
    {{-- gtag.js reads only an Arguments object from dataLayer: an array from rest parameters is ignored. --}}
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        window.dataLayer = window.dataLayer || [];
        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
            wait_for_update: 500,
        });
        (function () {
            var state = null;
            try {
                state = window.localStorage.getItem({{ Js::from(TALLKit::storageKey('consent')) }});
            } catch (e) {}
            var categories = null;
            if (state === 'granted' || state === 'denied') {
                categories = { analytics: state, ads: state };
            } else {
                try {
                    categories = JSON.parse(state);
                } catch (e) {}
            }
            if (!categories || typeof categories !== 'object') {
                return;
            }
            var signals = {
                analytics: ['analytics_storage'],
                ads: ['ad_storage', 'ad_user_data', 'ad_personalization'],
            };
            var update = {};
            var found = false;
            for (var category in signals) {
                var value = categories[category];
                if (value === 'granted' || value === 'denied') {
                    for (var i = 0; i < signals[category].length; i++) {
                        update[signals[category][i]] = value;
                    }
                    found = true;
                }
            }
            if (found) {
                gtag('consent', 'update', update);
            }
        })();
    </script>
@endonce
