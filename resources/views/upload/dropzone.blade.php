@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'multiple' => null,
    'variant' => null,
    'color' => null,
    'tooltip' => null,
])
@php
    $label ??= match ($variant) {
        'avatar', 'logo', 'gallery' => null,
        'button', 'inline' => $multiple ? 'Select files' : 'Select file',
        'document' => null,
        'list' => $multiple ? 'Add files' : 'Add file',
        default => 'Drag or click to select',
    };
    $icon ??= match ($variant) {
        'avatar' => 'mdi:camera-outline',
        'logo' => 'mdi:image-outline',
        default => 'mdi:cloud-upload-outline',
    };
    $tooltip ??= match ($variant) {
        'avatar' => 'Upload photo',
        'logo' => 'Upload logo',
        default => null,
    };
    // The logo is a square rounded by its size, as tk:avatar logo square; the avatar a circle.
    $pictured = in_array($variant, ['avatar', 'logo'], true);
    $rounded = $variant === 'logo' ? Str::afterLast(TALLKit::roundedSize(size: $size), ':') : 'rounded-full';
    $edgePosition = $variant === 'logo' ? 'top-0 end-0' : 'top-[14.6%] end-[14.6%]';
    $edgeButton = match ($size) {
        'xs', 'sm' => ['size-4! p-0!', 'size-2.5!'],
        'xl', '2xl', '3xl' => ['size-6! p-0!', 'size-3.5!'],
        default => ['size-5! p-0!', 'size-3!'],
    };
    $ariaLabel ??= match (true) {
        // The initials are not a name for the button: its tooltip is.
        $pictured => TALLKit::hasContent($label) ? TALLKit::stringOr($tooltip) : null,
        in_array($variant, ['button', 'list'], true) || TALLKit::hasContent($label) => null,
        default => $multiple ? 'Add files' : 'Add file',
    };

    $button = $attributes->withElementProps(get_defined_vars(), ['tooltip' => null])
        ->whereDoesntStartWith(['container:', 'edit:', 'remove:', 'cancel:', 'progress:']);
@endphp
<div
    {{
        $attributes->prefixed('container:')
            ->withDataKey('upload-dropzone')
            ->classes([
                'relative rounded-lg transition-all',
                'peer-focus-visible/upload-input:tallkit-focus-outline',
                'inline-flex '.TALLKit::widthHeight(size: $size, mode: 'large') => $pictured,
                'flex flex-col items-start gap-2 w-full' => $variant === 'button' && $multiple,
                'flex flex-col gap-2 w-full' => $variant === 'list' && $multiple,
                'inline-flex max-w-full items-start flex-col gap-2' => in_array($variant, ['button', 'list']) && ! $multiple,
                'flex w-full' => in_array($variant, ['inline', 'document']),
                'flex flex-wrap gap-4' => ! in_array($variant, ['avatar', 'logo', 'button', 'list', 'inline', 'document']),
                'w-fit max-w-full' => ! $multiple && ! in_array($variant, ['avatar', 'logo', 'button', 'list', 'inline', 'document']),
                $rounded => $pictured,
            ])
    }}
    @if ($pictured)
        :class="{
            'ring-2': dragOver,
            '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOver,
            '{{ TALLKit::faintBackground(color: $color ?: 'blue') }}': dragOver,
        }"
    @endif
>
    @if ($pictured)
        <tk:button
            x-show="files.length === 0"
            :attributes="$button->classes('size-full border-2 border-dashed', $rounded)"
            :$size
            tabindex="-1"
            @click="selectFile"
        />

        {{ $slot }}

        <tk:button
            x-show="files.length > 0"
            :attributes="$attributes->prefixed('edit:')->classes('absolute inset-0 size-full! p-0! shadow', $rounded)"
            icon="mdi:pencil"
            :tooltip="$variant === 'logo' ? 'Change logo' : 'Change photo'"
            :size="TALLKit::shiftSize(size: $size)"
            variant="filled"
            tabindex="-1"
            @click="selectFile"
        />

        <div
            {{
                $attributes->prefixed('progress:')
                    ->classes(
                        'pointer-events-none absolute inset-0 flex items-center justify-center bg-black/50 text-white tabular-nums',
                        $rounded,
                        TALLKit::fontSize(size: TALLKit::shiftSize(size: $size))
                    )
                    ->merge(['aria-label' => __('Upload progress')])
            }}
            x-show="files[0]?.status === 'uploading'"
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="files[0]?.progress ?? 0"
            x-text="(files[0]?.progress ?? 0) + '%'"
        ></div>

        <tk:button
            x-show="files[0]?.status === 'uploading'"
            :attributes="$attributes->prefixed('cancel:')->classes('absolute z-10 shadow -translate-y-1/2 translate-x-1/2 rtl:-translate-x-1/2', $edgePosition, $edgeButton[0])"
            icon="mdi:close"
            tooltip="Cancel"
            size="xs"
            :icon:class="$edgeButton[1]"
            variant="filled"
            circle
            @click="cancelUpload(files[0].id)"
        />

        <tk:button
            x-show="files.length > 0 && files[0].status !== 'uploading'"
            :attributes="$attributes->prefixed('remove:')->classes('absolute z-10 shadow -translate-y-1/2 translate-x-1/2 rtl:-translate-x-1/2', $edgePosition, $edgeButton[0])"
            icon="mdi:trash"
            :tooltip="$variant === 'logo' ? 'Remove logo' : 'Remove photo'"
            size="xs"
            :icon:class="$edgeButton[1]"
            variant="filled"
            circle
            @click="removeFile(files[0].id)"
        />
    @elseif ($variant === 'button')
        <tk:button
            :attributes="$button"
            :$size
            tabindex="-1"
            ::class="{
                'ring-2': dragOver && dragOverIndex === null,
                '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
            }"
            @click="selectFile"
        />

        {{ $slot }}
    @elseif ($variant === 'inline')
        <div
            class="tallkit-control-surface tallkit-control-transition relative flex w-full min-w-0 items-center overflow-hidden {{ TALLKit::height(size: $size) }} {{ TALLKit::roundedSize(size: $size, mode: 'large') }} {{ TALLKit::gap(size: $size) }} {{ TALLKit::paddingInline(size: $size, mode: 'smallest') }}"
            :class="{
                'ring-2': dragOver,
                '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOver,
                'border-red-400 dark:border-red-500': files.some((file) => file.status === 'error'),
            }"
        >
            <tk:button
                :attributes="$button"
                :size="TALLKit::shiftSize(size: $size)"
                variant="subtle"
                tabindex="-1"
                @click="selectFile"
            />

            <span
                class="min-w-0 flex-1 truncate {{ TALLKit::fontSize(size: $size) }}"
                :class="files.length ? '{{ TALLKit::neutralText() }}' : '{{ TALLKit::neutralText(variant: 'subtle') }}'"
                x-text="files.length === 0 ? {{ Js::from(__('No file selected')) }} : files.length === 1 ? files[0].name : {{ TALLKit::jsTranslate(':count files', ['count' => 'files.length']) }}"
                :title="files.map((file) => file.name).join(', ')"
            ></span>

            <template x-if="files.length === 1 && files[0].status === 'error'">
                <span
                    class="max-w-1/2 truncate {{ TALLKit::text(color: 'red') }} {{ TALLKit::fontSize(size: TALLKit::shiftSize(size: $size)) }}"
                    role="alert"
                    x-text="files[0].error"
                ></span>
            </template>

            <tk:button
                :attributes="$attributes->prefixed('view:')"
                tooltip="View"
                :size="TALLKit::shiftSize(size: $size)"
                x-show="files.length === 1 && files[0].url"
                variant="none"
                circle
                icon="mdi:eye"
                @click="viewFile(files[0].id)"
            />

            <tk:button
                :attributes="$attributes->prefixed('cancel:')"
                tooltip="Cancel"
                :size="TALLKit::shiftSize(size: $size)"
                x-show="files.some((file) => file.status === 'uploading')"
                variant="none"
                circle
                icon="mdi:close"
                @click="files.filter((file) => file.status === 'uploading').forEach((file) => cancelUpload(file.id))"
            />

            <tk:button
                :attributes="$attributes->prefixed('remove:')"
                :tooltip="$multiple ? 'Remove all' : 'Remove'"
                :size="TALLKit::shiftSize(size: $size)"
                x-show="files.length > 0 && ! files.some((file) => file.status === 'uploading')"
                variant="none"
                circle
                icon="mdi:trash"
                @click="files.slice().forEach((file) => removeFile(file.id))"
            />

            <template x-if="files.some((file) => file.status === 'uploading')">
                <tk:progress
                    :attributes="$attributes->prefixed('progress:')"
                    variable="aggregateProgress()"
                    overlay="bottom"
                    :color="$color ?: 'blue'"
                />
            </template>
        </div>

        {{ $slot }}
    @elseif ($variant === 'document')
        <div
            class="relative flex w-full flex-col items-center overflow-hidden border-2 border-dashed text-center {{ TALLKit::roundedSize(size: $size, mode: 'large') }} {{ TALLKit::gap(size: $size, mode: 'small') }} {{ TALLKit::padding(size: $size, mode: 'largest') }}"
            :class="{
                'border-zinc-300 dark:border-white/20': ! dragOver && ! files.some((file) => file.status === 'done' || file.url),
                '{{ TALLKit::border(color: 'green') }}': ! dragOver && files.some((file) => file.status === 'done' || file.url),
                'ring-2 {{ TALLKit::ring(color: $color ?: 'blue') }} {{ TALLKit::ringBorder(color: $color ?: 'blue') }}': dragOver,
                'border-red-400 dark:border-red-500': files.some((file) => file.status === 'error'),
            }"
        >
            <tk:icon
                x-show="files.length === 0"
                icon="mdi:file-document-outline"
                :size="TALLKit::shiftSize(size: $size, move: 3)"
                :class="TALLKit::neutralText(variant: 'subtle')"
            />
            <tk:icon
                x-show="files.length > 0"
                icon="mdi:file-check-outline"
                :size="TALLKit::shiftSize(size: $size, move: 3)"
                :class="TALLKit::text(color: 'green')"
            />

            <tk:text
                :attributes="$attributes->prefixed('title:')"
                :label="$label"
                :$size
                variant="strong"
                weight
            />

            <tk:text
                x-show="files.length === 0"
                :size="TALLKit::shiftSize(size: $size)"
                variant="subtle"
                label="Pending"
            />
            <span
                x-show="files.length > 0"
                class="max-w-full truncate {{ TALLKit::fontSize(size: TALLKit::shiftSize(size: $size)) }} {{ TALLKit::neutralText(variant: 'subtle') }}"
                x-text="files.map((file) => file.name).join(', ')"
            ></span>

            <template x-if="files.some((file) => file.status === 'error')">
                <span
                    class="{{ TALLKit::text(color: 'red') }} {{ TALLKit::fontSize(size: TALLKit::shiftSize(size: $size)) }}"
                    role="alert"
                    x-text="files.find((file) => file.status === 'error').error"
                ></span>
            </template>

            <div class="flex flex-wrap items-center justify-center {{ TALLKit::gap(size: $size, mode: 'small') }}">
                <tk:button
                    :attributes="$button->except(['label', 'icon'])"
                    :size="TALLKit::shiftSize(size: $size)"
                    x-show="files.length === 0"
                    icon="mdi:cloud-upload-outline"
                    :label="$multiple ? 'Select files' : 'Select file'"
                    tabindex="-1"
                    @click="selectFile"
                />

                <tk:button
                    :attributes="$attributes->prefixed('view:')"
                    tooltip="View"
                    :size="TALLKit::shiftSize(size: $size)"
                    x-show="files.length === 1 && files[0].url"
                    variant="subtle"
                    icon="mdi:eye"
                    @click="viewFile(files[0].id)"
                />

                <tk:button
                    :attributes="$attributes->prefixed('replace:')"
                    :size="TALLKit::shiftSize(size: $size)"
                    x-show="files.length > 0 && ! files.some((file) => file.status === 'uploading')"
                    variant="subtle"
                    :icon="$multiple ? 'mdi:plus' : 'mdi:refresh'"
                    :label="$multiple ? 'Add files' : 'Replace'"
                    tabindex="-1"
                    @click="selectFile"
                />

                <tk:button
                    :attributes="$attributes->prefixed('cancel:')"
                    tooltip="Cancel"
                    :size="TALLKit::shiftSize(size: $size)"
                    x-show="files.some((file) => file.status === 'uploading')"
                    variant="subtle"
                    icon="mdi:close"
                    @click="
                        files.filter((file) => file.status === 'uploading').forEach((file) => cancelUpload(file.id))
                    "
                />

                <tk:button
                    :attributes="$attributes->prefixed('remove:')"
                    tooltip="Remove"
                    :size="TALLKit::shiftSize(size: $size)"
                    x-show="files.length > 0 && ! files.some((file) => file.status === 'uploading')"
                    variant="subtle"
                    icon="mdi:trash"
                    @click="files.slice().forEach((file) => removeFile(file.id))"
                />
            </div>

            <template x-if="files.some((file) => file.status === 'uploading')">
                <tk:progress
                    :attributes="$attributes->prefixed('progress:')"
                    variable="aggregateProgress()"
                    overlay="bottom"
                    :color="$color ?: 'blue'"
                />
            </template>
        </div>

        {{ $slot }}
    @elseif ($variant === 'list')
        <tk:button
            :attributes="$button->classes('justify-start border border-dashed')"
            :$size
            tabindex="-1"
            ::class="{
                'ring-2': dragOver && dragOverIndex === null,
                '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
                '{{ TALLKit::ringBorder(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
            }"
            variant="outline"
            @click="selectFile"
        />

        {{ $slot }}
    @else
        <tk:button
            x-show="multiple() || files.length === 0"
            :attributes="$button
                ->classes([
                    'flex-col border-2 border-dashed whitespace-normal',
                    'w-full' => $multiple,
                    match ($size) {
                        'xs' => 'h-40 w-40',
                        'sm' => 'h-44 w-44',
                        'lg' => 'h-52 w-52',
                        'xl' => 'h-56 w-56',
                        '2xl' => 'h-60 w-60',
                        '3xl' => 'h-64 w-64',
                        default => 'h-48 w-48',
                    } => ! $multiple,
                    match ($size) {
                        'xs' => 'h-24',
                        'sm' => 'h-28',
                        'lg' => 'h-36',
                        'xl' => 'h-40',
                        '2xl' => 'h-44',
                        '3xl' => 'h-48',
                        default => 'h-32',
                    } => $multiple,
                ])
            "
            :$size
            tabindex="-1"
            ::class="{
                'ring-2': dragOver && dragOverIndex === null,
                '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
                '{{ TALLKit::faintBackground(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
                '{{ TALLKit::ringBorder(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
                '{{ TALLKit::text(color: $color ?: 'blue') }}': dragOver && dragOverIndex === null,
            }"
            :icon:size="TALLKit::shiftSize(size: $size, move: 1)"
            @click="selectFile"
        />

        {{ $slot }}
    @endif
</div>
