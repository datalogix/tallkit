@props([
    'size' => null,
    ...TALLKit::fieldControlProps(),
])
@php
    $innerSize = TALLKit::shiftSize(size: $size);
    $wireTarget = null;

    if (is_string($loading) || $loading === true) {
        $liveModel = TALLKit::livewireLiveModel($attributes);

        if ($liveModel !== null) {
            $loading = true;
            $wireTarget = $liveModel;
        } else {
            $wireTarget = $loading;
            $loading = (bool) $loading;
        }
    }

    $hasPrepend = TALLKit::hasContent($prepend, $icon);
    $hasAppend = TALLKit::hasContent($append);
@endphp
@if ($hasPrepend || $hasAppend || $loading || $iconTrailing || $kbd || $attributes->has('class'))
    <div
        {{
            $attributes->prefixed('control:')
                ->merge($attributes->has('wire:key') ? ['wire:key' => $attributes->get('wire:key')] : [])
                ->withDataKey('field-control')
                ->classes(
                    '
                        [:where(&)]:w-full flex
                        [&:has(:is(textarea,select[multiple]))_[data-tallkit-field-control-prepend]]:items-start
                        [&:has(:is(textarea,select[multiple]))_[data-tallkit-field-control-append]]:items-start
                        [&:has(:is(textarea,select[multiple]))_[data-tallkit-field-control-append]]:ps-3

                        [&:has(:is(textarea,select[multiple]))]:items-start!
                        [&:has(:is(textarea,select[multiple]))_[data-tallkit-field-control-prepend]]:py-2
                        [&:has(:is(textarea,select[multiple]))_[data-tallkit-field-control-append]]:py-2
                    ',
                    $attributes->get('class')
                )
        }}
    >
        @if ($hasPrepend)
            <div {{
                $attributes->prefixed('prepend:')
                    ->withDataKey('field-control-prepend')
                    ->classes(
                        'flex items-center justify-center gap-x-1.5 ps-3',
                        TALLKit::neutralText(variant: 'subtle'),
                    )
            }}>
                {{ $prepend ?? '' }}

                @if (is_string($icon) && $icon !== '')
                    <tk:icon
                        :attributes="$attributes->prefixed('icon:')->classes('pointer-events-none')"
                        :size="$innerSize"
                        :$icon
                    />
                @elseif ($icon)
                    <tk:element
                        :attributes="$attributes->prefixed('icon:')"
                        :label="$icon"
                    />
                @endif
            </div>
        @endif

        {{ $slot }}

        @if ($hasAppend || $loading || $iconTrailing || $kbd)
            <div {{
                $attributes->prefixed('append:')
                    ->withDataKey('field-control-append')
                    ->classes([
                        'flex items-center justify-center gap-x-1.5 pe-3',
                        TALLKit::neutralText(variant: 'subtle'),
                        '[&:has([data-tallkit-loading].hidden)]:pe-0' => ! $hasAppend && $loading && ! $iconTrailing && ! $kbd,
                    ])
            }}>
                @if ($loading)
                    <tk:loading
                        :attributes="$attributes->prefixed('loading:')->classes('hidden')"
                        wire:loading.class.remove="hidden"
                        :wire:target="$wireTarget"
                        :size="$innerSize"
                    />
                @endif

                @if (is_string($iconTrailing) && $iconTrailing !== '')
                    <tk:icon
                        :attributes="$attributes->prefixed('icon-trailing:')->classes('pointer-events-none')"
                        :size="$innerSize"
                        :icon="$iconTrailing"
                    />
                @elseif ($iconTrailing)
                    <tk:element
                        :attributes="$attributes->prefixed('icon-trailing:')"
                        :label="$iconTrailing"
                    />
                @endif

                @if (TALLKit::hasContent($kbd))
                    <tk:kbd
                        :attributes="$attributes->prefixed('kbd:')"
                        :size="$innerSize"
                        :label="$kbd"
                    />
                @endif

                {{ $append ?? '' }}
            </div>
        @endif
    </div>
@else
    {{ $slot }}
@endif
