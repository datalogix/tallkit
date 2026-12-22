<?php

namespace TALLKit\View;

use Composer\InstalledVersions;
use TailwindMerge\TailwindMerge;

class ClassCache
{
    protected static array $merged = [];

    protected static array $pending = [];

    protected static bool $loaded = false;

    protected static ?TailwindMerge $merger = null;

    protected static ?string $fingerprint = null;

    protected const MAX_ENTRIES = 20000;

    /**
     * Internal: $added merged before $current by tailwind-merge (the current classes win a conflict), cached by the
     * classes as given: they are split and deduplicated only when the result isn't cached yet. Kept for the next
     * requests through persist().
     */
    public static function merge(string $added, string $current): string
    {
        $key = static::key($added, $current);

        if (($merged = static::get($key)) !== null) {
            return $merged;
        }

        static::$merger ??= TailwindMerge::factory()->withConfiguration(config('tailwind-merge', []))->make();

        static::put($key, $merged = static::$merger->merge(ClassBuilder::normalize($added), $current));

        return $merged;
    }

    protected static function get(string $key): ?string
    {
        if (! static::$loaded) {
            static::load();
        }

        return static::$merged[$key] ?? null;
    }

    protected static function put(string $key, string $classes): void
    {
        if (\count(static::$merged) >= static::MAX_ENTRIES * 2) {
            static::$merged = [];
            static::$loaded = false;
        }

        static::$merged[$key] = $classes;

        if (\count(static::$pending) < static::MAX_ENTRIES) {
            static::$pending[$key] = $classes;
        }
    }

    protected static function key(string $added, string $current): string
    {
        return hash('xxh128', $added."\n".$current);
    }

    /**
     * Internal: the file the merged classes are kept in, tallkit-classes.php in view.compiled; null when
     * tallkit.cache_classes is off or there is no compiled path.
     */
    public static function path(): ?string
    {
        if (! config('tallkit.cache_classes', true)) {
            return null;
        }

        $directory = config('view.compiled');

        return \is_string($directory) && $directory !== '' ? $directory.'/tallkit-classes.php' : null;
    }

    protected static function load(): void
    {
        static::$loaded = true;
        static::$merged = static::read() + static::$merged;
    }

    protected static function read(): array
    {
        $path = static::path();

        if ($path === null || ! is_file($path)) {
            return [];
        }

        $file = @include $path;

        return \is_array($file) && ($file['fingerprint'] ?? null) === static::fingerprint() && \is_array($file['classes'] ?? null)
            ? $file['classes']
            : [];
    }

    protected static function fingerprint(): string
    {
        if (static::$fingerprint !== null) {
            return static::$fingerprint;
        }

        $package = 'gehrisandro/tailwind-merge-php';
        $version = InstalledVersions::isInstalled($package) ? InstalledVersions::getVersion($package) : null;

        return static::$fingerprint = hash('xxh128', json_encode([config('tailwind-merge', []), $version]) ?: '');
    }

    /**
     * Internal: writes the classes merged since the last write to path(), atomically, on app terminate. Under Octane at
     * most once per 10 seconds unless $force (a stopping worker), since each write makes every worker recompile the
     * file. Skipped past 20000 entries.
     */
    public static function persist(bool $force = false): void
    {
        $path = static::path();

        if ($path === null || static::$pending === [] || ! is_dir(\dirname($path))) {
            static::$pending = [];

            return;
        }

        // Under Octane, at most one write per 10 seconds (each makes every worker recompile the file); the worker keeps
        // what is pending for a later request. Under PHP-FPM, statics end with the request: write now or lose them.
        if (! $force && ! empty($_SERVER['LARAVEL_OCTANE']) && is_file($path) && time() - filemtime($path) < 10) {
            return;
        }

        $merged = static::read() + static::$pending;
        static::$pending = [];

        if (\count($merged) > static::MAX_ENTRIES) {
            return;
        }

        // Written to a temporary file and renamed over it: a request never reads half a file.
        $temporary = $path.'.'.bin2hex(random_bytes(6)).'.tmp';

        if (@file_put_contents(
            $temporary,
            '<?php return '.var_export(['fingerprint' => static::fingerprint(), 'classes' => $merged], true).';'.PHP_EOL,
        ) === false) {
            return;
        }

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            return;
        }

        if (\function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }

        static::$merged = $merged + static::$merged;
    }

    /**
     * Internal: forgets every cached class and the merger, without touching the file (tests).
     */
    public static function flush(): void
    {
        static::$merged = [];
        static::$pending = [];
        static::$loaded = false;
        static::$merger = null;
        static::$fingerprint = null;
    }
}
