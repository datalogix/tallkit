@props([
    'card' => null,
    'size' => null,
    'lookup' => null,
    'required' => null,
    'name' => null,
    'title' => null,
    'subtitle' => null,
    'description' => null,
    'prepend' => null,
    'append' => null,
    'actions' => null,
])
@php
    $lookup ??= config('tallkit.address.lookup', true);
    $options = match (true) {
        is_array($lookup) => $lookup,
        is_string($lookup) => ['url' => $lookup],
        default => [],
    };
    $options += ['messages' => [
        'searching' => __('Searching zipcode...'),
        'filled' => __('Address filled.'),
        'failed' => __('Zipcode lookup failed. Fill in the address.'),
    ]];

    $titleId = TALLKit::hasContent($title) ? TALLKit::stableId('address-form', $name, 'title') : null;
    $named = $attributes->has('aria-label') || $attributes->has('aria-labelledby');

    $prefixes = ['zipcode:', 'address:', 'number:', 'complement:', 'neighborhood:', 'city:', 'state:', 'error:'];
    $container = $attributes
        ->whereDoesntStartWith($prefixes)
        ->merge([
            'role' => 'group',
            'aria-labelledby' => $named ? null : $titleId,
            'aria-label' => $named || $titleId ? null : __('Address'),
            'title:id' => $named ? null : $titleId,
            ...$lookup ? ['x-data' => 'addressForm('.Js::from($options).')'] : [],
        ]);
@endphp
@if ($card)
    <tk:card
        :attributes="$container"
        :$size
        :$title
        :$subtitle
        :$description
        :$prepend
        :$append
        :$actions
    >
        <tk:address.fields
            :attributes="$attributes->whereStartsWith($prefixes)"
            :$size
            :$required
            :$name
        />

        {{ $slot }}
    </tk:card>
@else
    <tk:section
        :attributes="$container"
        :$size
        :$title
        :$subtitle
        :$description
        :$prepend
        :$append
        :$actions
    >
        <tk:address.fields
            :attributes="$attributes->whereStartsWith($prefixes)"
            :$size
            :$required
            :$name
        />

        {{ $slot }}
    </tk:section>
@endif
