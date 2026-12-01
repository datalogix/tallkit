<?php

// XDEBUG_MODE=off php -dopcache.enable_cli=1 .claude/skills/review-component/bench.php '<tk:button>Save</tk:button>' ...
require dirname(__DIR__, 3).'/vendor/autoload.php';

Orchestra\Testbench\Foundation\Application::createFromConfig(
    Orchestra\Testbench\Foundation\Config::loadFromYaml(dirname(__DIR__, 3))
);

foreach (array_slice($argv, 1) as $template) {
    for ($i = 0; $i < 200; $i++) {
        Illuminate\Support\Facades\Blade::render($template);
    }

    $best = INF;

    for ($run = 0; $run < 5; $run++) {
        $start = hrtime(true);

        for ($i = 0; $i < 1000; $i++) {
            Illuminate\Support\Facades\Blade::render($template);
        }

        $best = min($best, (hrtime(true) - $start) / 1e9);
    }

    echo number_format($best, 3, '.', ''), " ms  {$template}\n";
}
