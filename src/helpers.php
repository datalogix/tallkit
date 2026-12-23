<?php

use TALLKit\Facades\TALLKit;

if (! function_exists('route_detect')) {
    function route_detect(array|string|null $routes, $parameters = null, ?string $default = '/'): ?string
    {
        return TALLKit::routeDetect($routes, $parameters, $default);
    }
}

if (! function_exists('toast')) {
    function toast(...$args): ?object
    {
        return TALLKit::toast(...$args);
    }
}

if (! function_exists('alert')) {
    function alert(...$args): ?object
    {
        return TALLKit::alert(...$args);
    }
}
