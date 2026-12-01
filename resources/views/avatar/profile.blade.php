@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'description' => null,
    'actions' => null,
    'image' => null,
    'showEmail' => true,
])
@php
    [$user, $name, $email, $username] = TALLKit::userContext(attributes: $attributes);
    $image ??= data_get($user, 'image');
    $description ??= data_get($user, 'description', $showEmail ? $email : null);
@endphp
<tk:content
    :attributes="$attributes->prefixed('content:',
        with: ['container:', 'title:' => 'name:', 'description:', 'list:', 'actions:']
    )->except(['container:class', 'title:class', 'description:class'])->classes('items-center')"
    :container:class="TALLKit::classes('-space-y-px! min-w-0', $attributes->get('container:class'))"
    :$size
    :$prepend
    :title="$name"
    :title:class="TALLKit::classes('truncate block max-w-full', $attributes->get('name:class'))"
    title:scale="default"
    :$description
    :description:class="TALLKit::classes('truncate block max-w-full', $attributes->get('description:class'))"
    description:scale="small"
    description:as="span"
    :$append
    :$actions
>
    <x-slot:icon>
        <tk:avatar
            :attributes="$attributes->withProps(get_defined_vars(), array_diff_key(TALLKit::elementProps(), ['prepend' => null, 'append' => null]))->whereDoesntStartWith([
                'content:', 'container:', 'name:', 'description:', 'list:', 'actions:',
            ])"
            alt=""
            :$user
            :$name
            :$email
            :$username
            :$size
            :src="$image"
        />
    </x-slot:icon>

    {{ $slot }}
</tk:content>
