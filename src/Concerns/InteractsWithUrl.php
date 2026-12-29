<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

trait InteractsWithUrl
{
    public function routeDetect(array|string|null $routes, mixed $parameters = [], ?string $default = '/'): ?string
    {
        foreach (array_filter(Arr::wrap($routes)) as $route) {
            if (Route::has($route)) {
                return route($route, $parameters);
            }
        }

        return $default === '/' ? url('/') : $default;
    }

    public function findAsset(array|string $paths): ?string
    {
        foreach (array_filter(Arr::wrap($paths)) as $path) {
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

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

    public function safeUrl(?string $url): ?string
    {
        return $this->allowedUrl($url, ['http', 'https']);
    }

    public function safeHref(mixed $href): ?string
    {
        $allowed = array_diff(array_map(strtolower(...), (array) config('tallkit.url.allowed_schemes', ['http', 'https', 'mailto', 'tel', 'sms', 'whatsapp'])), ['javascript', 'vbscript', 'data']);

        return $this->allowedUrl($href, $allowed) === null ? null : (string) $href;
    }

    private function allowedUrl(mixed $url, array $schemes): ?string
    {
        if (! is_string($url) && ! $url instanceof \Stringable) {
            return null;
        }

        [$url, $scheme] = $this->urlScheme((string) $url);

        return $url === '' || ($scheme !== null && ! in_array($scheme, $schemes, true)) ? null : $url;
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

    // A null $exact or $query (views of v1.3 and earlier pass their unset props) is the default.
    public function isCurrentHref(?string $href = null, ?bool $exact = false, ?bool $query = true): bool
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

    public function currentHrefMatch(?string $href = null, ?bool $exact = false, ?bool $query = true): ?string
    {
        $path = $this->hrefPath($href);

        if ($path === null) {
            return null;
        }

        return ($exact || $path === '/' ? 'exact' : 'prefix').($query === false ? ' path' : '');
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
