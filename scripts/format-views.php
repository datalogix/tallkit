<?php

// Runs after `pint --blade`, which joins any tag that fits in 120 columns: puts each attribute of a tag with two
// or more on its own line, and aligns multi-line class strings, in the views and the ```blade blocks of the README and docs.
// `--test` reports the files that would change.

$root = dirname(__DIR__);
$dirs = ['resources/views', 'workbench/resources/views'];

function blade_files(string $base, array $dirs): array
{
    $files = [];

    foreach ($dirs as $dir) {
        if (! is_dir("$base/$dir")) {
            continue;
        }

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/$dir", FilesystemIterator::SKIP_DOTS)) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = substr($file->getPathname(), strlen($base) + 1);
            }
        }
    }

    sort($files);

    return $files;
}

function skip_string(string $s, int $i): int
{
    $quote = $s[$i];
    $n = strlen($s);

    for ($i++; $i < $n; $i++) {
        if ($s[$i] === '\\') {
            $i++;
        } elseif ($s[$i] === $quote) {
            return $i + 1;
        }
    }

    return $n;
}

function skip_php_until(string $s, int $i, string $close): int
{
    $n = strlen($s);

    while ($i < $n) {
        if ($s[$i] === "'" || $s[$i] === '"') {
            $i = skip_string($s, $i);
        } elseif (substr_compare($s, $close, $i, strlen($close)) === 0) {
            return $i + strlen($close);
        } else {
            $i++;
        }
    }

    return $n;
}

function skip_echo(string $s, int $i): int
{
    return str_starts_with(substr($s, $i, 3), '{!!') ? skip_php_until($s, $i + 3, '!!}') : skip_php_until($s, $i + 2, '}}');
}

function skip_parens(string $s, int $i): int
{
    $n = strlen($s);
    $depth = 0;

    while ($i < $n) {
        $char = $s[$i];

        if ($char === "'" || $char === '"') {
            $i = skip_string($s, $i);

            continue;
        }

        $i++;

        if ($char === '(') {
            $depth++;
        } elseif ($char === ')' && --$depth === 0) {
            return $i;
        }
    }

    return $n;
}

function skip_value(string $s, int $i): int
{
    $quote = $s[$i];
    $n = strlen($s);

    for ($i++; $i < $n;) {
        if (str_starts_with(substr($s, $i, 2), '{{') || str_starts_with(substr($s, $i, 3), '{!!')) {
            $i = skip_echo($s, $i);
        } elseif ($s[$i] === $quote) {
            return $i + 1;
        } else {
            $i++;
        }
    }

    return $n;
}

/** @return array{int, string, list<string>, bool}|null */
function parse_tag(string $s, int $i): ?array
{
    if (! preg_match('/\G<([a-zA-Z][\w:.\-]*)/', $s, $m, 0, $i)) {
        return null;
    }

    $n = strlen($s);
    $j = $i + strlen($m[0]);
    $tokens = [];

    while (true) {
        $j += strspn($s, " \t\r\n", $j);

        if ($j >= $n) {
            return null;
        }

        if (substr($s, $j, 2) === '/>') {
            return [$j + 2, $m[1], $tokens, true];
        }

        if ($s[$j] === '>') {
            return [$j + 1, $m[1], $tokens, false];
        }

        $start = $j;

        if (str_starts_with(substr($s, $j, 2), '{{') || str_starts_with(substr($s, $j, 3), '{!!')) {
            $j = skip_echo($s, $j);
        } elseif (preg_match('/\G@(if|unless|isset|empty|auth|guest|can|cannot|env|production|error)\b/', $s, $d, 0, $j)) {
            $end = strpos($s, '@end'.$d[1], $j);

            if ($end === false) {
                return null;
            }

            $j = $end + strlen('@end'.$d[1]);
        } elseif (preg_match('/\G@\w+\s*\(/', $s, $d, 0, $j)) {
            $j = skip_parens($s, $j + strlen($d[0]) - 1);
        } elseif (preg_match('/\G[^\s=>"\'\/{]+/', $s, $name, 0, $j)) {
            $j += strlen($name[0]);

            if (($s[$j] ?? '') === '=') {
                $j++;
                $j = in_array($s[$j] ?? '', ['"', "'"], true) ? skip_value($s, $j) : $j + strcspn($s, " \t\r\n>", $j);
            }
        } else {
            return null;
        }

        $tokens[] = substr($s, $start, $j - $start);
    }
}

function break_tags(string $s, bool $doc = false): string
{
    $out = '';
    $n = strlen($s);
    $i = 0;

    while ($i < $n) {
        $j = null;

        if (substr($s, $i, 4) === '{{--') {
            $j = ($end = strpos($s, '--}}', $i)) === false ? $n : $end + 4;
        } elseif (substr($s, $i, 4) === '<!--') {
            $j = ($end = strpos($s, '-->', $i)) === false ? $n : $end + 3;
        } elseif (substr($s, $i, 2) === '{{' || substr($s, $i, 3) === '{!!') {
            $j = skip_echo($s, $i);
        } elseif (preg_match('/\G@(verbatim|php)\b(?!\s*\()/', $s, $d, 0, $i)) {
            $j = ($end = strpos($s, '@end'.$d[1], $i)) === false ? $n : $end + strlen('@end'.$d[1]);
        } elseif (preg_match('/\G@\w+\s*\(/', $s, $d, 0, $i)) {
            $j = skip_parens($s, $i + strlen($d[0]) - 1);
        } elseif ($s[$i] === '<' && ($tag = parse_tag($s, $i))) {
            [$j, $name, $tokens, $selfClosing] = $tag;
            $text = substr($s, $i, $j - $i);

            $line = substr($out, strrpos("\n".$out, "\n"));
            $indent = substr($line, 0, strspn($line, " \t"));

            if (count($tokens) >= 2 && ! str_contains($text, "\n")) {
                $text = "<$name\n".implode("\n", array_map(fn ($token) => "$indent    $token", $tokens))."\n$indent".($selfClosing ? '/>' : '>');
            }

            // In examples, the content of a broken tag goes on its own line, as in the rest of the docs.
            if ($doc && ! $selfClosing && str_contains($text, "\n") && preg_match('/\G([^<\n]+)<\/'.preg_quote($name, '/').'>(?=[ \t]*(\n|$))/', $s, $content, 0, $j)) {
                $text .= "\n$indent    ".trim($content[1])."\n$indent</$name>";
                $j += strlen($content[0]);
            }

            $out .= $text;
            $i = $j;

            if (! $selfClosing && in_array(strtolower($name), ['script', 'style'], true)) {
                $end = stripos($s, "</$name", $i);
                $j = $end === false ? $n : $end;
                $out .= substr($s, $i, $j - $i);
                $i = $j;
            }

            continue;
        }

        if ($j === null) {
            $out .= $s[$i];
            $i++;

            continue;
        }

        $out .= substr($s, $i, $j - $i);
        $i = $j;
    }

    return $out;
}

function align_strings(string $s): string
{
    $lines = explode("\n", $s);
    $count = count($lines);

    for ($i = 0; $i < $count; $i++) {
        if (! preg_match('/^(\s*)(?:\S.*=>\s*)?\'$/', $lines[$i], $open)) {
            continue;
        }

        for ($j = $i + 1; $j < $count && ! preg_match('/^\s*\'(?=[,)\]]|\s*=>|\s*$)/', $lines[$j]); $j++) {
            if (str_contains($lines[$j], "'")) {
                continue 2;
            }
        }

        if ($j >= $count) {
            break;
        }

        $indent = $open[1];

        for ($k = $i + 1; $k < $j; $k++) {
            $lines[$k] = trim($lines[$k]) === '' ? '' : "$indent    ".ltrim($lines[$k]);
        }

        $lines[$j] = $indent.ltrim($lines[$j]);
        $i = $j;
    }

    return implode("\n", $lines);
}

function format_view(string $s): string
{
    return align_strings(break_tags($s));
}

function format_doc(string $s): string
{
    return preg_replace_callback('/^([ \t]*)```blade\n(.*?)\n\1```$/ms', fn ($m) => $m[1]."```blade\n".align_strings(break_tags($m[2], true))."\n$m[1]```", $s);
}

$files = blade_files($root, $dirs);
$docs = ['README.md', ...array_map(fn ($path) => substr($path, strlen($root) + 1), [...glob("$root/docs/*.md"), ...glob("$root/docs/*/*.md")])];

if (! in_array('--test', $argv, true)) {
    foreach ([...$files, ...$docs] as $file) {
        $source = file_get_contents("$root/$file");
        $formatted = str_ends_with($file, '.md') ? format_doc($source) : format_view($source);

        if ($formatted !== $source) {
            file_put_contents("$root/$file", $formatted);
            echo "  formatted $file\n";
        }
    }

    exit(0);
}

$tmp = sys_get_temp_dir().'/tallkit-views-'.getmypid();

foreach ($files as $file) {
    @mkdir(dirname("$tmp/$file"), 0777, true);
    copy("$root/$file", "$tmp/$file");
}

exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg("$root/vendor/bin/pint").' --blade --quiet '.escapeshellarg($tmp), $output, $status);

// Pint stops without Prettier in node_modules (npm install): the copy would be compared unformatted.
if ($status !== 0) {
    exec('rm -rf '.escapeshellarg($tmp));
    echo "pint --blade failed (exit $status): run npm install first.\n";

    exit(1);
}

$failed = [];

foreach ($files as $file) {
    if (format_view(file_get_contents("$tmp/$file")) !== file_get_contents("$root/$file")) {
        $failed[] = $file;
    }
}

exec('rm -rf '.escapeshellarg($tmp));

foreach ($docs as $file) {
    $source = file_get_contents("$root/$file");

    if (format_doc($source) !== $source) {
        $failed[] = $file;
    }
}

foreach ($failed as $file) {
    echo "  $file\n";
}

if ($failed) {
    echo count($failed)." file(s) not formatted: run composer format.\n";

    exit(1);
}
