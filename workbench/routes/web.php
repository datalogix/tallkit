<?php

use Illuminate\Support\Facades\Route;
use Workbench\App\Examples;

$views = dirname(__DIR__).'/resources/views';

foreach (glob($views.'/pages/*.blade.php') as $file) {
    $name = basename($file, '.blade.php');

    Route::livewire('/components/'.$name, 'pages::'.$name);
}

foreach (glob($views.'/plain/*.blade.php') as $file) {
    $name = basename($file, '.blade.php');

    Route::view('/plain/'.$name, 'workbench::plain.'.$name);
}

// The examples of a component's doc, shot by the visual-test skill.
Route::get('/examples/{name}', function (string $name) {
    $file = dirname(__DIR__, 2).'/docs/components/'.$name.'.md';

    abort_unless(is_file($file), 404);

    return view('workbench::examples', ['name' => $name, 'examples' => Examples::of($file)]);
})->where('name', '[a-z0-9-]+');

Route::get('/workbench.css', fn () => response()->file(dirname(__DIR__).'/dist/app.css', ['Content-Type' => 'text/css']));
