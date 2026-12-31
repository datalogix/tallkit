@props([
    'appearance' => null,
    'menu' => null,
    'userMenu' => null,
])
<div {{
    $attributes
        ->whereDoesntStartWith([
            'header:', 'area:', 'brand:', 'menu:', 'spacer:',
            'appearance:', 'sidebar', 'main:', 'skip-link:', 'aside:',
        ])
        ->classes('min-h-screen')
}}>
    <a
        {{
            $attributes->prefixed('skip-link:')
                ->merge(['href' => '#'.($attributes->prefixed('main:')->get('id') ?? 'main-content')])
                ->classes('
            sr-only focus:not-sr-only focus:fixed focus:top-2 focus:start-2 focus:z-50
            focus:rounded-md focus:px-3 focus:py-2 focus:text-sm focus:font-medium focus:shadow-lg
            focus:bg-white focus:text-zinc-800 dark:focus:bg-zinc-800 dark:focus:text-white
            focus-visible:tallkit-focus-outline
            ')
        }}
    >{{ __('Skip to content') }}</a>
    <tk:sidebar
        :attributes="$attributes->prefixed('sidebar:')"
        sticky
        stashable
        persist
    >
        <tk:sidebar.toggle
            :attributes="$attributes->prefixed('sidebar-close:')->classes('lg:hidden')"
            icon="mdi:close"
            tooltip="Close menu"
        />

        <tk:brand
            :attributes="$attributes->prefixed('sidebar-brand:')"
            size="lg"
        > {{ $brand ?? '' }} </tk:brand>

        {{ $header ?? '' }}

        <tk:nav
            :attributes="$attributes->prefixed('sidebar-menu:')"
            label="Main menu"
            :items="$menu"
            list
        >
            {{ $nav ?? '' }}
        </tk:nav>

        {{ $sidebar ?? '' }}
    </tk:sidebar>

    <tk:header
        :attributes="$attributes->prefixed('header:')->classes('gap-2')"
        sticky
    >
        <tk:sidebar.toggle
            :attributes="$attributes->prefixed('sidebar-open:')->classes('lg:hidden')"
            tooltip="Open menu"
        />

        {{ $prepend ?? '' }}

        <tk:spacer :attributes="$attributes->prefixed('spacer:')" />

        {{ $append ?? '' }} {{ $search ?? '' }} {{ $notification ?? '' }}

        <tk:appearance.menu
            :attributes="$attributes->prefixed('appearance:')"
            :control="$appearance"
            :items="$userMenu"
        >
            {{ $avatarMenu ?? '' }}
        </tk:appearance.menu>
    </tk:header>

    <tk:main
        :attributes="$attributes->prefixed('main:')"
        container
    > {{ $slot }} </tk:main>

    @if (TALLKit::hasContent($aside ?? null))
        <tk:aside
            :attributes="$attributes->prefixed('aside:')"
            sticky
        > {{ $aside }} </tk:aside>
    @endif
</div>
