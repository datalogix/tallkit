<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

class ToastRedirectsMountProbe extends Component
{
    public static bool $redirects = true;

    public function mount()
    {
        $this->toast('Denied');
        $this->modal('m')->show();

        if (static::$redirects) {
            $this->redirect('/next');
        }
    }

    public function render()
    {
        return '<div></div>';
    }
}

class ToastRedirectsParentProbe extends Component
{
    public function mount()
    {
        $this->toast('From the parent');
    }

    public function render()
    {
        return '<div><livewire:toast-redirects-mount-probe /></div>';
    }
}

beforeEach(function () {
    ToastRedirectsMountProbe::$redirects = true;

    $this->startSession();
});

function toastRedirectComponent()
{
    return Livewire::test(new class extends Component
    {
        public function save()
        {
            $this->js('console.log', 1);
            $this->toast('Saved', 'Done', actions: [
                ['label' => 'Undo', 'method' => 'undo'],
                ['label' => 'Open', 'href' => '/open'],
            ]);
            $this->redirect('/next');
        }

        public function onlyMethodActions()
        {
            $this->js('$tallkit.toast', ['message' => 'Hi', 'actions' => [['label' => 'Undo', 'method' => 'undo']]]);
            $this->redirect('/next');
        }

        public function openModalAndLeave()
        {
            $this->modal('welcome')->show();
            $this->redirect('/next');
        }

        public function withoutToast()
        {
            $this->js('console.log', 1);
            $this->redirect('/next');
        }

        public function withoutRedirect()
        {
            $this->toast('Saved');
        }

        public function render()
        {
            return '<div></div>';
        }
    });
}

test('toasts before a redirect are flashed', function () {
    $component = toastRedirectComponent()->call('save')->assertRedirect('/next');

    $this->assertSame([['message' => 'Saved', 'title' => 'Done', 'actions' => [['label' => 'Open', 'href' => '/open']]]], Session::get('tallkit.toasts'));
    $this->assertSame([['expression' => 'console.log', 'params' => [1]]], $component->effects['xjs']);
});

test('method actions are dropped', function () {
    toastRedirectComponent()->call('onlyMethodActions');

    $this->assertSame([['message' => 'Hi']], Session::get('tallkit.toasts'));
});

test('redirect without toasts keeps js', function () {
    $component = toastRedirectComponent()->call('withoutToast');

    $this->assertNull(Session::get('tallkit.toasts'));
    $this->assertSame([['expression' => 'console.log', 'params' => [1]]], $component->effects['xjs']);
});

test('toast without redirect stays in js', function () {
    toastRedirectComponent()->call('withoutRedirect')->assertJs('$tallkit.toast', ['message' => 'Saved']);

    $this->assertNull(Session::get('tallkit.toasts'));
});

test('a modal shown before a redirect is flashed', function () {
    $component = toastRedirectComponent()->call('openModalAndLeave');

    $this->assertSame(['welcome'], Session::get('tallkit.modals'));
    $this->assertSame([], $component->effects['dispatches'] ?? []);
});

test('toasts and modals of other components follow the redirect', function () {
    $payload = ['components' => [
        ['effects' => ['xjs' => [
            ['expression' => '$tallkit.toast', 'params' => [['message' => 'From the child']]],
            ['expression' => 'console.log', 'params' => [1]],
        ], 'dispatches' => [['name' => TALLKit::eventName('modal-show'), 'params' => ['name' => 'done', 'scope' => null]]]]],
        ['effects' => ['redirect' => '/next']],
    ]];

    $result = \Livewire\trigger('response', $payload)($payload);

    $this->assertSame([['message' => 'From the child']], Session::get('tallkit.toasts'));
    $this->assertSame(['done'], Session::get('tallkit.modals'));
    $this->assertSame([['expression' => 'console.log', 'params' => [1]]], $result['components'][0]['effects']['xjs']);
    $this->assertSame([], $result['components'][0]['effects']['dispatches']);
});

test('other components keep their toasts without a redirect', function () {
    $payload = ['components' => [['effects' => ['xjs' => [['expression' => '$tallkit.toast', 'params' => [['message' => 'Stay']]]]]]]];

    $this->assertSame($payload, \Livewire\trigger('response', $payload)($payload));
    $this->assertNull(Session::get('tallkit.toasts'));
});

test('toasts and modals before a redirect in mount are flashed', function () {
    Livewire::component('toast-redirects-mount-probe', ToastRedirectsMountProbe::class);
    Route::get('/guarded', fn () => Blade::render('<livewire:toast-redirects-mount-probe />'))->middleware('web');

    $this->get('/guarded')->assertRedirect('/next');

    $this->assertSame([['message' => 'Denied']], Session::get('tallkit.toasts'));
    $this->assertSame(['m'], Session::get('tallkit.modals'));
});

test('toasts and modals in mount without a redirect stay on the page', function () {
    ToastRedirectsMountProbe::$redirects = false;

    $component = Livewire::test(ToastRedirectsMountProbe::class)->assertJs('$tallkit.toast', ['message' => 'Denied']);

    $this->assertSame([[TALLKit::eventName('modal-show'), 'm']], array_map(fn ($event) => [$event['name'], $event['params']['name']], $component->effects['dispatches']));
    $this->assertNull(Session::get('tallkit.toasts'));
    $this->assertNull(Session::get('tallkit.modals'));
});

test('toasts of the parents follow a redirect in a child mount', function () {
    Livewire::component('toast-redirects-mount-probe', ToastRedirectsMountProbe::class);
    Livewire::component('toast-redirects-parent-probe', ToastRedirectsParentProbe::class);
    Route::get('/guarded', fn () => Blade::render('<livewire:toast-redirects-parent-probe />'))->middleware('web');

    $this->get('/guarded')->assertRedirect('/next');

    $this->assertSame([['message' => 'From the parent'], ['message' => 'Denied']], Session::get('tallkit.toasts'));
    $this->assertSame(['m'], Session::get('tallkit.modals'));
});
