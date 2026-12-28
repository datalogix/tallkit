<?php

namespace TALLKit\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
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
    $this->assertFalse(TALLKit::hasContent());
    $this->assertFalse(TALLKit::hasContent(null, '', false, new ComponentSlot('')));
    $this->assertTrue(TALLKit::hasContent(null, 0));
    $this->assertTrue(TALLKit::hasContent(new ComponentSlot('x')));
});

test('string value', function () {
    $this->assertSame('a', TALLKit::stringValue('a'));
    $this->assertNull(TALLKit::stringValue(''));
    $this->assertSame('d', TALLKit::stringValue('', 'd'));
    $this->assertSame('d', TALLKit::stringValue(1, 'd'));
    $this->assertNull(TALLKit::stringValue(['a']));
    $this->assertNull(TALLKit::stringValue('  '));
    $this->assertSame(' a ', TALLKit::stringValue(' a '));
    $translated = TALLKit::translated('a');
    $this->assertSame($translated, TALLKit::stringValue($translated));
    $this->assertSame('d', TALLKit::stringValue(TALLKit::translated(' '), 'd'));
    $this->assertNull(TALLKit::stringValue(new ComponentSlot('a')));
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

test('has content edge cases', function () {
    $this->assertFalse(TALLKit::hasContent('  '));
    $this->assertFalse(TALLKit::hasContent(new HtmlString('')));
    $this->assertTrue(TALLKit::hasContent('0'));
    $this->assertTrue(TALLKit::hasContent(0));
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
    $this->assertFalse(TALLKit::inLivewire());
    $this->assertSame('value', TALLKit::unlessLivewire('value'));

    Livewire::test(new class extends Component
    {
        public function render()
        {
            return '<div>{{ var_export(\TALLKit::inLivewire(), true) }}|{{ var_export(\TALLKit::unlessLivewire("value"), true) }}</div>';
        }
    })->assertSee('true|NULL');
});

test('unless livewire keeps the value of fields without wire:model', function () {
    $unbound = new ComponentAttributeBag(['name' => 'api_key']);
    $bound = new ComponentAttributeBag(['wire:model.live' => 'apiKey']);

    $this->assertSame('value', TALLKit::unlessLivewire('value', $bound, 'apiKey'));

    TALLKit::partialMock()->shouldReceive('inLivewire')->andReturn(true);

    $this->assertSame('value', TALLKit::unlessLivewire('value', $unbound));
    $this->assertNull(TALLKit::unlessLivewire('value', $unbound, 'apiKey'));
    $this->assertNull(TALLKit::unlessLivewire('value', $bound));
    $this->assertNull(TALLKit::unlessLivewire('value', $bound, false));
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
