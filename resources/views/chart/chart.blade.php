@props([
    'library' => null,
    'options' => null,
    'label' => null,
    'description' => null,
])
@php
    $tag = $library === 'chartjs' ? 'canvas' : 'div';
    $descriptionId = TALLKit::hasContent($description) ? TALLKit::stableId('chart', null, 'description') : null;
@endphp
<tk:loadable
    :x-data="Str::camel($library)"
    :attributes="$attributes->prefixed('loadable:')->merge(['wire:key' => $attributes->get('wire:key')])"
>
    <{{ $tag }}
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->when($library === 'echarts', fn ($attrs) => $attrs->classes('[:where(&)]:w-full [:where(&)]:h-100'))
                ->merge([
                    'role' => 'figure',
                    'aria-label' => TALLKit::translate($label ?? 'Chart'),
                    'aria-describedby' => $descriptionId,
                    'x-init' => $options || ($attributes->has('data-options') && ! $attributes->has('x-effect')) ? 'render(serverOptions() ?? '.Js::from($options).')' : null,
                ])
        }}
        x-ref="target"
    ></{{ $tag }}>
</tk:loadable>
{{-- Outside wire:ignore, so each Livewire update brings them. --}}
<script
    type="application/json"
    {{ TALLKit::dataKey('options') }}
>
    {!! Illuminate\Support\Js::encode($options) !!}
</script>
@if ($descriptionId)
    <p
        id="{{ $descriptionId }}"
        class="sr-only"
    >{{ TALLKit::translate($description) }}</p>
@endif
