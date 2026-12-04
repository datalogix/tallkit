@props([
    'country' => null,
    'countries' => null,
    'value' => null,
    'size' => null,
])
@php
    $only = $countries === null ? null : array_map('strtolower', (array) $countries);
    $options = collect(TALLKit::countries())
        ->when($only !== null, fn ($list) => $list->only($only))
        ->map(fn ($item, $code) => [
            'code' => $code,
            'dial' => $item['dial'],
            'name' => $item['name'],
            // Regional indicator letters: the flag emoji (two letters where the system has no flag font).
            'flag' => mb_chr(0x1F1E6 + ord($code[0]) - 97).mb_chr(0x1F1E6 + ord($code[1]) - 97),
        ])
        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

    $localeCountry = strtolower(Str::afterLast(str_replace('-', '_', app()->getLocale()), '_'));
    $country = strtolower((string) ($country ?? ($options->has($localeCountry) ? $localeCountry : 'us')));
    $country = $options->has($country) ? $country : $options->keys()->first();

    $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes();
    $model = $modelAttributes ? reset($modelAttributes) : null;
@endphp
<div
    {{ new \Illuminate\View\ComponentAttributeBag($modelAttributes) }}
    x-data="phone({{ Js::from(['dials' => $options->pluck('dial', 'code'), 'country' => $country, 'value' => $model === null ? TALLKit::stringValue($value) : null]) }})"
    x-modelable="value"
    {{ TALLKit::dataKey('phone') }}
>
    <tk:input
        :attributes="$attributes->whereDoesntStartWith(['wire:model', 'x-model', 'country:'])->merge(['name' => $attributes->get('name', $model)])"
        type="tel"
        x-model="local"
        autocomplete="tel-national"
        :$size
    >
        <x-slot:prepend>
            <span class="relative inline-flex shrink-0 items-center gap-1 ps-3 whitespace-nowrap tabular-nums">
                <span aria-hidden="true" x-text="label()"
                    >{{ $options[$country]['flag'] }} +{{ $options[$country]['dial'] }}</span>
                <tk:icon
                    icon="mdi:chevron-down"
                    size="xs"
                    class="opacity-60"
                />
                <select
                    {{
                        $attributes->prefixed('country:')
                            ->merge(['aria-label' => __('Country')])
                            ->classes('absolute inset-0 size-full cursor-pointer opacity-0 disabled:cursor-default')
                    }}
                    x-model="country"
                    @disabled($attributes->isEnabled('disabled') || $attributes->isEnabled('readonly'))
                >
                    @foreach ($options as $option)
                        <option
                            value="{{ $option['code'] }}"
                            @selected($option['code'] === $country)
                        >
                            {{ $option['flag'] }} {{ $option['name'] }} (+{{ $option['dial'] }})
                        </option>
                    @endforeach
                </select>
            </span>
        </x-slot:prepend>
    </tk:input>
</div>
