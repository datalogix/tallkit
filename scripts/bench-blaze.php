<?php

use Composer\InstalledVersions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Fluent;
use Illuminate\Support\HtmlString;
use Illuminate\View\Compilers\Compiler;
use Livewire\Blaze\BlazeServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use Orchestra\Testbench\Foundation\Config;

// Measures each component's render time on plain Blade and on livewire/blaze, using the first Blade example in the
// Usage section of docs/components/<component>.md, and writes the result as JSON (the site's Blaze benchmark page reads it).
// Blaze is not a dependency: `composer require --dev livewire/blaze`, run this, then restore composer.json/lock.
//
//   XDEBUG_MODE=off php scripts/bench-blaze.php [output.json]

$root = dirname(__DIR__);

require $root.'/vendor/autoload.php';

if (! class_exists(BlazeServiceProvider::class)) {
    fwrite(STDERR, "livewire/blaze is not installed: composer require --dev livewire/blaze, then restore composer.json/lock.\n");

    exit(1);
}

$options = getopt('', ['mode:', 'warm', 'out:'], $rest);

// Without --mode, runs each mode twice in its own process: a warm-up that writes the compiled views and the class
// cache, as an app that has served requests has them, then the measure.
if (! isset($options['mode'])) {
    $results = [];

    foreach (['blade', 'blaze'] as $mode) {
        $out = tempnam(sys_get_temp_dir(), 'tallkit-bench');

        foreach (['--warm', '--out='.escapeshellarg($out)] as $flag) {
            passthru(escapeshellarg(PHP_BINARY).' -dopcache.enable_cli=1 -dmemory_limit=1G '.escapeshellarg(__FILE__)." --mode={$mode} {$flag}", $status);

            if ($status !== 0) {
                exit($status);
            }
        }

        $results[$mode] = json_decode(file_get_contents($out), true);
        unlink($out);
    }

    $components = [];

    foreach ($results['blade'] as $name => $blade) {
        $blaze = $results['blaze'][$name];

        $components[] = [
            'component' => $name,
            'blade_ms' => $blade['ms'],
            'blaze_ms' => $blaze['ms'],
            'same_html' => $blade['hash'] === $blaze['hash'],
            'template' => $blade['template'],
        ];
    }

    $json = json_encode([
        'measured_at' => date('Y-m-d'),
        'blaze' => InstalledVersions::getPrettyVersion('livewire/blaze'),
        'php' => PHP_VERSION,
        'laravel' => InstalledVersions::getPrettyVersion('laravel/framework'),
        'components' => $components,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

    isset($rest) && isset($argv[$rest]) ? file_put_contents($argv[$rest], $json) : print $json;

    exit(0);
}

$mode = $options['mode'];
$app = Application::createFromConfig(Config::loadFromYaml($root));

if ($mode === 'blaze') {
    $app->register(BlazeServiceProvider::class);
    // What TALLKitServiceProvider::bootBlaze() does; it ran before Blaze was registered here.
    app('blaze')->optimize()
        ->in($root.'/resources/views')
        ->in($root.'/resources/views/stepper/stepper.blade.php', compile: false)
        ->in($root.'/resources/views/field/group/group.blade.php', compile: false);
}

// Each mode compiles to its own folder: a view compiled by Blaze renders nothing on plain Blade.
$compiled = sys_get_temp_dir().'/tallkit-bench-views-'.$mode;

if (isset($options['warm'])) {
    exec('rm -rf '.escapeshellarg($compiled));
}

@mkdir($compiled, 0777, true);
config(['view.compiled' => $compiled]);
(new ReflectionProperty(Compiler::class, 'cachePath'))->setValue(app('blade.compiler'), $compiled);

// For the examples that use the app's variables.
$vars = [
    'snippet' => "<?php\n\necho 'Hello';",
    'patient' => (object) ['name' => 'Ana Souza', 'tax_id' => '123.456.789-00', 'phone' => '(11) 99999-0000', 'city' => 'São Paulo'],
    'stages' => ['todo' => [(object) ['id' => 1, 'title' => 'Write'], (object) ['id' => 2, 'title' => 'Review']], 'done' => [(object) ['id' => 3, 'title' => 'Ship']]],
    'slot' => new HtmlString('Body'),
    'users' => new LengthAwarePaginator(collect(range(1, 15))->map(fn ($id) => new Fluent(['id' => $id, 'name' => 'User '.$id, 'email' => "user{$id}@example.com"])), 100, 15, 1, ['path' => '/users']),
    'order' => new Fluent(['id' => 1042, 'total' => 99.9, 'created_at' => now()->subDay(), 'paid_at' => now()->subHour()]),
    'menu' => [['label' => 'Dashboard', 'href' => '/'], ['label' => 'Orders', 'href' => '/orders']],
    'step' => 2,
    'similar' => [],
    'comment' => new Fluent(['created_at' => now()->subHour()]),
    'rows' => collect(range(1, 10))->map(fn ($i) => ['name' => "User {$i}", 'email' => "user{$i}@example.com", 'created_at' => now()->subDays($i)->toDateString()]),
];

$render = function (string $template) use ($vars) {
    app()->forgetScopedInstances();

    return Blade::render($template, $vars);
};

$results = [];

foreach (glob($root.'/resources/views/*', GLOB_ONLYDIR) as $directory) {
    $name = basename($directory);
    $doc = $root."/docs/components/{$name}.md";

    if (! is_file($doc) || ! preg_match('/^## Usage\b.*?^```blade\n(.*?)\n```/ms', file_get_contents($doc), $match)) {
        continue;
    }

    $template = str_replace('App\Models\User::query()', '$rows', $match[1]);
    $html = $render($template);
    $start = hrtime(true);

    for ($i = 0; $i < 20; $i++) {
        $render($template);
    }

    $iterations = (int) max(20, min(400, 60 / max((hrtime(true) - $start) / 1e6 / 20, 0.001)));
    $best = INF;

    for ($run = 0; $run < 5; $run++) {
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $render($template);
        }

        $best = min($best, (hrtime(true) - $start) / 1e6 / $iterations);
    }

    $results[$name] = [
        'ms' => round($best, 4),
        // Generated ids and times differ between renders in both modes, so they stay out of the comparison.
        'hash' => md5(preg_replace(['/\s+/', '/(id|for|aria-[a-z]+|x-id|data-tallkit-[a-z-]*id)="[^"]*"/'], [' ', ''], $html)),
        'template' => $template,
    ];
}

app()->terminate();

if (! isset($options['warm'])) {
    file_put_contents($options['out'], json_encode($results));
}

fwrite(STDERR, ($options['warm'] ?? null) === false ? "{$mode}: warmed up\n" : "{$mode}: ".count($results)." components measured\n");
