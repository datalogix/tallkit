@props([
    'preview' => null,
    'size' => null,
    'required' => null,
    'name' => null,
    'expiration' => null,
])
@php
    $id = $attributes->get('id') ?? TALLKit::stableId('credit-card-form', $name);
    $prefixes = ['number:', 'holder:', 'expiration:', 'expiration-month:', 'expiration-year:', 'cvv:'];
@endphp
<div {{
    $attributes
        ->whereDoesntStartWith([...$prefixes, 'preview:'])
        ->merge(['id' => $id])
        ->classes('grid gap-6')
}}>
    @if ($preview !== false)
        <tk:credit-card
            :attributes="$attributes->prefixed('preview:')"
            :for="$id"
        />
    @endif

    <tk:credit-card.fields
        :attributes="$attributes->whereStartsWith($prefixes)"
        :$size
        :$required
        :$name
        :$expiration
    />

    {{ $slot }}
</div>
