@props([
    'prefix' => null,
    'suffix' => null,
    'size' => null,
    'label' => null,
    'labelAppend' => null,
    'labelPrepend' => null,
    'description' => null,
    'help' => null,
    'badge' => null,
])
@php
    // Pulled before tk:field.wrapper starts: the children's errors are keyed by this view's component stack depth.
    $childErrors = TALLKit::pullFieldGroupErrors();
    $groupId = TALLKit::hasContent($label, $description, $help) && ! $attributes->has('label:for') ? ($attributes->get('id') ?? TALLKit::stableId('field-group')) : null;
@endphp
<tk:field.wrapper
    :attributes="$attributes->withProps(get_defined_vars(), ['label' => null, 'labelAppend' => null, 'labelPrepend' => null, 'description' => null, 'help' => null, 'badge' => null, 'info' => null, 'showError' => null])->whereDoesntStartWith(['prefix:', 'suffix:'])->except('id')"
    :prefix="null"
    :suffix="null"
    :id="$groupId"
    label:as="{{ $attributes->has('label:for') ? 'label' : 'span' }}"
>
    <div {{
        $attributes->only('class')->classes(
            'tallkit-field-group',
            // The outer corners of the controls (roundedSize large), for a button, prefix or suffix at either end.
            match ($size) {
                'xs', 'sm' => '[--tallkit-group-radius:var(--radius-md)]',
                'xl', '2xl' => '[--tallkit-group-radius:var(--radius-xl)]',
                '3xl' => '[--tallkit-group-radius:var(--radius-2xl)]',
                default => '[--tallkit-group-radius:var(--radius-lg)]',
            },
        )->merge($groupId ? [
            'role' => 'group',
            'aria-labelledby' => TALLKit::hasContent($label) ? $groupId.'-label' : null,
            'aria-describedby' => TALLKit::fieldDescribedBy(id: $groupId, description: $description, help: $help),
        ] : [])
    }}>
        @if (TALLKit::hasContent($prefix) || $attributes->prefixed('prefix:')->isNotEmpty())
            <tk:field.group.prefix
                :attributes="$attributes->prefixed('prefix:')"
                :$size
            >
                {{ $prefix }}
            </tk:field.group.prefix>
        @endif

        {{ $slot }}

        @if (TALLKit::hasContent($suffix) || $attributes->prefixed('suffix:')->isNotEmpty())
            <tk:field.group.suffix
                :attributes="$attributes->prefixed('suffix:')"
                :$size
            >
                {{ $suffix }}
            </tk:field.group.suffix>
        @endif
    </div>

    @foreach ($childErrors as $error)
        <tk:error
            :attributes="$error['attributes']"
            :id="$error['id'] ? $error['id'].'-error' : null"
            :bag="TALLKit::fieldErrorBag($error['id'])"
            :name="$error['name']"
            :size="$error['size']"
        />
    @endforeach
</tk:field.wrapper>
