<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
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

test('make model', function () {
    $this->assertInstanceOf(HelperModel::class, TALLKit::makeModel(HelperModel::class));

    if (! class_exists('App\Models\TallkitHelperWidget')) {
        class_alias(HelperModel::class, 'App\Models\TallkitHelperWidget');
    }

    $this->assertInstanceOf(HelperModel::class, TALLKit::makeModel('tallkit_helper_widget'));
    $this->assertNull(TALLKit::makeModel('tallkit_missing_model'));
    $this->assertNull(TALLKit::makeModel(HtmlString::class));
    $this->assertNull(TALLKit::makeModel(HelperAbstractModel::class));
});

test('make model uses the app namespace', function () {
    (fn () => $this->namespace = 'TallkitAcme\\')->call($this->app);

    if (! class_exists('TallkitAcme\Models\Widget')) {
        class_alias(HelperModel::class, 'TallkitAcme\Models\Widget');
    }

    try {
        $this->assertInstanceOf(HelperModel::class, TALLKit::makeModel('widget'));
    } finally {
        (fn () => $this->namespace = null)->call($this->app);
    }
});

test('toast and alert with named arguments', function () {
    $this->startSession();

    $this->assertNull(toast(message: 'x', title: 'y'));
    $this->assertSame([['message' => 'x', 'title' => 'y']], session('tallkit.toasts'));

    alert()->success('Done', 'Title');
    $this->assertSame('Title', session('status')['title']);
    $this->assertSame('success', session('status')['type']);
});

test('is rendering livewire and unless wire model', function () {
    $this->assertFalse(TALLKit::isRenderingLivewire());
    $this->assertSame('value', TALLKit::unlessWireModel('value'));

    Livewire::test(new class extends Component
    {
        public function render()
        {
            return '<div>{{ var_export(\TALLKit::isRenderingLivewire(), true) }}|{{ var_export(\TALLKit::unlessWireModel("value"), true) }}</div>';
        }
    })->assertSee('true|NULL');
});

test('unless wire model keeps the value of fields without wire:model', function () {
    $unbound = new ComponentAttributeBag(['name' => 'api_key']);
    $bound = new ComponentAttributeBag(['wire:model.live' => 'apiKey']);

    $this->assertSame('value', TALLKit::unlessWireModel('value', $bound, 'apiKey'));

    TALLKit::partialMock()->shouldReceive('isRenderingLivewire')->andReturn(true);

    $this->assertSame('value', TALLKit::unlessWireModel('value', $unbound));
    $this->assertNull(TALLKit::unlessWireModel('value', $unbound, 'apiKey'));
    $this->assertNull(TALLKit::unlessWireModel('value', $bound));
    $this->assertNull(TALLKit::unlessWireModel('value', $bound, false));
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

class HelperModel extends Model {}

abstract class HelperAbstractModel extends Model {}
