<?php

namespace TALLKit\Tests\Unit;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

// The docs/ folder is read as it is by GitHub, by the docs site and by agents (vendor/datalogix/tallkit/docs): a link between two docs points to a
// file that exists and, with an anchor, to one of its headings, named the way GitHub names them.

/**
 * @return array<string, string> Each doc's Markdown by its path in docs/ (guides/introduction.md), code blocks left out.
 */
function docsFiles(): array
{
    $root = dirname(__DIR__, 2).'/docs';
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $path) {
        if ($path->getExtension() === 'md') {
            $name = str_replace(DIRECTORY_SEPARATOR, '/', substr($path->getPathname(), strlen($root) + 1));
            $files[$name] = preg_replace('/^(```|~~~).*?^\1/ms', '', file_get_contents($path->getPathname()));
        }
    }

    ksort($files);

    return $files;
}

/**
 * The path in docs/ a relative link written in a doc points to, with its "./" and "../" resolved.
 */
function docsResolve(string $from, string $href): string
{
    $parts = dirname($from) === '.' ? [] : explode('/', dirname($from));

    foreach (explode('/', $href) as $part) {
        match ($part) {
            '', '.' => null,
            '..' => array_pop($parts),
            default => $parts[] = $part,
        };
    }

    return implode('/', $parts);
}

/**
 * GitHub's anchor for a heading: lower case, punctuation dropped (but "-" and "_"), spaces made "-".
 */
function docsAnchor(string $heading): string
{
    $text = mb_strtolower(strip_tags(trim($heading)));
    $text = preg_replace('/\[([^]]*)]\([^)]*\)/', '$1', $text);

    return str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\-_ ]/u', '', $text));
}

/**
 * @return list<string> The anchors of a doc's headings, with the -1, -2 GitHub gives a repeated one.
 */
function docsAnchors(string $markdown): array
{
    $anchors = [];
    $seen = [];

    preg_match_all('/^#{1,6} +(.+?) *#*$/m', $markdown, $headings);

    foreach ($headings[1] as $heading) {
        $anchor = docsAnchor($heading);
        $anchors[] = isset($seen[$anchor]) ? $anchor.'-'.$seen[$anchor] : $anchor;
        $seen[$anchor] = ($seen[$anchor] ?? 0) + 1;
    }

    return $anchors;
}

test('every link between the docs points to an existing doc and heading', function () {
    $files = docsFiles();
    $anchors = array_map(docsAnchors(...), $files);
    $broken = [];

    foreach ($files as $name => $markdown) {
        preg_match_all('/]\(([^)\s]+)\)/', $markdown, $links);

        foreach ($links[1] as $href) {
            if (preg_match('#^([a-z]+:|//)#i', $href)) {
                continue;
            }

            [$file, $anchor] = array_pad(explode('#', $href, 2), 2, '');
            $file = $file === '' ? $name : docsResolve($name, $file);

            if (! isset($files[$file]) || ($anchor !== '' && ! in_array($anchor, $anchors[$file], true))) {
                $broken[] = "{$name}: {$href}";
            }
        }
    }

    expect($files)->not->toBeEmpty()
        ->and($broken)->toBe([]);
});

test('no heading has an underscore, which the docs site and GitHub turn into different anchors', function () {
    $headings = [];

    foreach (docsFiles() as $name => $markdown) {
        preg_match_all('/^#{2,6} +(.*_.*)$/m', $markdown, $found);
        array_push($headings, ...array_map(fn (string $heading) => "{$name}: {$heading}", $found[1]));
    }

    expect($headings)->toBe([]);
});

test('each doc has a file name of its own, at most one folder down, as the docs site finds it by name', function () {
    $names = array_map(basename(...), array_keys(docsFiles()));

    expect(array_keys(array_filter(array_count_values($names), fn (int $count) => $count > 1)))->toBe([])
        ->and(array_filter(array_keys(docsFiles()), fn (string $path) => substr_count($path, '/') > 1))->toBe([]);
});

test('every doc the Boost guideline names exists, with its heading, and each guide folder lists all its guides', function () {
    $guideline = file_get_contents(dirname(__DIR__, 2).'/resources/boost/guidelines/core.blade.php');
    $files = docsFiles();
    $broken = [];

    preg_match_all('#docs/([a-z-]+/[a-z-]+\.md)(?:\#([a-z0-9-]+))?#', $guideline, $paths, PREG_SET_ORDER);

    foreach ($paths as $match) {
        [$path, $file, $anchor] = array_pad($match, 3, '');

        if (! isset($files[$file]) || ($anchor !== '' && ! in_array($anchor, docsAnchors($files[$file]), true))) {
            $broken[] = $path;
        }
    }

    preg_match_all('#docs/([a-z-]+)/` \(([^)]*)\)#', $guideline, $folders, PREG_SET_ORDER);

    foreach ($folders as [, $folder, $list]) {
        preg_match_all('/`([a-z-]+\.md)`/', $list, $listed);
        $guides = array_map(basename(...), array_filter(array_keys($files), fn (string $name) => str_starts_with($name, $folder.'/')));

        array_push($broken, ...array_map(fn ($name) => "{$folder}/{$name} (listed, missing)", array_diff($listed[1], $guides)));
        // development.md is about working on the package, not about using it.
        array_push($broken, ...array_map(fn ($name) => "{$folder}/{$name} (not listed)", array_diff($guides, $listed[1], ['development.md'])));
    }

    expect($paths)->not->toBeEmpty()
        ->and($folders)->toHaveCount(3)
        ->and($broken)->toBe([]);
});
