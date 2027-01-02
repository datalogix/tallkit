@props([
    'label' => null,
    'description' => null,
    'size' => null,
    'name' => null,
    'value' => null,
    'defaultTime' => null,
    'range' => null,
])
@php
    $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes();
    $model = $modelAttributes ? reset($modelAttributes) : null;
    $fieldName = $name ?? $model;
    $initial = $model === null ? TALLKit::fieldOldValue($fieldName, $value) : null;
    $initial = $initial instanceof DateTimeInterface ? $initial->format('Y-m-d H:i') : TALLKit::stringOr($initial);
    // The error sits under both pickers: each takes it as its own, so a screen reader and tk:form's focus-error find it.
    $invalid = $fieldName && filled(TALLKit::errorMessage(name: $fieldName, bag: $attributes->get('error:bag')));
    $errorId = $invalid ? TALLKit::stableId('datetime-picker', $fieldName, 'error') : null;
@endphp
<div
    {{ new \Illuminate\View\ComponentAttributeBag($modelAttributes) }}
    x-data="datetimePicker({{ Js::from(['value' => $initial, 'defaultTime' => TALLKit::stringOr($defaultTime), 'range' => (bool) $range]) }})"
    x-modelable="value"
    {{ TALLKit::dataKey('datetime-picker') }}
>
    <tk:fieldset
        :attributes="$attributes->whereDoesntStartWith(['wire:model', 'x-model', 'date:', 'time:', 'end-time:', 'error:'])->except(['readonly', 'required'])"
        :$label
        :$description
        :$size
    >
        <div @class(['flex flex-wrap items-start gap-2 *:min-w-40 *:flex-1', '[&>:first-child]:basis-full' => $range])>
            @if ($range)
                <tk:date-picker
                    :attributes="$attributes->prefixed('date:')"
                    x-model="date"
                    :required="$attributes->isEnabled('required') ?: null"
                    range
                    label="Dates"
                    label:sr-only
                    :name="$fieldName ? $fieldName.'_dates' : null"
                    :show-error="false"
                    :invalid="$invalid ?: null"
                    :aria-describedby="$errorId"
                    :readonly="$attributes->isEnabled('readonly') ?: null"
                    :$size
                />
                <tk:time-picker
                    :attributes="$attributes->prefixed('time:')"
                    x-model="time"
                    label="Start time"
                    label:sr-only
                    :name="$fieldName ? $fieldName.'_start_time' : null"
                    :show-error="false"
                    :invalid="$invalid ?: null"
                    :aria-describedby="$errorId"
                    :readonly="$attributes->isEnabled('readonly') ?: null"
                    :$size
                />
                <tk:time-picker
                    :attributes="TALLKit::attributesMerge($attributes->prefixed('time:'), $attributes->prefixed('end-time:'))"
                    x-model="endTime"
                    label="End time"
                    label:sr-only
                    :name="$fieldName ? $fieldName.'_end_time' : null"
                    :show-error="false"
                    :invalid="$invalid ?: null"
                    :aria-describedby="$errorId"
                    :readonly="$attributes->isEnabled('readonly') ?: null"
                    :$size
                />
            @else
                <tk:date-picker
                    :attributes="$attributes->prefixed('date:')"
                    x-model="date"
                    :required="$attributes->isEnabled('required') ?: null"
                    label="Date"
                    label:sr-only
                    :name="$fieldName ? $fieldName.'_date' : null"
                    :show-error="false"
                    :invalid="$invalid ?: null"
                    :aria-describedby="$errorId"
                    :readonly="$attributes->isEnabled('readonly') ?: null"
                    :$size
                />
                <tk:time-picker
                    :attributes="$attributes->prefixed('time:')"
                    x-model="time"
                    label="Time"
                    label:sr-only
                    :name="$fieldName ? $fieldName.'_time' : null"
                    :show-error="false"
                    :invalid="$invalid ?: null"
                    :aria-describedby="$errorId"
                    :readonly="$attributes->isEnabled('readonly') ?: null"
                    :$size
                />
            @endif
        </div>

        @if ($name)
            <input
                type="hidden"
                name="{{ $name }}"
                x-bind:value="value ?? ''"
            />
        @endif

        <tk:error
            :attributes="$attributes->prefixed('error:')->merge(['id' => $errorId])"
            :name="$fieldName"
        />
    </tk:fieldset>
</div>
