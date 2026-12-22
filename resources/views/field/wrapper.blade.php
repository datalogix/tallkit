@props([
    ...TALLKit::fieldProps(),
    'inline' => null,
    'align' => null,
    'name' => null,
])
@php
    $hasPrefix = ! $inline && (TALLKit::hasContent($prefix) || $attributes->prefixed('prefix:')->isNotEmpty());
    $hasSuffix = ! $inline && (TALLKit::hasContent($suffix) || $attributes->prefixed('suffix:')->isNotEmpty());

    // Same check as element.wrapper's (keep the lists alike): empty, each would still cost two components.
    $shows = fn ($text, string $prefix) => TALLKit::hasContent($text) || $attributes->prefixed($prefix)->only(['label', 'icon', 'prefix', 'suffix', 'icon-trailing', 'info', 'badge', 'prepend', 'append', 'kbd'])->filter(fn ($value) => (bool) $value)->isNotEmpty();
    $hasDescription = $shows($description, 'description:');
    $hasHelp = $shows($help, 'help:');
@endphp
@if (TALLKit::hasContent($label, $description, $help) || $hasPrefix || $hasSuffix)
    {{-- The row's outer element takes the control's wire:key: Livewire pairs unkeyed loop rows by position. --}}
    <tk:field
        :$inline
        :$align
        :attributes="$attributes->prefixed('field:')->merge($attributes->has('wire:key') ? ['wire:key' => $attributes->get('wire:key')] : [])"
    >
        <tk:label
            :attributes="TALLKit::attributesMerge(
                $attributes->prefixed('label:'),
                $attributes->prefixed('info:', keepPrefix: true),
                $attributes->prefixed('badge:', keepPrefix: true),
            )"
            :for="$id"
            :$label
            :$labelPrepend
            :$labelAppend
            :$size
            :$info
            :$badge
        />

        @if ($hasDescription)
            <tk:text
                :attributes="$attributes->prefixed('description:')"
                :id="$id ? $id.'-description' : null"
                :label="$description"
                :$size
            />
        @endif

        @if ($hasPrefix || $hasSuffix)
            <tk:field.group
                :attributes="TALLKit::attributesMerge(
                    $attributes->prefixed('group:'),
                    $attributes->prefixed('prefix:', keepPrefix: true),
                    $attributes->prefixed('suffix:', keepPrefix: true),
                )"
                :$prefix
                :$suffix
                :$size
            >
                {{ $slot }}
            </tk:field.group>
        @else
            {{ $slot }}
        @endif

        @if ($hasHelp)
            <tk:text
                :attributes="$attributes->prefixed('help:')"
                :id="$id ? $id.'-help' : null"
                :label="$help"
                :$size
            />
        @endif

        @if ($showError !== false && TALLKit::fieldShowsError($id))
            <tk:error
                :attributes="$attributes->prefixed('error:')"
                :id="$id ? $id.'-error' : null"
                :bag="TALLKit::fieldErrorBag($id)"
                :$name
                :$size
            />
        @endif
    </tk:field>
@else
    {{ $slot }}

    @if ($showError !== false && filled($name) && ! TALLKit::deferFieldGroupError(id: $id, name: $name, size: $size, attributes: $attributes->prefixed('error:')))
        <tk:error
            :attributes="$attributes->prefixed('error:')"
            :id="$id ? $id.'-error' : null"
            :bag="TALLKit::fieldErrorBag($id)"
            :$name
            :$size
        />
    @endif
@endif
