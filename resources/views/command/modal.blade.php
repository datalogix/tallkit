@props([
    'name' => null,
    'size' => null,
    'shortcut' => null,
    'focusOnOpen' => null,
    'closeOnSelect' => null,
])
<tk:modal
    :attributes="$attributes->prefixed('modal:')
        ->classes('fixed mt-20 mx-auto')
    "
    :x-on:opened="$focusOnOpen !== false ? '$el.querySelector(\''.TALLKit::dataSelector('input').'\')?.focus()' : null"
    variant="bare"
    :$name
    :$size
    :$shortcut
    aria-label="{{ __('Search') }}"
>
    <x-slot:trigger>
        @if (! TALLKit::hasContent($slot))
            {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
            <tk:button
                :attributes="$attributes->prefixed('trigger:')->merge(
                    TALLKit::hasContent($shortcut) && ! $attributes->has('trigger:kbd') ? ['kbd' => $shortcut, 'kbd:shortcut' => $shortcut] : [],
                )"
                label="Search"
                :$size
                icon="mdi:search"
                variant="filled"
            />
            {{ $slotMarkers[1] }}
        @else
            {{ $slot }}
        @endif
    </x-slot:trigger>

    <tk:command
        :attributes="$attributes->whereDoesntStartWith(['trigger:', 'modal:'])
            ->classes('[:where(&)]:w-md [:where(&)]:max-w-full')
        "
        :x-on:selected="$closeOnSelect !== false ? 'close' : null"
        :$size
        search:x-on:keydown.escape.prevent="close"
    >
        {{ $content ?? '' }}

        @isset($search)
            <x-slot:search>{{ $search }}</x-slot:search>
        @endisset

        @isset($empty)
            <x-slot:empty>{{ $empty }}</x-slot:empty>
        @endisset
    </tk:command>
</tk:modal>
