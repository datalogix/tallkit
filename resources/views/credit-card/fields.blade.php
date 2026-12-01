@props([
    'size' => null,
    'required' => null,
    'name' => null,
    'expiration' => null,
])
@php
    $field = fn (string $key) => filled($name) ? $name.'['.$key.']' : $key;
@endphp
<div @class(['grid gap-6', $expiration === 'input' ? 'grid-cols-2' : 'grid-cols-3'])>
    <tk:input
        :name="$field('number')"
        :label="__('Card number')"
        autocomplete="cc-number"
        :field:class="TALLKit::classes('col-span-full', $attributes->get('number:field:class'))"
        :attributes="$attributes->prefixed('number:')->except('field:class')"
        :$required
        :$size
    />
    <tk:input
        :name="$field('holder_name')"
        :label="__('Cardholder name')"
        autocomplete="cc-name"
        :field:class="TALLKit::classes('col-span-full', $attributes->get('holder:field:class'))"
        :attributes="$attributes->prefixed('holder:')->except('field:class')"
        :$required
        :$size
    />
    @if ($expiration === 'input')
        <tk:input
            :name="$field('expiration')"
            :label="__('Expiration')"
            :placeholder="__('MM/YY')"
            autocomplete="cc-exp"
            :attributes="$attributes->prefixed('expiration:')"
            :$required
            :$size
        />
    @else
        <tk:select
            :name="$field('expiration_month')"
            :label="__('Month')"
            autocomplete="cc-exp-month"
            :options="array_map(fn ($month) => sprintf('%02d', $month), range(1, 12))"
            :attributes="$attributes->prefixed('expiration-month:')"
            :$required
            :$size
        />
        <tk:select
            :name="$field('expiration_year')"
            :label="__('Year')"
            autocomplete="cc-exp-year"
            :options="array_map('strval', range(now()->year, now()->year + 10))"
            :attributes="$attributes->prefixed('expiration-year:')"
            :$required
            :$size
        />
    @endif
    <tk:input
        :name="$field('cvv')"
        :label="__('Security code')"
        autocomplete="cc-csc"
        :attributes="$attributes->prefixed('cvv:')"
        :$required
        :$size
    />
</div>
