@aware(['paginator', 'action'])
@props([
    'paginator',
    'options',
    'name' => 'perPage',
    'action' => null,
])
@php
    $selectOptions = TALLKit::isRenderingLivewire()
        ? collect($options)->all()
        : collect($options)->mapWithKeys(fn ($option) => [
            request()->fullUrlWithQuery([$name => $option, $paginator->getPageName() => 1]) => $option,
        ])->all();

    $value = TALLKit::isRenderingLivewire() ? $paginator->perPage() : array_search($paginator->perPage(), $selectOptions);
@endphp
<tk:select
    :attributes="$attributes
        ->classes('w-auto shrink-0')
        ->when(
            TALLKit::isRenderingLivewire(),
            fn ($attrs) => $attrs->merge([
                'wire:model.live' => $name,
                'x-on:change' => '$wire.'.TALLKit::paginationAction($paginator, 1, $action),
            ], false),
            fn ($attrs) => $attrs->merge(['x-data' => '', 'x-on:change' => 'window.location.href = $el.value'], false),
        )
    "
    :options="$selectOptions"
    :$value
    :placeholder="false"
    :label="false"
    aria-label="Items per page"
/>
