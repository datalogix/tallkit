@aware(['paginator'])
@props([
    'paginator',
    'options',
    'name' => 'perPage',
])
@php
    $selectOptions = TALLKit::inLivewire()
        ? collect($options)->all()
        : collect($options)->mapWithKeys(fn ($option) => [
            request()->fullUrlWithQuery([$name => $option, $paginator->getPageName() => 1]) => $option,
        ])->all();

    $value = TALLKit::inLivewire() ? $paginator->perPage() : array_search($paginator->perPage(), $selectOptions);
@endphp
<tk:select
    :attributes="$attributes
        ->classes('w-auto shrink-0')
        ->when(
            TALLKit::inLivewire(),
            fn ($attrs) => $attrs->merge([
                'wire:model.live' => $name,
                'x-on:change' => '$wire.setPage(1, '.Js::from($paginator->getPageName()).')',
            ], false),
            fn ($attrs) => $attrs->merge(['x-on:change' => 'window.location.href = $el.value'], false),
        )
    "
    :options="$selectOptions"
    :$value
    :placeholder="false"
    :label="false"
    :aria-label="__('Items per page')"
/>
