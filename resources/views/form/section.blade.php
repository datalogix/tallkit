@props([
    'size' => null,
    'prepend' => null,
    'title' => null,
    'subtitle' => null,
    'description' => null,
    'append' => null,
    'actions' => null,
    'separator' => null,
    'alert' => null,
])
<tk:form
    :attributes="$attributes->withProps(get_defined_vars(), ['errorGroup' => null, 'errorBag' => null, 'focusError' => null, 'clearErrorsOnSubmit' => null, 'errorMessage' => null, 'successMessage' => null, 'submit' => null])->whereDoesntStartWith([
        'section:', 'alert:',
        'icon', 'badge', 'separator', 'content',
        'header:', 'container:', 'title:', 'subtitle:', 'list:', 'actions:',
    ])"
    :alert="false"
>
    <tk:section
        :attributes="$attributes->prefixed('section:', with: [
            'icon', 'badge', 'separator', 'content',
            'header:', 'container:', 'title:', 'subtitle:', 'list:', 'actions:',
        ])"
        :$size
        :$prepend
        :$title
        :$subtitle
        :$description
        :$append
        :$actions
        :$separator
    >
        @if ($alert !== false)
            <tk:alert.session
                :attributes="$attributes->prefixed('alert:')"
                :$size
            >
                {{ $alert === true ? '' : $alert }}
            </tk:alert.session>
        @endif

        {{ $slot }}
    </tk:section>
</tk:form>
