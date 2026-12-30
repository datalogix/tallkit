@props([
    'flashed' => true,
])
<div
    wire:ignore
    x-data="toast({{
        Js::from([
            'flashed' => $flashed ? TALLKit::pullFlashedToasts() : [],
            'texts' => [
                'loading' => __('Loading...'),
                'success' => __('Success!'),
                'error' => __('Error!'),
            ],
        ])
    }})"
    tabindex="-1"
    {{
        $attributes
            ->whereDoesntStartWith([
                'position:', 'container:', 'area:', 'content:',
                'icon', 'title:', 'message:', 'actions:', 'close:',
                'progress:',
            ])
            ->classes('fixed inset-0 overflow-hidden pointer-events-none z-9999999')
    }}
>
    @foreach (['top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right'] as $position)
        <div {{
            $attributes->prefixed('position:')->classes(
                'absolute flex flex-col',
                str_contains($position, 'top') ? 'flex-col-reverse' : null,
                match ($position) {
                    'top-left' => 'top-2 left-2 items-start',
                    'top-center' => 'top-2 left-1/2 -translate-x-1/2 items-center',
                    'top-right' => 'top-2 right-2 items-end',
                    'bottom-left' => 'bottom-2 left-2 items-start',
                    'bottom-center' => 'bottom-2 left-1/2 -translate-x-1/2 items-center',
                    'bottom-right' => 'bottom-2 right-2 items-end',
                },
            )
        }}>
            <template
                x-for="toast in getToastsByPosition('{{ $position }}')"
                :key="toast.id"
            >
                <tk:transition
                    :animation="match ($position) {
                        'top-left', 'bottom-left' => 'slide-right-full',
                        'top-right', 'bottom-right' => 'slide-left-full',
                        'top-center' => 'slide-down-full',
                        'bottom-center' => 'slide-up-full',
                        default => 'none',
                    }"
                    :attributes="
                        $attributes->prefixed('container:')->classes(
                            '
                                m-1 shadow-lg rounded-xl border
                                relative overflow-hidden
                                flex items-start pointer-events-auto
                                touch-pan-y
                            '
                        )->merge(['x-bind:'.TALLKit::dataKey('toast-id') => 'toast.id'])
                    "
                    ::style="toast.swipe
                        ? {
                              transform: `translateX(${toast.currentX}px)`,
                              opacity: 1 - Math.min(Math.abs(toast.currentX) / 150, 1),
                          }
                        : {}"
                    ::class="{
                        'gap-3 max-w-xs p-3 text-[11px] **:data-tallkit-icon:mt-0.5 **:data-tallkit-icon:size-3':
                            toast.size === 'xs',
                        'gap-3 max-w-xs p-3 text-xs **:data-tallkit-icon:mt-px **:data-tallkit-icon:size-3.5':
                            toast.size === 'sm',
                        'gap-4 max-w-sm p-4 text-sm **:data-tallkit-icon:mt-0.5 **:data-tallkit-icon:size-4':
                            ! toast.size || toast.size === 'md',
                        'gap-4 max-w-sm p-4 text-base **:data-tallkit-icon:mt-1 **:data-tallkit-icon:size-4.5':
                            toast.size === 'lg',
                        'gap-5 max-w-md p-5 text-lg **:data-tallkit-icon:mt-1 **:data-tallkit-icon:size-5':
                            toast.size === 'xl',
                        'gap-5 max-w-md p-5 text-xl **:data-tallkit-icon:mt-1 **:data-tallkit-icon:size-5.5':
                            toast.size === '2xl',
                        'gap-6 max-w-lg p-6 text-2xl **:data-tallkit-icon:mt-1 **:data-tallkit-icon:size-6':
                            toast.size === '3xl',

                        'bg-white dark:bg-zinc-700 border-zinc-200 dark:border-white/10': ! toast.invert,
                        'bg-zinc-700 dark:bg-white border-white/10 dark:border-zinc-200': toast.invert,
                    }"
                    x-show="toast.visible"
                    @click.stop="toast.swiping && $event.preventDefault()"
                    @pointerenter="$event.pointerType === 'mouse' && toast.pauseOnHover && toast.pause('hover')"
                    @pointerleave="$event.pointerType === 'mouse' && toast.pauseOnHover && toast.resume('hover')"
                    @focusin="toast.pause('focus')"
                    @focusout="! $el.contains($event.relatedTarget) && toast.resume('focus')"
                    @pointerdown="toast.swipe && toast.onPointerDown($event)"
                    @pointermove="toast.swipe && toast.onPointerMove($event)"
                    @pointerup="toast.swipe && toast.onPointerUp($event)"
                    @pointercancel="toast.swipe && toast.onPointerCancel()"
                >
                    <tk:icon
                        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon:'), $attributes->prefixed('icon-success:'))->classes('shrink-0')"
                        ::class="toast.invert
                            ? 'text-green-400 dark:text-green-600'
                            : 'text-green-600 dark:text-green-400'"
                        x-show="toast.type === 'success'"
                        name="mdi:check-circle"
                    />
                    <tk:icon
                        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon:'), $attributes->prefixed('icon-info:'))->classes('shrink-0')"
                        ::class="toast.invert ? 'text-blue-400 dark:text-blue-600' : 'text-blue-600 dark:text-blue-400'"
                        x-show="toast.type === 'info'"
                        name="mdi:info"
                    />
                    <tk:icon
                        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon:'), $attributes->prefixed('icon-error:'))->classes('shrink-0')"
                        ::class="toast.invert ? 'text-red-400 dark:text-red-600' : 'text-red-600 dark:text-red-400'"
                        x-show="toast.type === 'error'"
                        name="mdi:cancel"
                    />
                    <tk:icon
                        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon:'), $attributes->prefixed('icon-warning:'))->classes('shrink-0')"
                        ::class="toast.invert
                            ? 'text-amber-400 dark:text-amber-600'
                            : 'text-amber-600 dark:text-amber-400'"
                        x-show="toast.type === 'warning'"
                        name="mdi:warning"
                    />
                    <tk:loading
                        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon:'), $attributes->prefixed('icon-loading:'))->classes('shrink-0')"
                        ::class="toast.invert ? 'text-zinc-400 dark:text-zinc-500' : 'text-zinc-500 dark:text-zinc-400'"
                        x-show="toast.type === 'loading'"
                        :announce="false"
                    />
                    <div class="flex flex-1 flex-col gap-2">
                        <div
                            {{ $attributes->prefixed('title:')->classes('font-medium') }}
                            :class="toast.invert ? 'text-white dark:text-zinc-800' : 'text-zinc-800 dark:text-white'"
                            x-effect="showContent($el, toast.title || toast.message, toast.html)"
                        ></div>
                        <div
                            {{ $attributes->prefixed('message:')->classes('font-normal') }}
                            :class="toast.invert
                                ? 'text-zinc-300 dark:text-zinc-500'
                                : 'text-zinc-500 dark:text-zinc-300'"
                            x-show="toast.title && toast.message"
                            x-effect="showContent($el, toast.message, toast.html)"
                        ></div>
                        <div
                            x-show="toast.actions && toast.actions.length"
                            class="mt-2 flex items-center gap-1"
                        >
                            <template
                                x-for="(action, index) in (toast.actions ?? [])"
                                :key="index"
                            >
                                <div class="flex items-center">
                                    <a
                                        x-show="action.href"
                                        :href="action.href"
                                        :target="action.target ?? null"
                                        x-text="action.label"
                                        {{
                                            $attributes->prefixed('actions:')->classes(
                                                'inline-flex h-8 items-center justify-center rounded-md px-3 text-sm font-medium whitespace-nowrap'
                                            )
                                        }}
                                        :class="toast.invert
                                            ? 'bg-white/10 hover:bg-white/20 text-white dark:bg-zinc-800/5 dark:hover:bg-zinc-800/10 dark:text-zinc-800'
                                            : 'bg-zinc-800/5 hover:bg-zinc-800/10 text-zinc-800 dark:bg-white/10 dark:hover:bg-white/20 dark:text-white'"
                                    ></a>
                                    <button
                                        x-show="! action.href"
                                        type="button"
                                        @click="action.run()"
                                        :disabled="action.loading"
                                        {{
                                            $attributes->prefixed('actions:')->classes(
                                                'inline-flex h-8 items-center justify-center gap-2 rounded-md px-3 text-sm font-medium whitespace-nowrap disabled:opacity-50 disabled:cursor-default'
                                            )
                                        }}
                                        :class="toast.invert
                                            ? 'bg-white/10 hover:bg-white/20 text-white dark:bg-zinc-800/5 dark:hover:bg-zinc-800/10 dark:text-zinc-800'
                                            : 'bg-zinc-800/5 hover:bg-zinc-800/10 text-zinc-800 dark:bg-white/10 dark:hover:bg-white/20 dark:text-white'"
                                    >
                                        <span
                                            x-show="! action.loading"
                                            x-text="action.label"
                                        ></span>
                                        <tk:loading
                                            x-show="action.loading"
                                            ::class="'size-4'"
                                        />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                    <tk:button
                        :attributes="$attributes->prefixed('close:')"
                        tooltip="Close"
                        ::class="toast.invert
                            ? 'text-white hover:text-zinc-300 dark:text-zinc-800 dark:hover:text-zinc-500'
                            : ''"
                        x-on:click="removeToast(toast.id)"
                        icon="mdi:close"
                        variant="none"
                    />
                    <div
                        x-show="toast.progress && toast.duration"
                        {{ $attributes->prefixed('progress:')->classes('h-full absolute inset-0 pointer-events-none origin-left rtl:origin-right')->withDataKey('toast-progress') }}
                        :class="toast.invert ? 'bg-black/15 dark:bg-black/5' : 'bg-black/2 dark:bg-black/5'"
                    ></div>
                </tk:transition>
            </template>
        </div>
    @endforeach
</div>
