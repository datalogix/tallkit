@props([
    'size' => null,
    'color' => null,
    'types' => null,
])
<div
    x-bind:{{ TALLKit::dataKey('upload-item') }}="file.id"
    {{
        $attributes->whereDoesntStartWith([
            'icon:', 'file-name:', 'error-message:', 'progress:',
            'view:', 'retry:', 'cancel:', 'remove:',
        ])->classes(
            '
                group/chip
                flex items-center max-w-full rounded-lg
                border border-zinc-300 dark:border-white/10
                bg-zinc-50 dark:bg-white/5
            ',
            TALLKit::gap(size: $size, mode: 'small'),
            TALLKit::paddingInline(size: $size, mode: 'small'),
            TALLKit::paddingBlock(size: $size, mode: 'smallest'),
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

    <span
        {{
            $attributes->prefixed('file-name:')
                ->classes(
                    'truncate',
                    TALLKit::fontSize(size: TALLKit::shiftSize(size: $size))
                )
        }}
        x-text="file.name"
        :title="sortable ? file.name + ' · ' + sortHint : file.name"
        @click="file.url && viewFile(file.id)"
    ></span>

    <template x-if="file.status === 'error'">
        <span
            {{
                $attributes->prefixed('error-message:')
                    ->classes(
                        'truncate',
                        TALLKit::text(color: 'red'),
                        TALLKit::fontSize(size: TALLKit::shiftSize(size: $size, move: -1))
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

    <template x-if="file.status === 'uploading'">
        <div class="w-10 shrink-0">
            <tk:progress
                :attributes="$attributes->prefixed('progress:')"
                :size="TALLKit::shiftSize(size: $size, move: -2)"
                position="none"
                :color="$color ?: 'blue'"
                variable="file.progress"
            />
        </div>
    </template>

    <tk:button
        :attributes="$attributes->prefixed('view:')"
        tooltip="View"
        ::aria-label="{{ TALLKit::jsTranslate('View :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size, move: -1)"
        x-show="file.url"
        variant="none"
        circle
        icon="mdi:eye"
        @click="viewFile(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('retry:')"
        tooltip="Retry"
        ::aria-label="{{ TALLKit::jsTranslate('Retry upload of :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size, move: -1)"
        x-show="canRetry(file)"
        variant="none"
        circle
        icon="mdi:refresh"
        @click="retryUpload(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('cancel:')"
        tooltip="Cancel"
        ::aria-label="{{ TALLKit::jsTranslate('Cancel upload of :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size, move: -1)"
        x-show="file.status === 'uploading'"
        variant="none"
        circle
        icon="mdi:close"
        @click="cancelUpload(file.id)"
    />

    <tk:button
        :attributes="$attributes->prefixed('remove:')"
        tooltip="Remove"
        ::aria-label="{{ TALLKit::jsTranslate('Remove :name', ['name' => 'file.name']) }}"
        :size="TALLKit::shiftSize(size: $size, move: -1)"
        x-show="file.status !== 'uploading'"
        variant="none"
        circle
        icon="mdi:trash"
        ::aria-describedby="sortable ? sortHintId : null"
        @click="removeFile(file.id)"
    />
</div>
