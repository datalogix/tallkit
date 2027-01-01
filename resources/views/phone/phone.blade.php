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
            'main' => $item['main'],
            // Regional indicator letters: the flag emoji (two letters where the system has no flag font).
            'flag' => mb_chr(0x1F1E6 + ord($code[0]) - 97).mb_chr(0x1F1E6 + ord($code[1]) - 97),
        ])
        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

    $localeCountry = TALLKit::localeRegion();
    $country = strtolower((string) ($country ?? config('tallkit.phone.country') ?? ($localeCountry !== null && $options->has($localeCountry) ? $localeCountry : 'us')));
    $country = $options->has($country) ? $country : $options->keys()->first();

    $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes();
    $model = $modelAttributes ? reset($modelAttributes) : null;
    // wire:model is kept by the script, which honors its modifiers (.blur, .change, .live.blur) as a text input does.
    $wireModelKey = array_key_first($attributes->whereStartsWith('wire:model')->getAttributes());
    $wireModel = $wireModelKey ? $attributes->get($wireModelKey) : null;
    $modifiers = $wireModelKey ? Str::after($wireModelKey, 'wire:model') : '';
    $dials = $options->pluck('dial', 'code')->all();
    $mains = $options->where('main', true)->pluck('code', 'dial')->all();
    $value = $model === null ? TALLKit::stringOr(TALLKit::fieldOldValue($attributes->has('name') ? TALLKit::errorKey($attributes->get('name')) : null, $value)) : null;
    // Rendered as the page shows them, so a form reset brings back this number and country.
    [$country, $local] = TALLKit::phoneParts($value, $dials, $country, $mains);
@endphp
<div
    {{ $attributes->whereStartsWith('x-model') }}
    x-data="phone({{ Js::from(['dials' => $dials, 'mains' => $mains, 'country' => $country, 'value' => $value, 'model' => $wireModel, 'modifiers' => $modifiers]) }})"
    x-modelable="value"
    {{ TALLKit::dataKey('phone') }}
>
    {{-- The locale's tel mask fits one country's numbers: it would cut the others. --}}
    <tk:input
        :attributes="$attributes->whereDoesntStartWith(['wire:model', 'x-model', 'country:'])->except('mask')->merge(['name' => $attributes->get('name', $model)])"
        type="tel"
        :mask="$attributes->get('mask', false)"
        :value="$local"
        :old="false"
        x-model="local"
        autocomplete="tel-national"
        :$size
    >
        <x-slot:prepend>
            <span class="relative inline-flex shrink-0 items-center gap-1 ms-1.5 ps-1.5 pe-1 rounded-md whitespace-nowrap tabular-nums has-[select:focus-visible]:tallkit-focus-outline">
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
                    {{-- One line each: with the template's indentation the options were most of a phone's HTML. --}}
                    {!! $options->map(fn ($option) => '<option value="'.e($option['code']).'"'.($option['code'] === $country ? ' selected' : '').'>'.e($option['flag'].' '.$option['name'].' (+'.$option['dial'].')').'</option>')->implode('') !!}
                </select>
            </span>
        </x-slot:prepend>
    </tk:input>
</div>
