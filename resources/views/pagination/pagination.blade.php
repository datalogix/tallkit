@aware(['dense'])
@props([
    'paginator',
    'scrollTo' => 'body',
    'total' => null,
    'firstPage' => null,
    'lastPage' => null,
    'eachSide' => null,
    'size' => null,
    'separator' => null,
    'dense' => null,
    'perPage' => null,
    'perPageName' => 'perPage',
    'action' => null,
    'jump' => null,
])
@php
    // The pressed button is disabled while loading, which drops its focus: the nav keeps it for keyboard users.
    $scrollIntoViewJsSnippet = '$el.closest(\'nav\')?.focus({ preventScroll: true })'.(($scrollTo !== false) ? '; ($el.closest('.Js::from($scrollTo).') || document.querySelector('.Js::from($scrollTo).'))?.scrollIntoView()' : '');
    $isPaginator = $paginator instanceof \Illuminate\Contracts\Pagination\Paginator || $paginator instanceof \Illuminate\Contracts\Pagination\CursorPaginator;
    $isArrayable = Arr::arrayable($paginator);
    $textColors = TALLKit::classes(TALLKit::neutralText());
    $isLengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    // The page size select stays while there are rows, even on one page: a smaller size brings the pages back.
    $showsNav = $isLengthAware && ($paginator->hasPages() || ($perPage && $paginator->total() > 0));
    $jump = $jump && $isLengthAware && $paginator->hasPages();
    // A simple paginator knows no total: "Page 2" and the page size go beside its buttons, the size while there are rows.
    $isSimple = $isPaginator && ! $isLengthAware && $paginator instanceof \Illuminate\Contracts\Pagination\Paginator;
    $showsSimpleNav = $isSimple ? $paginator->hasPages() || ($perPage && $paginator->isNotEmpty()) : $isPaginator && $paginator->hasPages();
@endphp
@if ($showsNav || $showsSimpleNav || (($isPaginator || $isArrayable) && $total !== false))
    <div {{
        $attributes
            ->whereDoesntStartWith([
                'separator:', 'container:', 'nav:', 'summary:', 'results:', 'total:', 'per-page:', 'jump:',
                'pages:', 'page:', 'first-page:', 'prev-page:', 'next-page:', 'last-page:', 'dots:',
            ])
            ->classes('w-full', $textColors)
    }}>
        @if ($separator !== false)
            <tk:separator :attributes="$attributes->prefixed('separator:')" />
        @endif

        <div {{
            $attributes->prefixed('container:')->dataKey('pagination-container')->classes([
                '@container py-4 px-6' => ! $dense,
                '@container p-2.5' => $dense,
            ])
        }}>
            @if (isset($results))
                {{ $results($paginator) }}
            @elseif ($showsNav)
                <nav {{ $attributes->prefixed('nav:')->classes('flex gap-1 items-center justify-between')->merge(['aria-label' => __('Pagination navigation'), 'tabindex' => '-1']) }}>
                    @if ($total !== false || $perPage || $jump)
                        <div {{ $attributes->prefixed('summary:')->classes('flex items-center gap-3') }}>
                            @if ($total !== false && $total !== 'count')
                                <tk:text
                                    :attributes="$attributes->prefixed('results:')->classes('hidden @xl:block', $textColors)"
                                    :$size
                                >
                                    {{-- One sentence to translate: word by word, a language can't reorder them. --}}
                                    {!!
                                        __('Showing :first to :last of :total :results', [
                                            'first' => '<span class="font-medium">'.e(TALLKit::formatNumber($paginator->firstItem() ?? 0)).'</span>',
                                            'last' => '<span class="font-medium">'.e(TALLKit::formatNumber($paginator->lastItem() ?? 0)).'</span>',
                                            'total' => '<span class="font-medium">'.e(TALLKit::formatNumber($paginator->total())).'</span>',
                                            'results' => e(trans_choice('result|results', $paginator->total())),
                                        ])
                                    !!}
                                </tk:text>

                                <tk:text
                                    :attributes="$attributes->prefixed('total:')->classes('@xl:hidden [overflow-wrap:normal]', $textColors)"
                                    :$size
                                >
                                    <span>{{ __('Total:') }}</span>
                                    <span class="font-medium">{{ TALLKit::formatNumber($paginator->total()) }}</span>
                                    <span>{{ trans_choice('result|results', $paginator->total()) }}</span>
                                </tk:text>
                            @endif

                            @if ($jump)
                                <tk:pagination.jump
                                    :$action
                                    :attributes="$attributes->prefixed('jump:')"
                                    :$size
                                />
                            @endif

                            @if ($perPage)
                                <tk:pagination.per-page
                                    :$action
                                    :attributes="$attributes->prefixed('per-page:')"
                                    :options="$perPage"
                                    :name="$perPageName"
                                    :$size
                                />
                            @endif

                            @if ($total === 'count')
                                {{-- Only the count, after the page field and the page size: "Page 2 of 3 · 15 · 40 results". --}}
                                <tk:text
                                    :attributes="$attributes->prefixed('total:')->classes('[overflow-wrap:normal]', $textColors)"
                                    :$size
                                >
                                    <span class="font-medium">{{ TALLKit::formatNumber($paginator->total()) }}</span>
                                    <span>{{ trans_choice('result|results', $paginator->total()) }}</span>
                                </tk:text>
                            @endif
                        </div>
                    @endif

                    <div
                        {{
                            $attributes->prefixed('pages:')->classes('
                            flex-1 flex flex-wrap rtl:flex-row-reverse
                            items-center justify-end gap-1
                            ', ['@max-4xl:flex-nowrap' => ! isset($links)])
                        }}
                    >
                        @if ($firstPage !== false)
                            <tk:pagination.first-page
                                :$action
                                :attributes="$attributes->prefixed('first-page:')->classes('hidden @xl:inline-flex')"
                                :x-on:click="$scrollIntoViewJsSnippet"
                                :$size
                            />
                        @endif

                        <tk:pagination.prev-page
                            :$action
                            :attributes="$attributes->prefixed('prev-page:')"
                            :x-on:click="$scrollIntoViewJsSnippet"
                            :$size
                        />
                        @php
                            $paginator->onEachSide($eachSide ?? $paginator->onEachSide);
                            $window = \Illuminate\Pagination\UrlWindow::make($paginator);
                            $elements = array_filter([
                                $window['first'],
                                is_array($window['slider']) ? '...' : null,
                                $window['slider'],
                                is_array($window['last']) ? '...' : null,
                                $window['last'],
                            ]);
                        @endphp
                        @isset($links)
                            {{ $links($paginator, $elements) }}
                        @else
                            @foreach ($elements as $element)
                                @if (is_string($element))
                                    <tk:text
                                        :attributes="$attributes->prefixed('dots:')->classes('px-px hidden @4xl:inline-flex')"
                                        :label="$element"
                                        :$size
                                        aria-hidden="true"
                                    />
                                @endif

                                @if (is_array($element))
                                    @foreach ($element as $page => $href)
                                        <tk:pagination.page
                                            :$action
                                            :attributes="$attributes->prefixed('page:')->classes('px-3.5 hidden @4xl:inline-flex')"
                                            :x-on:click="$scrollIntoViewJsSnippet"
                                            :$page
                                            :$size
                                        />
                                    @endforeach
                                @endif
                            @endforeach
                        @endif

                        <tk:pagination.next-page
                            :$action
                            :attributes="$attributes->prefixed('next-page:')"
                            :x-on:click="$scrollIntoViewJsSnippet"
                            :$size
                        />

                        @if ($lastPage !== false)
                            <tk:pagination.last-page
                                :$action
                                :attributes="$attributes->prefixed('last-page:')->classes('hidden @xl:inline-flex')"
                                :x-on:click="$scrollIntoViewJsSnippet"
                                :$size
                            />
                        @endif
                    </div>
                </nav>
            @elseif ($showsSimpleNav)
                <nav {{ $attributes->prefixed('nav:')->classes('flex gap-1 items-center', $isSimple && ($total !== false || $perPage) ? 'justify-between' : 'justify-end')->merge(['aria-label' => __('Pagination navigation'), 'tabindex' => '-1']) }}>
                    @if ($isSimple && ($total !== false || $perPage))
                        <div {{ $attributes->prefixed('summary:')->classes('flex items-center gap-3') }}>
                            @if ($total !== false)
                                <tk:text
                                    :attributes="$attributes->prefixed('total:')->classes('[overflow-wrap:normal]', $textColors)"
                                    :$size
                                >
                                    {{ __('Page :page', ['page' => TALLKit::formatNumber($paginator->currentPage())]) }}
                                </tk:text>
                            @endif

                            @if ($perPage)
                                <tk:pagination.per-page
                                    :$action
                                    :attributes="$attributes->prefixed('per-page:')"
                                    :options="$perPage"
                                    :name="$perPageName"
                                    :$size
                                />
                            @endif
                        </div>
                    @endif

                    <div {{ $attributes->prefixed('pages:')->classes('flex items-center justify-end gap-1') }}>
                        <tk:pagination.prev-page
                            :$action
                            :attributes="$attributes->prefixed('prev-page:')"
                            :x-on:click="$scrollIntoViewJsSnippet"
                            :$size
                        />

                        <tk:pagination.next-page
                            :$action
                            :attributes="$attributes->prefixed('next-page:')"
                            :x-on:click="$scrollIntoViewJsSnippet"
                            :$size
                        />
                    </div>
                </nav>
            @elseif ($isPaginator && $total !== false)
                <tk:text
                    :attributes="$attributes->prefixed('total:')->classes($textColors)"
                    :$size
                >
                    <span>{{ __('Total:') }}</span>
                    <span class="font-medium">{{ TALLKit::formatNumber($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $paginator->total() : $paginator->count()) }}</span>
                    <span>{{ trans_choice('result|results', ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $paginator->total() : $paginator->count())) }}</span>
                </tk:text>
            @elseif ($isArrayable && $total !== false)
                <tk:text
                    :attributes="$attributes->prefixed('total:')->classes($textColors)"
                    :$size
                >
                    <span>{{ __('Total:') }}</span>
                    <span class="font-medium">{{ TALLKit::formatNumber(collect($paginator)->count()) }}</span>
                    <span>{{ trans_choice('result|results', collect($paginator)->count()) }}</span>
                </tk:text>
            @endif
        </div>
    </div>
@endif
