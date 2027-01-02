<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

trait InteractsWithIcon
{
    protected static ?array $iconManifest = null;

    protected static ?array $iconBundled = null;

    protected function iconKey(string $name): string
    {
        return $this->storageKey('icon', $name);
    }

    protected function iconStoragePath(string $name): string
    {
        return storage_path('app/tallkit/icons/'.str_replace(':', '/', Str::lower($name)).'.svg');
    }

    public function isValidIconName(string $name): bool
    {
        return (bool) preg_match('/^(?:[a-z0-9]+(?:-[a-z0-9]+)*:)?[a-z0-9]+(?:[-_][a-z0-9]+)*$/i', $name);
    }

    public function iconSvg(?string $name): ?string
    {
        if (! $name) {
            return null;
        }

        $seen = $this->state('icons');

        if ($seen->offsetExists($name)) {
            return $seen[$name];
        }

        $result = $this->iconLookup([$name], fetch: false)[$name];

        // Fetching would block the response: the icon is looked up after it and shows on the next load.
        if ($result['status'] === 'wanted' && config('tallkit.icon.fetch', true)
            && Cache::store()->add($this->iconKey('pending:'.Str::lower($name)), true, 60)) {
            $lookups = $this->state('icon-lookups');

            if (! count($lookups)) {
                defer(fn () => $this->iconLookup(array_keys($lookups->getArrayCopy())));
            }

            $lookups[$name] = true;
        }

        if ($result['status'] !== 'found' && config('app.debug')) {
            $this->warnMissingIcon($name, $result['status']);
        }

        return $seen[$name] = $result['svg'];
    }

    // A looked-up icon's ids (a flag's mask) are fixed when it is fetched: the same icon twice on a page would repeat them,
    // and a Livewire update renders next to what an earlier request put there. The suffix comes from where the tag is
    // written (and the Livewire component), so it is the same on every render and the morph keeps the nodes.
    public function uniqueSvgIds(?string $svg): ?string
    {
        if ($svg === null || ! str_contains($svg, ' id="') || ! preg_match_all('/\sid="([^"]+)"/', $svg, $matches)) {
            return $svg;
        }

        $place = ($this->isRenderingLivewire() ? $this->livewireComponent()?->getId() : '').'|'.implode('/', static::$tagPath);
        $counts = $this->state('svg-ids');
        $count = $counts[$place] = ($counts[$place] ?? 0) + 1;
        $suffix = '-'.$this->shortHash($place).($count > 1 ? '-'.$count : '');
        $ids = array_flip($matches[1]);

        return (string) preg_replace_callback(
            '/(\sid="|url\(#|(?:xlink:)?href="#)([^")]+)(?=[")])/',
            fn (array $match) => isset($ids[$match[2]]) ? $match[1].$match[2].$suffix : $match[0],
            $svg,
        );
    }

    protected function warnMissingIcon(string $name, string $status): void
    {
        // Logged once per request (iconSvg memoizes the name): in development a missing icon renders nothing.
        Log::warning(match (true) {
            ! $this->isValidIconName($name) => "TALLKit: [{$name}] is not an icon name.",
            $status === 'missing' => "TALLKit: icon [{$name}] was not found on Iconify.",
            ! config('tallkit.icon.fetch', true) => "TALLKit: icon [{$name}] is not in the icon manifest. Run `php artisan tallkit:icons` to fetch it.",
            Cache::store()->has($this->iconKey('unavailable')) => "TALLKit: icon [{$name}] could not be fetched: Iconify did not answer. It is asked again in a minute.",
            default => "TALLKit: icon [{$name}] is not in the icon manifest: it is fetched after this response and shows on the next load. Run `php artisan tallkit:icons` to fetch it ahead of time.",
        });
    }

    protected function iconCollections(): array
    {
        return (array) config('tallkit.icon.collections', [
            'mdi', 'material-symbols', 'material-symbols-light', 'ic', 'ph', 'solar', 'tabler',
            'hugeicons', 'fluent', 'heroicons', 'arcticons', 'openmoji', 'game-icons',
        ]);
    }

    /** @return array<string, array{status: string, svg: ?string, collection?: string}> */
    public function iconLookup(array $names, bool $retry = false, bool $refresh = false, bool $fetch = true): array
    {
        $store = Cache::store();
        $manifest = $refresh ? [] : $this->iconManifest();
        $bundled = $refresh ? [] : $this->iconBundled();
        $results = [];
        $wanted = [];
        $learned = [];

        foreach (array_unique($names) as $name) {
            // The name goes into a URL, a cache key and a file path, and may come from data.
            if (! $this->isValidIconName($name)) {
                $results[$name] = ['status' => 'missing', 'svg' => null];

                continue;
            }

            $candidates = $this->iconCandidates($name);
            $result = null;

            // A collection not known to lack the icon stops the walk: it is fetched before a later collection is used.
            foreach ($refresh ? [] : $candidates as $candidate) {
                if (isset($manifest[$candidate]) || isset($bundled[$candidate])) {
                    $result = ['status' => 'found', 'svg' => $manifest[$candidate] ?? $bundled[$candidate]];

                    break;
                }

                if (($svg = $this->findStoredIcon($candidate)) !== null) {
                    $result = ['status' => 'found', 'svg' => $svg];
                    $learned[$candidate] = $svg;

                    break;
                }

                if ($retry || ! $store->has($this->iconMissingKey($candidate))) {
                    break;
                }
            }

            if ($result !== null) {
                $results[$name] = $result;
            } elseif (! $retry && ! $refresh && $store->has($this->iconMissingKey($name))) {
                $results[$name] = ['status' => 'missing', 'svg' => null];
            } else {
                $wanted[$name] = $candidates;
            }
        }

        if (! $fetch) {
            $results += array_map(fn () => ['status' => 'wanted', 'svg' => null], $wanted);
            $wanted = [];
        }

        if ($wanted !== [] && ! $retry && ! $refresh && $store->has($this->iconKey('unavailable'))) {
            $results += array_map(fn () => ['status' => 'failed', 'svg' => null], $wanted);
            $wanted = [];
        }

        if ($wanted !== []) {
            [$sets, $failed] = $this->fetchIconSets($wanted);
            $unavailable = $failed !== [];

            foreach ($wanted as $name => $candidates) {
                $results[$name] = $this->pickIcon($name, $candidates, $sets, $failed, $store);
                $unavailable = $unavailable || $results[$name]['status'] === 'failed';

                if ($results[$name]['svg'] !== null) {
                    $learned[$results[$name]['collection'].':'.Str::after(Str::lower($name), ':')] = $results[$name]['svg'];
                }
            }

            if ($unavailable) {
                $store->put($this->iconKey('unavailable'), true, 60);
            }
        }

        // The files are only a cache: a read-only storage still renders the icon.
        if ($learned !== []) {
            rescue(fn () => $this->rememberIcons($learned));
        }

        return $results;
    }

    public function iconBundledPath(): string
    {
        return __DIR__.'/../../resources/icons/icons.php';
    }

    protected function iconBundled(): array
    {
        if (static::$iconBundled === null) {
            $path = $this->iconBundledPath();

            static::$iconBundled = is_file($path) ? (array) (include $path) : [];
        }

        return static::$iconBundled;
    }

    public function iconManifestPath(): string
    {
        return storage_path('app/tallkit/icons/manifest.php');
    }

    public function iconManifest(bool $fresh = false): array
    {
        if ($fresh || static::$iconManifest === null) {
            $path = $this->iconManifestPath();

            if ($fresh && function_exists('opcache_invalidate')) {
                opcache_invalidate($path, true);
            }

            static::$iconManifest = is_file($path) ? $this->includeIconManifest($path) : [];
        }

        return static::$iconManifest;
    }

    protected function includeIconManifest(string $path): array
    {
        try {
            return (array) (include $path);
        } catch (\Throwable) {
            @unlink($path);

            return [];
        }
    }

    protected function rememberIcons(array $icons, bool $replace = false): void
    {
        $path = $this->iconManifestPath();

        File::ensureDirectoryExists(dirname($path));

        $lock = fopen($path.'.lock', 'c');

        try {
            flock($lock, LOCK_EX);

            $icons = $replace ? $icons : [...$this->iconManifest(fresh: true), ...$icons];
            ksort($icons);

            $temporary = $path.'.'.Str::random(8).'.tmp';
            try {
                $written = File::put($temporary, '<?php'.PHP_EOL.PHP_EOL.'return '.var_export($icons, true).';'.PHP_EOL);
            } catch (\Throwable $e) {
                @unlink($temporary);

                throw $e;
            }

            if ($written === false) {
                @unlink($temporary);

                return;
            }

            rename($temporary, $path);

            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($path, true);
            }

            static::$iconManifest = $icons;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function rebuildIconManifest(): int
    {
        $icons = [];
        $root = dirname($this->iconManifestPath());

        foreach (File::isDirectory($root) ? File::allFiles($root) : [] as $file) {
            if ($file->getExtension() === 'svg' && ($svg = $this->sanitizeIconSvg($file->getContents())) !== null) {
                $icons[str_replace([DIRECTORY_SEPARATOR, '/'], ':', Str::before($file->getRelativePathname(), '.svg'))] = $svg;
            }
        }

        $this->rememberIcons($icons, replace: true);

        return count($icons);
    }

    protected function iconCandidates(string $name): array
    {
        return Str::contains($name, ':')
            ? [Str::lower($name)]
            : Arr::map($this->iconCollections(), fn ($collection) => $collection.':'.Str::lower($name));
    }

    protected function iconMissingKey(string $name): string
    {
        // Without a collection, missing only from the configured ones: changing them looks it up again.
        return $this->iconKey('missing:'.Str::lower($name)
            .(Str::contains($name, ':') ? '' : ':'.$this->shortHash(implode(',', $this->iconCollections()))));
    }

    protected function findStoredIcon(string $candidate): ?string
    {
        $path = $this->iconStoragePath($candidate);

        return File::exists($path) ? $this->sanitizeIconSvg(File::get($path)) : null;
    }

    protected function sanitizeIconSvg(string $svg): ?string
    {
        $document = new \DOMDocument;
        $errors = libxml_use_internal_errors(true);

        try {
            // No LIBXML_NOENT: entities aren't expanded (and a DOCTYPE isn't taken at all).
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($errors);
        }

        if (! $loaded || $document->doctype !== null || $document->documentElement?->localName !== 'svg') {
            return null;
        }

        $xpath = new \DOMXPath($document);
        // A CSS escape (u\72l) hides url( from the check.
        $external = '/@import|image-set\(|\\\\[0-9a-f]|url\(\s*[\'"]?\s*(?!#|data:image\/)/i';
        $lower = 'translate(local-name(), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")';
        $breakout = ' b big blockquote body br center code dd div dl dt em embed font h1 h2 h3 h4 h5 h6 head hr i img li listing menu'
            .' meta nobr ol p pre ruby s small span strike strong sub sup table tt u ul var ';

        $nodes = $xpath->query('//processing-instruction() | //comment() | //*['.$lower.' = "title" or '.$lower.' = "desc"]/*'
            .' | //*[contains(" script style foreignobject iframe object handler listener'.$breakout.'", concat(" ", '.$lower.', " "))]');

        foreach (iterator_to_array($nodes) as $node) {
            $node->parentNode?->removeChild($node);
        }

        foreach (iterator_to_array($xpath->query('//@*')) as $attribute) {
            $name = Str::lower($attribute->localName ?? $attribute->nodeName);
            $value = Str::lower(preg_replace('/[\s\x00-\x1f]+/', '', html_entity_decode($attribute->value)));

            // Anywhere in the value: values="0;javascript:…" applies it on a later step.
            if (Str::startsWith($name, 'on') || Str::contains($value, ['javascript:', 'data:text/html', 'vbscript:'])
                || preg_match($external, $value)
                || (in_array($name, ['href', 'src'], true) && ! Str::startsWith($value, ['#', 'data:image/']))) {
                $attribute->ownerElement->removeAttributeNode($attribute);
            }
        }

        return $document->saveXML($document->documentElement);
    }

    protected function fetchIconSets(array $wanted): array
    {
        $icons = [];

        foreach ($wanted as $candidates) {
            foreach ($candidates as $candidate) {
                [$collection, $icon] = explode(':', $candidate, 2);
                $icons[$collection][$icon] = true;
            }
        }

        try {
            $responses = Http::pool(fn ($pool) => Arr::map(
                array_keys($icons),
                fn ($collection) => $pool->as($collection)->connectTimeout(2)->timeout(5)
                    ->get("https://api.iconify.design/{$collection}.json", ['icons' => implode(',', array_keys($icons[$collection]))]),
            ));
        } catch (\Throwable $e) {
            report($e);

            $responses = [];
        }

        $sets = [];
        $failed = [];

        foreach (array_keys($icons) as $collection) {
            $response = $responses[$collection] ?? null;

            if (! $response instanceof Response || ! $response->successful()) {
                $failed[$collection] = true;

                continue;
            }

            $set = trim($response->body()) === '404' ? [] : $response->json();

            if (! is_array($set)) {
                $failed[$collection] = true;

                continue;
            }

            $sets[$collection] = $set;
        }

        return [$sets, $failed];
    }

    protected function pickIcon(string $name, array $candidates, array $sets, array $failed, Repository $store): array
    {
        foreach ($candidates as $candidate) {
            [$collection, $icon] = explode(':', $candidate, 2);

            if (isset($failed[$collection])) {
                return ['status' => 'failed', 'svg' => null];
            }

            $svg = $this->iconFromSet($sets[$collection] ?? [], $icon, $candidate);

            if ($svg === false) {
                return ['status' => 'failed', 'svg' => null];
            }

            if ($svg !== null && ($svg = $this->sanitizeIconSvg($svg)) === null) {
                return ['status' => 'failed', 'svg' => null];
            }

            if ($svg !== null) {
                rescue(function () use ($candidate, $svg) {
                    $path = $this->iconStoragePath($candidate);

                    File::ensureDirectoryExists(dirname($path));
                    File::put($path, $svg);
                });

                return ['status' => 'found', 'svg' => $svg, 'collection' => $collection];
            }

            $store->put($this->iconMissingKey($candidate), true, config('tallkit.icon.missing_ttl', 60 * 60 * 24));
        }

        $store->put($this->iconMissingKey($name), true, config('tallkit.icon.missing_ttl', 60 * 60 * 24));

        return ['status' => 'missing', 'svg' => null];
    }

    protected function iconFromSet(array $set, string $icon, string $candidate): string|false|null
    {
        $aliases = $set['aliases'] ?? [];

        for ($depth = 0; ! isset($set['icons'][$icon]) && isset($aliases[$icon]) && $depth < 5; $depth++) {
            if (array_diff(array_keys($aliases[$icon]), ['parent']) !== []) {
                return $this->fetchIconSvg($candidate);
            }

            $icon = $aliases[$icon]['parent'];
        }

        $data = $set['icons'][$icon] ?? null;

        if (! is_array($data) || ! isset($data['body'])) {
            return null;
        }

        if (array_intersect(array_keys($data), ['rotate', 'hFlip', 'vFlip']) !== []) {
            return $this->fetchIconSvg($candidate);
        }

        $viewBox = implode(' ', [
            $data['left'] ?? $set['left'] ?? 0,
            $data['top'] ?? $set['top'] ?? 0,
            $data['width'] ?? $set['width'] ?? 16,
            $data['height'] ?? $set['height'] ?? 16,
        ]);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="'.$viewBox.'">'.$data['body'].'</svg>';
    }

    protected function fetchIconSvg(string $candidate): string|false
    {
        try {
            $response = Http::connectTimeout(2)->timeout(5)->get("https://api.iconify.design/{$candidate}.svg");
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return $response->successful() && Str::contains($response->body(), '<svg', true) ? $response->body() : false;
    }
}
