@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'options' => null,
    'scripts' => null,
    'styles' => null,
    'toolbar' => null,
    'upload' => null,
])
@php
    $upload = TALLKit::editorUploadOptions($upload);

    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())"
>
    <tk:field.control
        :$size
        :attributes="$attributes->withFieldControlProps(get_defined_vars())"
    >
        <div
            wire:ignore
            x-data="tinymce(
                {{
                    Js::from([
                        'toolbar' => $toolbar,
                        'options' => $options ?? [],
                        'scripts' => $scripts ?? [],
                        'styles' => $styles ?? [],
                        'upload' => $upload,
                        'title' => TALLKit::hasContent($label) ? trim(strip_tags(is_string($label) ? TALLKit::translate($label) : (string) $label)) : null,
                        'messages' => TALLKit::editorUploadMessages(),
                        'locale' => TALLKit::resolveLocale(),
                    ])
                }}
            )"
            {{
                $attributes->prefixed('editor:')
                    ->dataKey('tinymce')
                    ->merge(['wire:key' => $attributes->get('wire:key')])
                    ->classes('w-full block')
            }}
        >
            <textarea
                {{
                    $attributes
                        ->dataKey('control')
                        ->merge([
                            'name' => $name,
                            'id' => $id,
                            'wire:model' => $wireModel,
                            'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                            ...TALLKit::fieldInvalidAttributes($invalid),
                        ])
                        ->withoutFieldPrefixes(['editor:'])
                        ->except(['class', 'wire:key'])
                }}
            >{{ TALLKit::unlessLivewire($value ?? $slot, $attributes, $wireModel) }}</textarea>
        </div>
    </tk:field.control>
</tk:field.wrapper>
