@props([
    'method' => null,
    'enctype' => null,
    'route' => null,
    'action' => null,
    'alert' => null,
    'errorGroup' => null,
    'errorBag' => null,
    'focusError' => null,
    'clearErrorsOnSubmit' => null,
    'toast' => null,
    'errorMessage' => null,
    'successMessage' => null,
    'submit' => null,
    'inline' => null,
    'readonly' => null,
])
@php
    $method = strtoupper($method ?? 'post');

    $wireSubmit = $attributes->whereStartsWith('wire:submit')->first();
    $action ??= $wireSubmit ? trim(Str::before($wireSubmit, '(')) : null;
    $action = TALLKit::isRenderingLivewire() ? ($action ?: 'submit') : TALLKit::routeDetect(routes: [$route, $action], default: $action ?: request()->url());
    $layout = $inline
        ? 'flex flex-wrap items-end gap-4 *:flex-1 *:min-w-48 [&>[type=submit]]:flex-none [&>[type=submit]]:min-w-0 [&>[data-tallkit-alert]]:basis-full [&>[data-tallkit-error-group]]:basis-full'
        : 'space-y-6';
@endphp
<form
    x-data="form({{
        Js::from([
            'action' => TALLKit::isRenderingLivewire() ? $action : null,
            'focusError' => $focusError !== false,
            'clearErrorsOnSubmit' => $clearErrorsOnSubmit !== false,
            'toast' => $toast ?? ($successMessage ? true : 'error'),
            'errorMessage' => $errorMessage ?? __('There was an error submitting the form.'),
            'successMessage' => $successMessage ?? __('Form submitted successfully.'),
        ])
    }})"
    {{
        $attributes
            ->withDataKey('form')
            ->whereDoesntStartWith(['alert:', 'error-group:', 'submit:'])
            ->classes(
                $readonly ? null : $layout,
                match ($errorGroup) {
                    'only' => '[&_[data-tallkit-error]]:hidden',
                    default => ''
                }
            )
            ->when(
                TALLKit::isRenderingLivewire(),
                // Its own wire:submit stays the only one: a second would submit twice.
                // POST here too: a submit before Livewire loads would put the fields (a password) in the URL.
                fn ($attrs) => ($wireSubmit ? $attrs : $attrs->merge(['wire:submit' => $action]))
                    ->merge(['method' => in_array($method, ['HEAD', 'GET', 'OPTIONS']) ? 'GET' : 'POST']),
                fn ($attrs) => $attrs
                    ->merge([
                        'enctype' => $enctype ?: (Str::contains($slot, 'type="file"', true) ? 'multipart/form-data' : null),
                        'method' => in_array($method, ['HEAD', 'GET', 'OPTIONS']) ? 'GET' : 'POST',
                        'action' => $action,
                    ])
            )
    }}
>
    @unless (TALLKit::isRenderingLivewire())
        @unless (in_array($method, ['HEAD', 'GET', 'OPTIONS']))
            @csrf
        @endunless

        @if (in_array($method, ['PUT', 'PATCH', 'DELETE']))
            @method($method)
        @endif
    @endunless

    @if ($readonly)
        {{-- A disabled fieldset locks every control at once; the opacity variable keeps them readable. --}}
        <fieldset
            disabled
            class="min-w-0 {{ $layout }} [--opacity-disabled:100%] [&_:checked:disabled]:opacity-100 [&_:disabled]:cursor-default! [&_[type=submit]]:hidden"
        >
    @endif

    @if ($alert !== false)
        <tk:alert.session :attributes="$attributes->prefixed('alert:')">
            {{ $alert === true ? '' : $alert }}
        </tk:alert.session>
    @endif

    @if ($errorGroup)
        <tk:error.group :attributes="$attributes->prefixed('error-group:')->withDataKey('error-group')" />
    @endif

    {{ $slot }}

    @if ($submit !== false && ! $readonly && $action && Str::doesntContain($slot, 'type="submit"', true))
        <tk:submit
            :attributes="$attributes->prefixed('submit:')->classes($inline ? null : 'w-full')"
            variant="inverse"
        />
    @endif

    @if ($readonly)
        </fieldset>
    @endif
</form>
