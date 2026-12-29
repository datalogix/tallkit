@props([
    'items' => null,
    'max' => null,
    'size' => null,
    'square' => null,
])
<div {{
    $attributes->withDataKey('avatar-group')->merge(['role' => 'group'])->classes(
        'flex isolate [&>*]:ring-2 [&>*]:ring-white dark:[&>*]:ring-zinc-900',
        match ($size) {
            'xs' => '-space-x-1.5',
            'sm' => '-space-x-2',
            'lg' => '-space-x-2.5',
            'xl' => '-space-x-3',
            '2xl' => '-space-x-3.5',
            '3xl' => '-space-x-4',
            default => '-space-x-2',
        },
    )
}}>
    @foreach (collect($items)->take($max) as $avatar)
        <tk:avatar
            :attributes="TALLKit::attributesMerge(is_object($avatar) && ! $avatar instanceof Illuminate\View\ComponentAttributeBag ? ['user' => $avatar] : TALLKit::attributesFromItem($avatar, 'name'))"
            :$size
            :$square
        />
    @endforeach

    @if ($max && collect($items)->count() > $max)
        @php($more = TALLKit::translated(__(':count more', ['count' => collect($items)->count() - $max])))
        {{-- Without :user="false" it would take the signed-in user's name and photo. --}}
        <tk:avatar
            initials="+{{ collect($items)->count() - $max }}"
            :alt="$more"
            :tooltip="$more"
            :user="false"
            :$size
            :$square
        />
    @endif

    {{ $slot }}
</div>
