<?php

namespace TALLKit\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use TALLKit\Facades\TALLKit;

test('a modal flashed and shown by the same request does not open again on the next page', function () {
    Route::get('/show', function () {
        TALLKit::modal('welcome')->show();

        return Blade::render('<tk:modal name="welcome">Hi</tk:modal>');
    })->middleware('web');

    Route::get('/next', fn () => Blade::render('<tk:modal name="welcome">Hi</tk:modal>'))->middleware('web');

    $this->get('/show')->assertSee('\u0022open\u0022:true', false);
    $this->get('/next')->assertSee('\u0022open\u0022:false', false);
});

test('a modal flashed before a redirect opens on the next page only', function () {
    Route::get('/show', function () {
        TALLKit::modal('welcome')->show();

        return redirect('/next');
    })->middleware('web');

    Route::get('/next', fn () => Blade::render('<tk:modal name="welcome">Hi</tk:modal>'))->middleware('web');

    $this->get('/show')->assertRedirect('/next');
    $this->get('/next')->assertSee('\u0022open\u0022:true', false);
    $this->get('/next')->assertSee('\u0022open\u0022:false', false);
});

test('every copy of a flashed modal in the page opens', function () {
    Route::get('/show', function () {
        TALLKit::modal('welcome')->show();

        return redirect('/next');
    })->middleware('web');

    Route::get('/next', fn () => Blade::render('<tk:modal name="welcome">A</tk:modal><tk:modal name="welcome">B</tk:modal>'))->middleware('web');

    $this->get('/show');

    $this->assertSame(2, substr_count($this->get('/next')->getContent(), '\u0022open\u0022:true'));
});
