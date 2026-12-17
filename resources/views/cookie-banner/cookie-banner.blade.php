@props([
    'label' => 'Cookie consent',
    'message' => 'We use cookies to measure traffic and improve your experience.',
    'policy' => null,
    'policyLabel' => 'Privacy Policy',
    'accept' => 'Accept',
    'reject' => 'Reject',
    'preferences' => 'Customize',
    'position' => null,
    'gtag' => true,
    'gtm' => true,
])
@if (($gtag === true ? config('services.google.gtag') : $gtag) || ($gtm === true ? config('services.google.gtm') : $gtm))
    @php
        $modal = TALLKit::hasContent($preferences) ? 'cookie-preferences' : null;
    @endphp
    {{-- Hidden until Alpine reads the stored choice, so a returning visitor never sees it flash. --}}
    <section
        x-data="{ open: $tk.consent.state() === null, opener: null }"
        x-show="open"
        x-cloak
        x-transition.opacity
        aria-label="{{ TALLKit::translate($label) }}"
        {{
            $attributes
                ->dataKey('cookie-banner')
                ->whereDoesntStartWith(['message:', 'policy:', 'actions:', 'accept:', 'reject:', 'preferences:', 'modal:'])
                ->merge([
                    'x-on:'.TALLKit::eventName('consent').'.document' => 'open = false; opener?.focus(); opener = null',
                    // With the preferences dialog, reopening the choice opens it; without, the banner shows again.
                    'x-on:'.TALLKit::eventName('consent-open').'.document' => $modal
                    ? "\$tk.modal('{$modal}').show()"
                    : "opener = document.activeElement; open = true; \$nextTick(() => \$el.querySelector('button')?.focus())",
                    'x-on:keydown.escape' => 'open = $tk.consent.state() === null; open || opener?.focus()',
                ])
                ->classes(
                    'fixed z-50 flex flex-wrap items-center gap-3 p-4 bg-white dark:bg-zinc-800',
                    match ($position) {
                        'bar' => 'inset-x-0 bottom-0 border-t border-zinc-200 dark:border-white/10 shadow-lg',
                        'bottom-start' => 'inset-x-4 bottom-4 sm:end-auto sm:max-w-md',
                        'bottom-end' => 'inset-x-4 bottom-4 sm:start-auto sm:max-w-md',
                        default => 'inset-x-4 bottom-4 mx-auto max-w-3xl',
                    },
                    $position === 'bar' ? null : 'rounded-lg shadow-lg ring-1 ring-zinc-200 dark:ring-white/10',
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
                    variant="primary"
                />
            @elseif (TALLKit::hasContent($reject))
                {{ $reject }}
            @endif

            @if (is_string($preferences) && $preferences !== '')
                <tk:button
                    :attributes="$attributes->prefixed('preferences:')"
                    x-on:click="$tk.modal('{{ $modal }}').show()"
                    :label="$preferences"
                    size="sm"
                    variant="ghost"
                />
            @elseif (TALLKit::hasContent($preferences))
                {{ $preferences }}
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

    @if ($modal)
        <tk:modal
            :attributes="$attributes->prefixed('modal:')"
            :name="$modal"
            title="Cookie preferences"
            subtitle="Choose which cookies we may use."
            size="sm"
        >
            <div
                x-data="{
                    analytics: false,
                    ads: false,
                    read() {
                        this.analytics = $tk.consent.state('analytics') === 'granted';
                        this.ads = $tk.consent.state('ads') === 'granted';
                    },
                }"
                x-init="read()"
                x-on:{{ TALLKit::eventName('modal-show') }}.document="$event.detail?.name === '{{ $modal }}' && read()"
                class="flex flex-col gap-4"
            >
                <tk:switch
                    x-model="analytics"
                    label="Analytics"
                    description="Measure traffic and how the site is used."
                />
                <tk:switch
                    x-model="ads"
                    label="Advertising"
                    description="Personalize ads and measure campaigns."
                />
                <div class="flex justify-end">
                    <tk:button
                        x-on:click="$tk.consent({ analytics: analytics ? 'granted' : 'denied', ads: ads ? 'granted' : 'denied' }); $tk.modal('{{ $modal }}').close()"
                        variant="primary"
                        label="Save preferences"
                    />
                </div>
            </div>
        </tk:modal>
    @endif
@endif
