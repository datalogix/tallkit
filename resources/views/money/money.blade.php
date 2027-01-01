@props([
    'currency' => null,
    'symbol' => null,
    'delimiter' => null,
    'thousands' => null,
    'position' => null,
    'placeholder' => null,
    'prepend' => null,
    'append' => null,
    'precision' => null,
    'as' => null,
    'value' => null,
])
@php
    if ($config = TALLKit::currencyFormat($currency)) {
        $symbol ??= $config['symbol'];
        $delimiter ??= $config['delimiter'];
        $thousands ??= $config['thousands'];
        $position ??= $config['position'];
        $placeholder ??= $config['placeholder'];
        $precision ??= $config['precision'];
    }

    $precision = (int) ($precision ?? ($delimiter === '' ? 0 : 2));
    // The mask needs a decimal separator even with no decimals: one that isn't the thousands'.
    $delimiter = (string) $delimiter !== '' ? $delimiter : ($thousands === '.' ? ',' : '.');
    $as = $as === 'cents' ? 'cents' : 'decimal';

    // No wire:model on the field (it would send the formatted text): the script sets the property with the amount.
    $wireModel = $attributes->whereStartsWith('wire:model');
    $wireModelKey = array_key_first($wireModel->getAttributes());
    // A clone, so the tk:input below still gets the attributes fieldContext() consumes.
    [$name, $fieldName, , , , $autoWireModel] = (clone $attributes)->fieldContext(label: false, id: 'money');
    $model = $wireModel->first() ?: ($autoWireModel ?: null);
    $modifiers = $wireModelKey ? Str::after($wireModelKey, 'wire:model') : '';

    $value = TALLKit::unlessWireModel(TALLKit::fieldOldValue($fieldName, $value), $attributes, $model);

    if (is_numeric($value)) {
        $amount = $as === 'cents' ? $value / (10 ** $precision) : $value;
        $value = number_format((float) $amount, $precision, $delimiter, $thousands ?? '');
    }

    // Isolated, so R$ stays R$ in a right-to-left page.
    $shownSymbol = TALLKit::hasContent($symbol) ? new \Illuminate\Support\HtmlString('<bdi>'.e(is_string($symbol) ? $symbol : TALLKit::plainText($symbol)).'</bdi>') : null;
@endphp
<tk:input
    :attributes="$attributes->whereDoesntStartWith(['wire:model', 'value'])->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())->except('wireModel')"
    :$name
    :$value
    :$placeholder
    :prepend="$prepend ?? ($position === 'prepend' ? $shownSymbol : null)"
    :append="$append ?? ($position === 'append' ? $shownSymbol : null)"
    :old="false"
    :mask="false"
    :wire-model="false"
    :inputmode="$precision > 0 ? 'decimal' : 'numeric'"
    x-data="money({{ Js::from(compact('delimiter', 'thousands', 'precision', 'as', 'model', 'modifiers')) }})"
    wire:ignore
    x-mask:dynamic="$money($input, {{ Js::from($delimiter) }}, {{ Js::from($thousands) }}, {{ $precision }})"
/>
