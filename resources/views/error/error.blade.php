@props([
    'bag' => null,
    'size' => null,
    'name' => null,
    'message' => null,
    'icon' => null,
])
@php
    $message ??= TALLKit::errorMessage(name: $name, slot: $slot, bag: $bag);
@endphp
@if (filled($message))
    <div
        role="status"
        aria-live="polite"
        aria-atomic="true"
        x-data
        x-init="document.readyState === 'complete' && ! $el.hidden && $tk.announce($el.textContent.trim())"
        {{
            $attributes
                ->withDataKey('error')
                ->whereDoesntStartWith(['icon:'])
                ->classes(
                    'flex items-center',
                    TALLKit::text(color: 'red', prefix: '[:where(&)]:'),
                    TALLKit::fontSize(size: $size),
                    TALLKit::iconSize(size: $size),
                    TALLKit::gap(size: $size),
                )
        }}
    >
        @if ($message && $icon !== false)
            <tk:icon
                :attributes="$attributes->prefixed('icon:')"
                :icon="TALLKit::stringOr($icon, 'mdi:alert-outline')"
            />
        @endif

        {{ $message }}
    </div>
@endif
