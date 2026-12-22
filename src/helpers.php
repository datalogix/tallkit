<?php

use TALLKit\Facades\TALLKit;

if (! function_exists('route_detect')) {
    /**
     * The URL of the first route in $routes that exists, else $default ('/' gives url('/'), keeping the app's
     * subdirectory). Apps only: views call TALLKit::routeDetect().
     */
    function route_detect(array|string|null $routes, $parameters = null, ?string $default = '/'): ?string
    {
        return TALLKit::routeDetect($routes, $parameters, $default);
    }
}

if (! function_exists('toast')) {
    /**
     * Shows a toast: in the same response inside a Livewire action, else flashed for the next page rendered. The
     * message and title are translation keys, translated once (see TALLKit::toast()).
     */
    function toast(...$args): ?object
    {
        return TALLKit::toast(...$args);
    }
}

if (! function_exists('alert')) {
    /**
     * Flashes an alert that tk:alert.session shows on the next page. The message and title are translation keys,
     * translated once (see TALLKit::alert()).
     */
    function alert(...$args): ?object
    {
        return TALLKit::alert(...$args);
    }
}
