<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

test('helpers do not redeclare existing functions', function () {
    require __DIR__.'/../../src/helpers.php';

    $this->assertTrue(function_exists('route_detect'));
    $this->assertTrue(function_exists('alert'));
});

test('route detect', function () {
    Route::get('/users/{id}', fn () => '')->name('users.show');
    Route::getRoutes()->refreshNameLookups();

    $this->assertSame('http://localhost/users/5', route_detect(['missing', 'users.show'], ['id' => 5]));
    $this->assertSame('http://localhost', route_detect('missing'));
    $this->assertSame('/home', route_detect(null, default: '/home'));
    $this->assertNull(route_detect(['missing'], default: null));
});

test('has content', function () {
    $this->assertFalse(has_content());
    $this->assertFalse(has_content(null, '', false, new ComponentSlot('')));
    $this->assertTrue(has_content(null, 0));
    $this->assertTrue(has_content(new ComponentSlot('x')));
});

test('string value', function () {
    $this->assertSame('a', string_value('a'));
    $this->assertNull(string_value(''));
    $this->assertSame('d', string_value('', 'd'));
    $this->assertSame('d', string_value(1, 'd'));
    $this->assertNull(string_value(['a']));
});

test('make model', function () {
    $this->assertInstanceOf(HelperModel::class, make_model(HelperModel::class));

    if (! class_exists('App\Models\TallkitHelperWidget')) {
        class_alias(HelperModel::class, 'App\Models\TallkitHelperWidget');
    }

    $this->assertInstanceOf(HelperModel::class, make_model('tallkit_helper_widget'));
    $this->assertNull(make_model('tallkit_missing_model'));
});

test('make model uses the app namespace', function () {
    (fn () => $this->namespace = 'TallkitAcme\\')->call($this->app);

    if (! class_exists('TallkitAcme\Models\Widget')) {
        class_alias(HelperModel::class, 'TallkitAcme\Models\Widget');
    }

    try {
        $this->assertInstanceOf(HelperModel::class, make_model('widget'));
    } finally {
        (fn () => $this->namespace = null)->call($this->app);
    }
});

test('has content edge cases', function () {
    $this->assertFalse(has_content('  '));
    $this->assertFalse(has_content(new HtmlString('')));
    $this->assertTrue(has_content('0'));
    $this->assertTrue(has_content(0));
});

test('toast and alert with named arguments', function () {
    $this->startSession();

    $this->assertNull(toast(message: 'x', title: 'y'));
    $this->assertSame([['message' => 'x', 'title' => 'y']], session('tallkit.toasts'));

    alert()->success('Done', 'Title');
    $this->assertSame('Title', session('status')['title']);
    $this->assertSame('success', session('status')['type']);
});

test('in livewire and unless livewire', function () {
    $this->assertFalse(in_livewire());
    $this->assertSame('value', unless_livewire('value'));

    Livewire::test(new class extends Component
    {
        public function render()
        {
            return '<div>{{ var_export(in_livewire(), true) }}|{{ var_export(unless_livewire("value"), true) }}</div>';
        }
    })->assertSee('true|NULL');
});

test('unless livewire keeps the value of fields without wire:model', function () {
    $unbound = new ComponentAttributeBag(['name' => 'api_key']);
    $bound = new ComponentAttributeBag(['wire:model.live' => 'apiKey']);

    $this->assertSame('value', unless_livewire('value', $bound, 'apiKey'));

    TALLKit::partialMock()->shouldReceive('isRenderingLivewire')->andReturn(true);

    $this->assertSame('value', unless_livewire('value', $unbound));
    $this->assertNull(unless_livewire('value', $unbound, 'apiKey'));
    $this->assertNull(unless_livewire('value', $bound));
    $this->assertNull(unless_livewire('value', $bound, false));
});

test('toast and alert helpers', function () {
    $this->startSession();

    $this->assertNull(toast('Saved'));
    $this->assertIsObject(toast());
    $this->assertNull(alert('Done', 'success'));
    $this->assertIsObject(alert());

    $this->assertSame([['message' => 'Saved']], Session::get('tallkit.toasts'));
    $this->assertSame('Done', Session::get('status.message'));
    $this->assertSame('success', Session::get('status.type'));
});

class HelperModel {}
