<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

trait InteractsWithUrl
{
    /**
     * The URL of the first route in $routes that exists (blank names skipped), with $parameters; else $default, where
     * the default '/' gives url('/') so the app's subdirectory is kept. route_detect() calls it.
     */
    public function routeDetect(array|string|null $routes, mixed $parameters = [], ?string $default = '/'): ?string
    {
        foreach (array_filter(Arr::wrap($routes)) as $route) {
            if (Route::has($route)) {
                return route($route, $parameters);
            }
        }

        return $default === '/' ? url('/') : $default;
    }

    /**
     * Internal: the asset() URL of the first of $paths that exists in public/, null when none does. Checks the disk on
     * each call: findImage() keeps its answer for the request.
     */
    public function findAsset(array|string $paths): ?string
    {
        foreach (array_filter(Arr::wrap($paths)) as $path) {
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

    /**
     * Internal: the URL of public/<dir><name>.<ext> for the first directory and extension that exist (logo.png,
     * images/logo.jpg...), null when none; looked up once per request for the same arguments.
     */
    public function findImage(string $name, array $dirs = ['', 'imgs/', 'images/'], array $extensions = ['png', 'jpg', 'jpeg']): ?string
    {
        $found = $this->state('found-images');
        $key = json_encode([$name, $dirs, $extensions]);

        if (! $found->offsetExists($key)) {
            $found[$key] = $this->findAsset(collect($dirs)
                ->flatMap(fn ($dir) => collect($extensions)->map(fn ($ext) => "{$dir}{$name}.{$ext}"))
                ->all());
        }

        return $found[$key];
    }

    /**
     * Internal: $url when it is relative or http(s), else null (blank included): stricter than safeHref(), for a URL
     * that comes from stored data and is opened as a page (a notification's link).
     */
    public function safeUrl(?string $url): ?string
    {
        [$url, $scheme] = $this->urlScheme($url);

        return $url === '' || ($scheme !== null && ! in_array($scheme, ['http', 'https'], true)) ? null : $url;
    }

    /**
     * $href when a link can point to it: a relative URL, or one with a scheme in tallkit.url.allowed_schemes (http,
     * https, mailto, tel, sms and whatsapp by default). Any other scheme is dropped: others (file:, ms-msdt:...) open
     * the system's handlers, and javascript:, vbscript: and data:, which run a script, are dropped even when listed.
     * Anything but a string or a Stringable (null, an array...) is no link either.
     */
    public function safeHref(mixed $href): ?string
    {
        if (! is_string($href) && ! $href instanceof \Stringable) {
            return null;
        }

        [$url, $scheme] = $this->urlScheme((string) $href);
        $allowed = array_diff(array_map(strtolower(...), (array) config('tallkit.url.allowed_schemes', ['http', 'https', 'mailto', 'tel', 'sms', 'whatsapp'])), ['javascript', 'vbscript', 'data']);

        return $url === '' || ($scheme !== null && ! in_array($scheme, $allowed, true)) ? null : (string) $href;
    }

    protected function urlScheme(?string $url): array
    {
        $url = preg_replace('/[\t\n\r]/', '', trim((string) $url, "\x00..\x20"));

        return [$url, preg_match('/^([^:\/?#]+):/', $url, $match) ? strtolower($match[1]) : null];
    }

    protected function currentPath(): string
    {
        return $this->isLivewireRequest() ? (string) app('livewire')->originalPath() : request()->path();
    }

    protected function currentQuery(): array
    {
        if (! $this->isLivewireRequest()) {
            return request()->query();
        }

        $component = $this->livewireComponent();

        $queries = $this->state('livewire-queries');
        $key = $component ?? request();

        [$query, $urlProperties] = $queries[$key] ??= [
            (function () {
                parse_str((string) parse_url((string) request()->headers->get('referer'), PHP_URL_QUERY), $query);

                return $query;
            })(),
            $component ? $this->livewireUrlProperties($component) : [],
        ];

        foreach ($urlProperties as $name => [$target, $property, $url]) {
            if (! $property->isInitialized($target)) {
                continue;
            }

            $value = $property->getValue($target);
            $value = $value instanceof \BackedEnum ? $value->value : $value;

            // Livewire also drops the value set by mount(), which a later request can't know:
            // only null and "except" are dropped.
            $removed = $value === null || (! $url->keep && $url->except !== null && json_encode($value) === json_encode($url->except));

            if ($removed) {
                unset($query[$name]);
            } else {
                $query[$name] = $value;
            }
        }

        return $query;
    }

    /**
     * Internal: whether $href is the current page: the same host (or none), its path the current one or, unless $exact,
     * a parent of it ("/" only matches itself). Its query parameters must match too unless $query is false. In a
     * Livewire update, the page's URL and the component's #[Url] properties count, not the update request.
     */
    public function isCurrentHref(?string $href = null, ?bool $exact = null, ?bool $query = null): bool
    {
        $path = $this->hrefPath($href);

        if ($path === null) {
            return false;
        }

        $pattern = $exact || $path === '/' ? $path : [$path, "$path/*"];

        if ($query !== false) {
            parse_str((string) parse_url((string) $href, PHP_URL_QUERY), $wanted);

            $current = $wanted ? $this->currentQuery() : [];

            foreach ($wanted as $key => $value) {
                $actual = $current[$key] ?? null;
                $same = is_array($value) ? $actual == $value : is_scalar($actual) && (string) $actual === (string) $value;

                if (! $same) {
                    return false;
                }
            }
        }

        if ($this->isLivewireRequest()) {
            return Str::is($pattern, rawurldecode($this->currentPath()));
        }

        return request()->is($pattern);
    }

    protected function hrefPath(?string $href): ?string
    {
        if (blank($href)) {
            return null;
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));

        if ($host && ! in_array($host, [strtolower(request()->getHost()), strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))], true)) {
            return null;
        }

        $path = rawurldecode((string) parse_url($href, PHP_URL_PATH));

        if ($path === '' && ! $host) {
            return null;
        }

        $path = $this->withoutBasePath(trim($path, '/'));

        return $path === '' ? '/' : $path;
    }

    protected function withoutBasePath(string $path): string
    {
        // url() and route() use the request's base path, which app.url may not have (APP_URL=http://localhost).
        $basePath = trim(request()->getBasePath() ?: (string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');

        if ($basePath !== '' && ($path === $basePath || Str::startsWith($path, $basePath.'/'))) {
            return trim(Str::after($path, $basePath), '/');
        }

        return $path;
    }
}
