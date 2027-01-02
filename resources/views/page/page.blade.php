@props([
    'breakpoint' => null,
    'menu' => null,
])
<tk:section :attributes="$attributes->whereDoesntStartWith(['container:', 'menu:', 'nav:', 'select:', 'area:'])">
    @if (TALLKit::hasContent($header ?? null))
        <x-slot:append :attributes="$header->attributes">{{ $header }}</x-slot:append>
    @endif

    @if (TALLKit::hasContent($actions ?? null))
        <x-slot:actions :attributes="$actions->attributes">{{ $actions }}</x-slot:actions>
    @endif

    <div {{
        $attributes->prefixed('container:')->classes(
            'flex items-start',
            match ($breakpoint) {
                'sm' => 'max-sm:flex-col',
                default => 'max-md:flex-col',
                'lg' => 'max-lg:flex-col',
                'xl' => 'max-xl:flex-col',
                '2xl' => 'max-2xl:flex-col',
            },
        )
    }}>
        @if (collect($menu)->isNotEmpty())
            <div {{
                $attributes->prefixed('menu:')->classes(
                    'w-full me-16 pb-6',
                    match ($breakpoint) {
                        'sm' => 'sm:w-[220px]',
                        default => 'md:w-[220px]',
                        'lg' => 'lg:w-[220px]',
                        'xl' => 'xl:w-[220px]',
                        '2xl' => '2xl:w-[220px]',
                    },
                )
            }}>
                <tk:nav
                    :attributes="$attributes->prefixed('nav:')->classes(
                        match ($breakpoint) {
                            'sm' => 'max-sm:hidden',
                            default => 'max-md:hidden',
                            'lg' => 'max-lg:hidden',
                            'xl' => 'max-xl:hidden',
                            '2xl' => 'max-2xl:hidden',
                        },
                    )"
                    :items="$menu"
                    label="Sections"
                    list
                />
                @php
                    $options = collect($menu)->map(fn ($item) => [
                        'id' => data_get($item, 'href') ?? TALLKit::routeDetect(data_get($item, 'route'), data_get($item, 'parameters'), null),
                        'name' => data_get($item, 'label') ?? data_get($item, 'name') ?? data_get($item, 'title'),
                        'current' => data_get($item, 'current'),
                    ]);
                @endphp
                <tk:select
                    :attributes="$attributes->prefixed('select:')->classes(
                        match ($breakpoint) {
                            'sm' => 'sm:hidden',
                            default => 'md:hidden',
                            'lg' => 'lg:hidden',
                            'xl' => 'xl:hidden',
                            '2xl' => '2xl:hidden',
                        },
                    )"
                    :options="$options"
                    :value="data_get($options->first(fn ($item) => data_get($item, 'current') ?? TALLKit::isCurrentHref(data_get($item, 'id'))), 'id')"
                    :placeholder="false"
                    aria-label="Sections"
                    x-data
                    x-on:change="{{ TALLKit::isRenderingLivewire() ? 'Livewire.navigate($el.value)' : 'window.location.href = $el.value' }}"
                />
            </div>
        @endif

        <div {{ $attributes->prefixed('area:')->classes('flex-1 min-w-0 w-full space-y-6') }}>{{ $slot }}</div>
    </div>
</tk:section>
