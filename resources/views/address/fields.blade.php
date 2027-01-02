@props([
    'size' => null,
    'required' => null,
    'name' => null,
])
@php
    $field = fn (string $key) => filled($name) ? $name.'['.$key.']' : $key;
    $busy = 'has-[[inert]]:opacity-disabled';
@endphp
<div class="mb-6 grid grid-cols-4 gap-6 lg:grid-cols-5">
    <tk:input
        :name="$field('zipcode')"
        autocomplete="postal-code"
        :field:class="TALLKit::classes('col-span-2 sm:col-span-1', $attributes->get('zipcode:field:class'))"
        :attributes="$attributes->prefixed('zipcode:')->except('field:class')->withDataKey('address-form-zipcode')"
        :$required
        :$size
    />
    <tk:input
        :name="$field('address')"
        autocomplete="address-line1"
        :field:class="TALLKit::classes('col-span-4 sm:col-span-3 lg:col-span-2', $busy, $attributes->get('address:field:class'))"
        :attributes="$attributes->prefixed('address:')->except('field:class')->withDataKey('address-form-address')"
        :loading:wire:loading.class.remove="false"
        :loading:wire:target="false"
        :$required
        :$size
        loading="address"
    />
    <tk:input
        :name="$field('number')"
        :field:class="TALLKit::classes('col-span-2 lg:col-span-1', $attributes->get('number:field:class'))"
        :attributes="$attributes->prefixed('number:')->except('field:class')->withDataKey('address-form-number')"
        :$required
        :$size
    />
    <tk:input
        :name="$field('complement')"
        autocomplete="address-line2"
        :field:class="TALLKit::classes('col-span-2 lg:col-span-1', $attributes->get('complement:field:class'))"
        :attributes="$attributes->prefixed('complement:')->except('field:class')->withDataKey('address-form-complement')"
        :$size
    />
    <tk:error
        :attributes="$attributes
            ->prefixed('error:')
            ->withDataKey('address-form-error')
            ->classes('col-span-full -mt-4')"
        :id="TALLKit::stableId('address-form', $name, 'error')"
        hidden
        :message="__('Zipcode not found.')"
        :$size
    />
</div>
<div class="grid grid-cols-2 gap-6 lg:grid-cols-3">
    <tk:input
        :name="$field('neighborhood')"
        autocomplete="address-level3"
        :field:class="TALLKit::classes($busy, $attributes->get('neighborhood:field:class'))"
        :attributes="$attributes->prefixed('neighborhood:')->except('field:class')->withDataKey('address-form-neighborhood')"
        :$required
        :$size
    />
    <tk:input
        :name="$field('city')"
        autocomplete="address-level2"
        :field:class="TALLKit::classes($busy, $attributes->get('city:field:class'))"
        :attributes="$attributes->prefixed('city:')->except('field:class')->withDataKey('address-form-city')"
        :$required
        :$size
    />
    @if ($attributes->has('state:options') || function_exists('statesBR'))
        <tk:select
            :name="$field('state')"
            autocomplete="address-level1"
            :field:class="TALLKit::classes('col-span-2 lg:col-span-1', $busy, $attributes->get('state:field:class'))"
            :attributes="$attributes->prefixed('state:')->except('field:class')->withDataKey('address-form-state')"
            :$required
            :$size
            :options="function_exists('statesBR') ? statesBR() : []"
        />
    @else
        <tk:input
            :name="$field('state')"
            autocomplete="address-level1"
            :field:class="TALLKit::classes('col-span-2 lg:col-span-1', $busy, $attributes->get('state:field:class'))"
            :attributes="$attributes->prefixed('state:')->except('field:class')->withDataKey('address-form-state')"
            :$required
            :$size
        />
    @endif
</div>
