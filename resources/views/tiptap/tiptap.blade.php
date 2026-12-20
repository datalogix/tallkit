@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'options' => null,
    'scripts' => null,
    'styles' => null,
    'toolbar' => null,
    'version' => null,
    'upload' => null,
])
@php
    $upload = TALLKit::editorUploadOptions($upload);

    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);

    $toolbarButtons = [
        ['cluster' => 'text', 'group' => 'text', 'command' => 'bold', 'icon' => 'tabler:bold', 'label' => 'Bold'],
        ['cluster' => 'text', 'group' => 'text', 'command' => 'italic', 'icon' => 'tabler:italic', 'label' => 'Italic'],
        ['cluster' => 'text', 'group' => 'text', 'command' => 'underline', 'icon' => 'tabler:underline', 'label' => 'Underline'],
        ['cluster' => 'text', 'group' => 'text', 'command' => 'strike', 'icon' => 'tabler:strikethrough', 'label' => 'Strikethrough'],
        ['cluster' => 'heading', 'group' => 'heading', 'command' => 'heading1', 'icon' => 'tabler:h-1', 'label' => 'Heading 1'],
        ['cluster' => 'heading', 'group' => 'heading', 'command' => 'heading2', 'icon' => 'tabler:h-2', 'label' => 'Heading 2'],
        ['cluster' => 'heading', 'group' => 'heading', 'command' => 'heading3', 'icon' => 'tabler:h-3', 'label' => 'Heading 3'],
        ['cluster' => 'script', 'group' => 'script', 'command' => 'subscript', 'icon' => 'material-symbols:subscript', 'label' => 'Subscript'],
        ['cluster' => 'script', 'group' => 'script', 'command' => 'superscript', 'icon' => 'material-symbols:superscript', 'label' => 'Superscript'],
        ['cluster' => 'align', 'group' => 'align', 'command' => 'alignLeft', 'icon' => 'mdi:format-align-left', 'label' => 'Align left'],
        ['cluster' => 'align', 'group' => 'align', 'command' => 'alignCenter', 'icon' => 'mdi:format-align-center', 'label' => 'Align center'],
        ['cluster' => 'align', 'group' => 'align', 'command' => 'alignRight', 'icon' => 'mdi:format-align-right', 'label' => 'Align right'],
        ['cluster' => 'align', 'group' => 'align', 'command' => 'alignJustify', 'icon' => 'mdi:format-align-justify', 'label' => 'Justify'],
        ['cluster' => 'insert', 'group' => 'link', 'command' => 'link', 'icon' => 'mdi:link', 'label' => 'Link'],
        ['cluster' => 'insert', 'group' => 'media', 'command' => 'image', 'icon' => 'mdi:file-image', 'label' => 'Image'],
        ['cluster' => 'insert', 'group' => 'media', 'command' => 'video', 'icon' => 'mdi:video', 'label' => 'Video'],
        ['cluster' => 'insert', 'group' => 'table', 'command' => 'table', 'icon' => 'mdi:table', 'label' => 'Table'],
        ['cluster' => 'list', 'group' => 'list', 'command' => 'bulletList', 'icon' => 'material-symbols:list', 'label' => 'Bullet list'],
        ['cluster' => 'list', 'group' => 'list', 'command' => 'orderedList', 'icon' => 'ph:list-numbers', 'label' => 'Numbered list'],
        ['cluster' => 'quote', 'group' => 'quote', 'command' => 'blockquote', 'icon' => 'tabler:blockquote', 'label' => 'Quote'],
        ['cluster' => 'code', 'group' => 'code', 'command' => 'code', 'icon' => 'mdi:code', 'label' => 'Inline code'],
        ['cluster' => 'code', 'group' => 'code', 'command' => 'codeBlock', 'icon' => 'tabler:source-code', 'label' => 'Code block'],
    ];

    $toolbarFontSizes = [
        ['value' => '12px', 'label' => 'Small'],
        ['value' => '16px', 'label' => 'Medium'],
        ['value' => '24px', 'label' => 'Large'],
        ['value' => '32px', 'label' => 'Extra large'],
    ];

    $toolbarSections = collect($toolbarButtons)->groupBy('cluster')
        ->map(fn ($buttons) => [
            'type' => 'buttons',
            'groups' => $buttons->pluck('group')->unique()->values()->all(),
            'buttons' => $buttons,
        ])
        ->values()
        ->push(['type' => 'color', 'groups' => ['color'], 'buttons' => null])
        ->push(['type' => 'size', 'groups' => ['size'], 'buttons' => null]);

    $toolbarSections = $toolbarSections->map(fn ($section, $index) => [
        ...$section,
        'remainingGroups' => $toolbarSections->slice($index + 1)->flatMap(fn ($s) => $s['groups'])->unique()->values()->all(),
    ]);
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
            x-data="tiptap({{
                Js::from([
                    'toolbar' => $toolbar,
                    'version' => $version,
                    'options' => $options ?? [],
                    'scripts' => $scripts ?? [],
                    'styles' => $styles ?? [],
                    'upload' => $upload,
                    'labelledBy' => TALLKit::hasContent($label) ? $id.'-label' : null,
                    'messages' => [
                        'linkUrl' => __('Link URL'),
                        ...TALLKit::editorUploadMessages(),
                    ],
                ])
            }})"
            {{
                $attributes->prefixed('editor:')
                    ->merge(['wire:key' => $attributes->get('wire:key')])
                    ->classes(
                        '
                            tallkit-control-surface
                            tallkit-control-invalid-border-nested
                            tallkit-control-focus-ring-nested

                            w-full block overflow-hidden
                            [&_[data-tallkit-control]]:outline-none
                            [&_[data-tallkit-control]]:p-4
                        ',
                        TALLKit::roundedSize(size: $size, mode: 'large'),
                        TALLKit::controlFocusRingNested(color: $color),
                    )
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
                        ->withoutFieldPrefixes(['editor:', 'toolbar'])
                        ->except(['class', 'wire:key'])
                        ->class('hidden')
                }}
            >{{ TALLKit::unlessLivewire($value ?? $slot, $attributes, $wireModel) }}</textarea>
            <input
                type="file"
                accept="image/*"
                x-ref="imageInput"
                @change="insertImage($event)"
                class="hidden"
            />
            <input
                type="file"
                accept="video/*"
                x-ref="videoInput"
                @change="insertVideo($event)"
                class="hidden"
            />

            <div
                {{
                    $attributes->prefixed('toolbar:')
                        ->dataKey('editor-toolbar')
                        ->merge(['role' => 'toolbar', 'aria-label' => __('Formatting')])
                        ->classes(
                            '
                                flex flex-wrap items-center gap-x-3 gap-y-1 p-1.5
                                border-b border-zinc-200 dark:border-white/10
                                bg-zinc-50/60 dark:bg-white/5
                            '
                        )
                }}
                x-show="groups.length"
            >
                @foreach ($toolbarSections as $section)
                    @if ($section['type'] === 'buttons')
                        <div class="flex flex-wrap items-center gap-px">
                            @foreach ($section['buttons'] as $toolbarButton)
                                <tk:button
                                    :touch="false"
                                    :attributes="TALLKit::attributesMerge(
                                            $attributes->prefixed('toolbar-button:'),
                                            $attributes->prefixed('toolbar-button-'.$toolbarButton['command'].':'),
                                        )
                                        ->classes('rounded-md p-1.5 w-auto h-auto')
                                    "
                                    x-show="groups.includes('{{ $toolbarButton['group'] }}')"
                                    @click="run('{{ $toolbarButton['command'] }}')"
                                    ::data-active="isActive('{{ $toolbarButton['command'] }}')"
                                    ::aria-pressed="pressedState('{{ $toolbarButton['command'] }}')"
                                    :icon="$toolbarButton['icon']"
                                    :tooltip="$toolbarButton['label']"
                                    variant="subtle"
                                />
                            @endforeach
                        </div>
                    @elseif ($section['type'] === 'color')
                        <div
                            x-show="groups.includes('color')"
                            class="flex items-center gap-1"
                        >
                            <tk:color-picker
                                :attributes="TALLKit::attributesMerge(
                                        $attributes->prefixed('toolbar-button:'),
                                        $attributes->prefixed('toolbar-button-text-color:'),
                                    )
                                "
                                @picked="setColor($event.detail.value)"
                                trigger="button"
                                preview="underline"
                                icon="mdi:palette"
                                trigger:tooltip="Text color"
                                live="textStyle('color')"
                            />

                            <tk:color-picker
                                :attributes="TALLKit::attributesMerge(
                                        $attributes->prefixed('toolbar-button:'),
                                        $attributes->prefixed('toolbar-button-highlight-color:'),
                                    )
                                "
                                @picked="setBackgroundColor($event.detail.value)"
                                trigger="button"
                                preview="underline"
                                icon="material-symbols:highlight"
                                trigger:tooltip="Highlight color"
                                live="textStyle('backgroundColor')"
                            />
                        </div>
                    @elseif ($section['type'] === 'size')
                        <div
                            x-show="groups.includes('size')"
                            class="flex items-center gap-1"
                        >
                            <tk:dropdown :attributes="$attributes->prefixed('toolbar-size:')">
                                <tk:dropdown.button
                                    :attributes="TALLKit::attributesMerge(
                                            $attributes->prefixed('toolbar-button:'),
                                            $attributes->prefixed('toolbar-button-size:'),
                                        )
                                        ->classes('h-auto w-auto rounded-md px-2 py-1.5 text-xs')
                                    "
                                    label="Size"
                                    variant="subtle"
                                />

                                <tk:menu :attributes="$attributes->prefixed('toolbar-size-menu:')->classes('w-32')">
                                    @foreach ($toolbarFontSizes as $fontSize)
                                        <tk:menu.item
                                            :attributes="$attributes->prefixed('toolbar-size-menu-item:')"
                                            @click="setFontSize('{{ $fontSize['value'] }}')"
                                            label="{{ $fontSize['label'] }}"
                                        />
                                    @endforeach

                                    <tk:menu.separator :attributes="$attributes->prefixed('toolbar-size-menu-separator:')" />

                                    <tk:menu.item
                                        :attributes="TALLKit::attributesMerge(
                                                $attributes->prefixed('toolbar-size-menu-item:'),
                                                $attributes->prefixed('toolbar-size-menu-item-reset:'),
                                            )
                                        "
                                        label="Reset"
                                        @click="setFontSize('')"
                                    />
                                </tk:menu>
                            </tk:dropdown>
                        </div>
                    @endif

                    @if (count($section['remainingGroups']))
                        <div
                            x-show="{{ Js::from($section['groups']) }}.some((g) => groups.includes(g)) && {{ Js::from($section['remainingGroups']) }}.some((g) => groups.includes(g))"
                            {{
                                $attributes->prefixed('toolbar-separator:')
                                    ->classes('h-5 w-px bg-zinc-200 dark:bg-white/10')
                            }}
                        ></div>
                    @endif
                @endforeach
            </div>

            <div x-ref="root"></div>
        </div>
    </tk:field.control>
</tk:field.wrapper>
