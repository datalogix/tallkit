<?php

use Illuminate\Support\Facades\Route;

$views = dirname(__DIR__).'/resources/views';

foreach (glob($views.'/pages/*.blade.php') as $file) {
    $name = basename($file, '.blade.php');

    Route::livewire('/components/'.$name, 'pages::'.$name);
}

foreach (glob($views.'/plain/*.blade.php') as $file) {
    $name = basename($file, '.blade.php');

    Route::view('/plain/'.$name, 'workbench::plain.'.$name);
}

Route::get('/workbench.css', fn () => response()->file(dirname(__DIR__).'/dist/app.css', ['Content-Type' => 'text/css']));
