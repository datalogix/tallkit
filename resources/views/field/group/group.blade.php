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
    // Written on the tag by ComponentTagCompiler: the fields inside find this group by it (read below as they read it).
    'tallkitFieldGroup' => null,
    'tallkitFieldGroupDepth' => null,
])
@php
    // The fields in the slot rendered before this view and kept their errors for it. The id comes from the tag's data,
    // as the fields read it: Blade evaluates the tag's value again for the attributes.
    $childErrors = TALLKit::pullFieldGroupErrors(TALLKit::scopeData('tallkitFieldGroup')['scope']);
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
            TALLKit::fieldGroupRadius($size),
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
