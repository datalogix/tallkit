@props([
    'label' => 'Cookie consent',
    'message' => 'We use cookies to measure traffic and improve your experience.',
    'policy' => null,
    'policyLabel' => 'Privacy Policy',
    'accept' => 'Accept',
    'reject' => 'Reject',
    'gtag' => true,
    'gtm' => true,
])
@if (($gtag === true ? config('services.google.gtag') : $gtag) || ($gtm === true ? config('services.google.gtm') : $gtm))
    {{-- Hidden until Alpine reads the stored choice, so a returning visitor never sees it flash. --}}
    <section
        x-data="{ open: $tk.consent.state() === null }"
        x-show="open"
        x-cloak
        x-transition.opacity
        aria-label="{{ TALLKit::translate($label) }}"
        {{
            $attributes
                ->dataKey('cookie-banner')
                ->whereDoesntStartWith(['message:', 'policy:', 'actions:', 'accept:', 'reject:'])
                ->merge([
                    'x-on:'.TALLKit::eventName('consent').'.document' => 'open = false',
                    'x-on:'.TALLKit::eventName('consent-open').'.document' => 'open = true',
                ])
                ->classes(
                    '
                        fixed inset-x-4 bottom-4 z-50 mx-auto max-w-3xl
                        flex flex-wrap items-center gap-3 p-4 rounded-lg shadow-lg
                        bg-white dark:bg-zinc-800 ring-1 ring-zinc-200 dark:ring-white/10
                    ',
                )
        }}
    >
        <tk:text :attributes="$attributes->prefixed('message:')->classes('min-w-48 flex-1')">
            {{ is_string($message) ? TALLKit::translate($message) : $message }}

            {{ $slot }}

            @if (is_string($policy) && $policy !== '')
                <tk:link
                    :attributes="$attributes->prefixed('policy:')"
                    :href="$policy"
                    :label="$policyLabel"
                />
            @elseif (TALLKit::hasContent($policy))
                {{ $policy }}
            @endif
        </tk:text>

        <div {{ $attributes->prefixed('actions:')->classes('flex flex-wrap items-center gap-2') }}>
            @if (is_string($reject) && $reject !== '')
                <tk:button
                    :attributes="$attributes->prefixed('reject:')"
                    x-on:click="$tk.consent('denied')"
                    :label="$reject"
                    size="sm"
                    variant="ghost"
                />
            @elseif (TALLKit::hasContent($reject))
                {{ $reject }}
            @endif

            @if (is_string($accept) && $accept !== '')
                <tk:button
                    :attributes="$attributes->prefixed('accept:')"
                    x-on:click="$tk.consent('granted')"
                    :label="$accept"
                    size="sm"
                    variant="primary"
                />
            @elseif (TALLKit::hasContent($accept))
                {{ $accept }}
            @endif
        </div>
    </section>
@endif
