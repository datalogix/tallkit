@props([
    'size' => null,
    'color' => null,
    'types' => null,
])
<div
    x-bind:{{ TALLKit::dataKey('upload-item') }}="file.id"
    {{
        $attributes->whereDoesntStartWith([
            'icon:', 'view:', 'retry:', 'cancel:', 'remove:',
            'progress:', 'file-name:', 'file-size:', 'error-message:',
        ])->classes(
            '
        group/row
        flex max-w-full items-center rounded-lg
        border border-zinc-300 dark:border-white/10',
            TALLKit::gap(size: $size),
            TALLKit::paddingInline(size: $size),
            TALLKit::paddingBlock(size: $size, mode: 'small'),
        )
    }}
    :class="{
        'ring-2': dragOverIndex === index,
        '{{ TALLKit::ring(color: $color ?: 'blue') }}': dragOverIndex === index,
        'border-red-400 dark:border-red-500': file.status === 'error',
    }"
    :draggable="sortable"
    @dragstart="dragStart(index, $event)"
    @dragover.prevent="dragOverTile(index, $event)"
    @dragleave.prevent="dragLeaveTile(index, $event)"
    @drop.prevent.stop="dropOnTile(index, $event)"
    @dragend="dragEnd"
    @keydown.alt.up.prevent="moveByKey(index, 'up')"
    @keydown.alt.down.prevent="moveByKey(index, 'down')"
    @keydown.alt.left.prevent="moveByKey(index, 'left')"
    @keydown.alt.right.prevent="moveByKey(index, 'right')"
>
    <tk:upload.type-icon
        :attributes="$attributes->prefixed('icon:')->classes('shrink-0', TALLKit::neutralText(variant: 'subtle'))"
        :$size
        :$types
    />

    <div class="flex min-w-0 flex-1 flex-col">
        <span
            {{
                $attributes->prefixed('file-name:')
                    ->classes('truncate', TALLKit::fontSize(size: $size))
            }}
            x-text="file.name"
            :title="sortable ? file.name + ' · ' + sortHint : file.name"
        ></span>

        <template x-if="file.status === 'uploading'">
            <tk:progress
                :attributes="$attributes->prefixed('progress:')"
                :size="TALLKit::shiftSize(size: $size)"
                position="none"
                :color="$color ?: 'blue'"
                variable="file.progress"
            />
        </template>

        <template x-if="file.status === 'error'">
            <span
                {{
                    $attributes->prefixed('error-message:')
                        ->classes(
                            'truncate',
                            TALLKit::text(color: 'red'),
                            TALLKit::fontSize(size: TALLKit::shiftSize(size: $size))
                        )
                }}
                role="alert"
            >
                <span
                    class="sr-only"
                    x-text="file.name + ': '"
                ></span>
                <span x-text="file.error"></span>
            </span>
        </template>

        <template x-if="file.status !== 'uploading' && file.status !== 'error'">
            <span
                {{
                    $attributes->prefixed('file-size:')
                        ->classes(
                            TALLKit::neutralText(variant: 'subtle'),
                            TALLKit::fontSize(size: TALLKit::shiftSize(size: $size))
                        )
                }}
                x-text="formatSize(file.size)"
            ></span>
        </template>
    </div>

    <tk:button
        :attributes="$attributes->prefixed('view:')"
        tooltip="View"
        ::aria-label="{{ TALLKit::jsTranslate('View :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size)"
        x-show="file.url"
        variant="none"
        icon="mdi:eye"
        @click="viewFile(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('retry:')"
        tooltip="Retry"
        ::aria-label="{{ TALLKit::jsTranslate('Retry upload of :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size)"
        x-show="canRetry(file)"
        variant="none"
        icon="mdi:refresh"
        @click="retryUpload(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('cancel:')"
        tooltip="Cancel"
        ::aria-label="{{ TALLKit::jsTranslate('Cancel upload of :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size)"
        x-show="file.status === 'uploading'"
        variant="none"
        icon="mdi:close"
        @click="cancelUpload(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('remove:')"
        tooltip="Remove"
        ::aria-label="{{ TALLKit::jsTranslate('Remove :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size)"
        x-show="file.status !== 'uploading'"
        variant="none"
        icon="mdi:trash"
        ::aria-describedby="sortable ? sortHintId : null"
        @click="removeFile(file.id)"
    />
</div>
