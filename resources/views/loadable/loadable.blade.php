@props([
    'silent' => null,
])
<div
    wire:ignore
    x-cloak
    x-data="{{ $attributes->pull('x-data', 'loadable') }}"
    {{
        $attributes
            ->whereDoesntStartWith(['loading:', 'error:', 'empty:'])
            ->withDataKey('loadable')
            ->merge(['data-silent' => (bool) $silent])
    }}
>
    <template x-if="isEmpty()">
        @isset($empty)
            {{ $empty }}
        @else
            <tk:empty
                :attributes="$attributes->prefixed('empty:')"
                title="Nothing to show"
            />
        @endisset
    </template>

    <template x-if="isCompleted()">
        @isset($completed)
            {{ $completed }}
        @else
            {{ $slot }}
        @endisset
    </template>

    <template x-if="isLoading()">
        @isset($loading)
            {{ $loading }}
        @else
            <tk:loading :attributes="$attributes->prefixed('loading:')" />
        @endisset
    </template>

    <template x-if="isError()">
        @isset($error)
            {{ $error }}
        @else
            <tk:error :attributes="$attributes->prefixed('error:')">
                <span x-text="error?.message ?? error"></span>
            </tk:error>
        @endisset
    </template>
</div>
