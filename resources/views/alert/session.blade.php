@props([
    'name' => 'status',
    'title' => null,
    'prepend' => null,
    'append' => null,
    'actions' => null,
])
@session($name)
    @foreach (is_array($value) && array_is_list($value) ? $value : [$value] as $alert)
        @php
            $alert = is_array($alert) ? $alert : ['message' => $alert];

            // alert() with an Htmlable flashes HTML already translated: shown as is.
            if (Arr::pull($alert, 'html')) {
                $alert = array_map(fn ($value) => is_string($value) ? new \Illuminate\Support\HtmlString($value) : $value, Arr::only($alert, ['message', 'title'])) + $alert;
            }

            $alertAttributes = $attributes->withProps(get_defined_vars(), ['title' => null, 'prepend' => null, 'append' => null, 'actions' => null, 'pauseOnHover' => null])
                ->merge($alert, false);

            $alertAttributes = $alertAttributes->withDataKey('flash', $flashId = (string) Str::uuid())->wireKey($flashId);

            if ($loop->index && $alertAttributes->has('id')) {
                $alertAttributes['id'] = $alertAttributes->get('id').'-'.$loop->iteration;
            }
        @endphp
        <tk:alert :attributes="$alertAttributes"> {{ $slot }} </tk:alert>
    @endforeach
@endsession
