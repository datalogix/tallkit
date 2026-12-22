<?php

namespace TALLKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use TALLKit\Facades\TALLKit;
use TALLKit\View\Compilers\ComponentTagCompiler;

class IconsCommand extends Command
{
    protected $signature = 'tallkit:icons
        {icons?* : Icon names to fetch, besides the ones found in the views}
        {--path=* : More folders of views to look in}
        {--missing : Print only the names of the icons that can\'t be found (fails if there are any, or if iconify does not answer)}
        {--bundle : For the package itself: fetch the icons its own views use into resources/icons (shipped with it)}';

    protected $description = 'Fetch the icons the views use ahead of time, so they render on the first page load';

    /**
     * Fetches the icons named in the views (and as arguments) into the icon cache; with --missing, lists the ones that
     * can't be found and fails when there are any.
     */
    public function handle(): int
    {
        if ($this->option('bundle')) {
            return $this->bundle();
        }

        foreach (array_filter($this->argument('icons'), fn ($name) => ! TALLKit::isValidIconName($name)) as $name) {
            $this->components->warn("Skipped, not an icon name: {$name}");
        }

        $names = collect($this->argument('icons'))
            ->merge($this->iconsInViews($this->viewPaths()))
            ->filter(fn ($name) => TALLKit::isValidIconName($name))
            ->map(fn ($name) => Str::lower($name))
            ->unique()
            ->sort()
            ->values();

        if ($names->isEmpty()) {
            $this->components->info('No icons found.');

            return self::SUCCESS;
        }

        // It runs inside `optimize`: an exception (no writable storage, no cache store yet) would stop the deploy.
        try {
            TALLKit::rebuildIconManifest();

            $results = TALLKit::iconLookup($names->all(), retry: true);
        } catch (\Throwable $e) {
            $this->components->error('Icons not fetched: '.$e->getMessage());

            return self::FAILURE;
        }

        $missing = array_keys(array_filter($results, fn ($result) => $result['status'] === 'missing'));
        $failed = array_keys(array_filter($results, fn ($result) => $result['status'] === 'failed'));

        if ($this->option('missing')) {
            foreach ($missing as $name) {
                $this->line($name);
            }

            if ($failed !== []) {
                $this->components->warn(sprintf('%d icons could not be checked: iconify did not answer. Run the command again in a while.', count($failed)));
            }

            return $missing !== [] || $failed !== [] ? self::FAILURE : self::SUCCESS;
        }

        foreach ($results as $name => $result) {
            $this->components->twoColumnDetail($name, match ($result['status']) {
                'found' => '<fg=green>ok</>',
                'missing' => '<fg=red>not found</>',
                default => '<fg=yellow>iconify did not answer</>',
            });
        }

        $this->newLine();
        $this->components->info(sprintf(
            '%d icons, %d not found. %d in %s.',
            $names->count(),
            count($missing),
            count(TALLKit::iconManifest()),
            str_replace(base_path().DIRECTORY_SEPARATOR, '', TALLKit::iconManifestPath()),
        ));

        if ($failed !== []) {
            $this->components->warn(sprintf('%d icons could not be checked: iconify did not answer. Run the command again in a while.', count($failed)));
        }

        return $failed !== [] ? self::FAILURE : self::SUCCESS;
    }

    protected function bundle(): int
    {
        // Run from an app, it would overwrite the package's own files in vendor/.
        if (str_contains(TALLKit::iconBundledPath(), DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) {
            $this->components->error('--bundle is for the package itself; an app keeps its icons with `php artisan tallkit:icons`.');

            return self::FAILURE;
        }

        try {
            $collections = Http::timeout(10)->get('https://api.iconify.design/collections')->throw()->json();
        } catch (\Throwable $e) {
            $this->components->error('Not written, iconify did not answer: '.$e->getMessage());

            return self::FAILURE;
        }

        $results = TALLKit::iconLookup($this->bundleNames($collections), retry: true, refresh: true);
        $notFound = array_keys(array_filter($results, fn ($result) => $result['status'] !== 'found'));

        if ($notFound !== []) {
            $this->components->error('Not written, these could not be fetched: '.implode(', ', $notFound));

            return self::FAILURE;
        }

        // The lookup reads the bundle by collection:name only, also for a name written without one.
        $results = collect($results)->mapWithKeys(fn ($result, $name) => [$result['collection'].':'.Str::after($name, ':') => $result])->sortKeys();
        $byCollection = collect($results)->groupBy(fn ($result) => $result['collection'], preserveKeys: true)->map->keys();
        $licenses = $byCollection->keys()->mapWithKeys(fn ($prefix) => [$prefix => $this->licenseText($collections[$prefix]['license']['url'] ?? null)]);
        $unlicensed = $licenses->filter(fn ($text) => $text === null)->keys();

        if ($unlicensed->isNotEmpty()) {
            $this->components->error('Not written, the license text could not be fetched for: '.$unlicensed->implode(', '));

            return self::FAILURE;
        }

        $directory = realpath(dirname(TALLKit::iconBundledPath())) ?: dirname(TALLKit::iconBundledPath());
        File::ensureDirectoryExists($directory);

        File::put(TALLKit::iconBundledPath(), implode(PHP_EOL, [
            '<?php',
            '',
            '// The icons the package\'s own views use, so its components need no network. Made by',
            '// `php artisan tallkit:icons --bundle` from iconify: don\'t edit it, run that again. Licenses: LICENSES.md.',
            '',
            'return [',
            ...collect($results)->map(fn ($result, $name) => '    '.var_export($name, true).' => '.var_export($result['svg'], true).',')->values(),
            '];',
            '',
        ]));

        File::put($directory.'/LICENSES.md', collect([
            '# Icon licenses',
            '',
            'The icons in `icons.php` come from these collections, through [Iconify](https://iconify.design). Each keeps its own license.',
        ])->merge($byCollection->sortKeys()->flatMap(fn ($icons, $prefix) => [
            '',
            sprintf('## %s (`%s`)', $collections[$prefix]['name'] ?? $prefix, $prefix),
            '',
            sprintf('- Author: [%s](%s)', $collections[$prefix]['author']['name'] ?? '?', $collections[$prefix]['author']['url'] ?? ''),
            sprintf('- License: [%s](%s)', $collections[$prefix]['license']['title'] ?? '?', $collections[$prefix]['license']['url'] ?? ''),
            '- Icons: '.$icons->map(fn ($icon) => "`{$icon}`")->implode(', '),
            '',
            '```text',
            $licenses[$prefix],
            '```',
        ]))->implode(PHP_EOL).PHP_EOL);

        $this->components->info(sprintf('%d icons from %d collections in %s.', count($results), $byCollection->count(), $directory));

        return self::SUCCESS;
    }

    protected function bundleNames(array $collections = []): array
    {
        return collect($this->iconsInViews([__DIR__.'/../../resources/views', __DIR__.'/..'], $collections))
            ->merge(collect(TALLKit::fileIconTypes())->map(fn ($type) => "ph:file-{$type}")->push('ph:file'))
            ->filter(fn ($name) => TALLKit::isValidIconName($name))
            ->map(fn ($name) => Str::lower($name))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    // Iconify links each license's page on GitHub; its raw file is the text MIT and Apache ask to ship.
    protected function licenseText(?string $url): ?string
    {
        $raw = preg_replace('~^https://github\.com/([^/]+/[^/]+)/blob/~', 'https://raw.githubusercontent.com/$1/', (string) $url);

        if ($raw === (string) $url) {
            return null;
        }

        try {
            return trim(Http::timeout(10)->get($raw)->throw()->body()) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function quotedValues(string $expression): array
    {
        preg_match_all("/'([^']*)'/", $expression, $matches, PREG_OFFSET_CAPTURE);

        return collect($matches[0])
            ->filter(function (array $match) use ($expression) {
                [$text, $at] = $match;
                $before = rtrim(substr($expression, 0, $at));
                $after = ltrim(substr($expression, $at + strlen($text)));

                return ! Str::endsWith($before, ['[', '(', '==']) && ! Str::startsWith($after, ['=>', ']']);
            })
            ->map(fn (array $match) => trim($match[0], "'"))
            ->filter()
            ->values()
            ->all();
    }

    protected function viewPaths(): array
    {
        foreach (array_filter($this->option('path'), fn ($path) => ! is_dir($path)) as $path) {
            $this->components->warn("Skipped, no such folder: {$path}");
        }

        // Not the package's views: their icons are in its bundle already.
        return collect([resource_path('views'), app_path(), ...$this->option('path')])
            ->filter(fn ($path) => is_dir($path))
            ->all();
    }

    protected function iconsInViews(array $paths, array $collections = []): array
    {
        $names = [];

        foreach ($paths as $path) {
            foreach (File::allFiles($path) as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }

                $contents = $file->getContents();

                // icon, item:icon, icon-trailing, iconCompleted...: the props named icon* across the components.
                $suffix = '(?:-?(?:trailing|on|off|active|completed|indeterminate|Trailing|On|Off|Active|Completed|Indeterminate))?';

                preg_match_all('/(?<=\s)(?:[\w-]+:)*icon'.$suffix.'=(?:"([^"{$]+)"|\'([^\'{$]+)\')/', $contents, $attributes);
                preg_match_all('/<'.ComponentTagCompiler::TAG_PREFIX.'icon\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\sname="([^"{$]+)"/', $contents, $tags);
                preg_match_all('/<'.ComponentTagCompiler::TAG_PREFIX.'icon\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\s:name="([^"]*)"/', $contents, $boundTags);
                preg_match_all('/[\'"]icon(?:Trailing|On|Off|Active|Completed|Indeterminate)?[\'"]\s*=>\s*(?:\$[\w\->\[\]\'"]+\s*(?:\?\?|\?:)\s*)?(?:\'([^\']+)\'|"([^"$]+)")|\bicon:\s*\'([^\']+)\'/', $contents, $arrays);
                preg_match_all('/(?<=\s):(?:[\w-]+:)*icon'.$suffix.'="([^"]*)"/', $contents, $bound);
                preg_match_all('/\$icon(?:Trailing|On|Off|Active|Completed|Indeterminate)?\s*\?\?=\s*([^;]+);/', $contents, $defaults);

                $quoted = collect([...$bound[1], ...$boundTags[1], ...$defaults[1]])->flatMap(fn ($expression) => $this->quotedValues($expression));

                array_push($names, ...array_filter($attributes[1]), ...array_filter($attributes[2]), ...$tags[1], ...array_filter($arrays[1]), ...array_filter($arrays[2]), ...array_filter($arrays[3]), ...$quoted);

                if ($collections !== []) {
                    preg_match_all("/['\"]([a-z0-9]+(?:-[a-z0-9]+)*):([a-z0-9]+(?:-[a-z0-9]+)*)['\"]/", $contents, $prefixed, PREG_SET_ORDER);

                    foreach ($prefixed as [$match, $collection]) {
                        if (isset($collections[$collection])) {
                            $names[] = trim($match, '\'"');
                        }
                    }
                }
            }
        }

        return $names;
    }
}
