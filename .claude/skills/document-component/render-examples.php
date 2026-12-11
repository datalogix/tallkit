<?php

// XDEBUG_MODE=off php .claude/skills/document-component/render-examples.php docs/components/<component>.md [data.php]
// data.php returns the variables the examples use: return ['users' => ...];
require dirname(__DIR__, 3).'/vendor/autoload.php';

Orchestra\Testbench\Foundation\Application::createFromConfig(
    Orchestra\Testbench\Foundation\Config::loadFromYaml(dirname(__DIR__, 3))
);

preg_match_all('/```blade\n(.*?)```/s', file_get_contents($argv[1]), $matches);

$data = isset($argv[2]) ? require $argv[2] : [];

$failed = false;

foreach ($matches[1] as $index => $template) {
    try {
        Illuminate\Support\Facades\Blade::render($template, $data);

        echo 'ok    example ', $index + 1, "\n";
    } catch (Throwable $exception) {
        if (str_contains($exception->getMessage(), 'Undefined variable')) {
            echo 'skip  example ', $index + 1, ': ', $exception->getMessage(), "\n";

            continue;
        }

        $failed = true;

        echo 'FAIL  example ', $index + 1, ': ', $exception->getMessage(), "\n";
    }
}

exit($failed ? 1 : 0);
