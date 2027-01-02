<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;
use TALLKit\Support\ModalHandle;
use TALLKit\Support\ModalsHandle;

test('show outside livewire flashes the modal', function () {
    $this->startSession();

    TALLKit::modal('edit')->show();
    TALLKit::modal('edit')->show();
    TALLKit::modal('delete')->show();

    $this->assertSame(['edit', 'delete'], Session::get('tallkit.modals'));
    $this->assertTrue(TALLKit::isModalFlashed('edit'));
    $this->assertFalse(TALLKit::isModalFlashed('other'));
    $this->assertFalse(TALLKit::isModalFlashed(null));
});

test('modal from previous request is not flashed again', function () {
    $this->startSession();

    TALLKit::flashModal('edit');
    Session::ageFlashData();
    TALLKit::flashModal('other');

    $this->assertSame(['other'], Session::get('tallkit.modals'));

    TALLKit::flashModal('more');

    $this->assertSame(['other', 'more'], Session::get('tallkit.modals'));
});

test('without session nothing is flashed', function () {
    TALLKit::modal('edit')->show();
    TALLKit::flashModal('edit');

    $this->assertFalse(TALLKit::isModalFlashed('edit'));
    $this->assertFalse($this->app['session']->isStarted());
});

test('close outside livewire does nothing', function () {
    $this->startSession();

    TALLKit::modal('edit')->close();
    TALLKit::modals()->close();

    $this->assertNull(Session::get('tallkit.modals'));
});

test('close outside livewire forgets the modal flashed in this request', function () {
    $this->startSession();

    TALLKit::modal('edit')->show();
    TALLKit::modal('delete')->show();
    TALLKit::modal('edit')->close();

    $this->assertSame(['delete'], Session::get('tallkit.modals'));
    $this->assertFalse(TALLKit::isModalFlashed('edit'));

    TALLKit::modals()->close();

    $this->assertSame([], Session::get('tallkit.modals'));
    $this->assertFalse(TALLKit::isModalFlashed('delete'));
});

test('close outside livewire keeps a modal flashed by the previous request', function () {
    $this->startSession();

    TALLKit::flashModal('edit');
    Session::ageFlashData();

    TALLKit::modal('edit')->close();
    TALLKit::modals()->close();

    $this->assertSame(['edit'], Session::get('tallkit.modals'));
});

test('close outside livewire without session', function () {
    TALLKit::modal('edit')->close();

    $this->assertFalse($this->app['session']->isStarted());
});

test('inside livewire dispatches events', function () {
    $component = Livewire::test(new class extends Component
    {
        public function showModal()
        {
            TALLKit::modal('edit')->show();
        }

        public function showScoped()
        {
            TALLKit::modal('edit', scope: true)->show();
        }

        public function closeModal()
        {
            TALLKit::modal('edit')->close();
        }

        public function closeScoped()
        {
            TALLKit::modal('edit', true)->close();
        }

        public function closeAll()
        {
            TALLKit::modals()->close();
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $id = $component->id();
    $dispatch = fn (string $method) => $component->call($method)->effects['dispatches'];

    $this->assertSame([['name' => 'tallkit:modal-show', 'params' => ['name' => 'edit', 'scope' => null]]], $dispatch('showModal'));
    $this->assertSame([['name' => 'tallkit:modal-show', 'params' => ['name' => 'edit', 'scope' => $id]]], $dispatch('showScoped'));
    $this->assertSame([['name' => 'tallkit:modal-close', 'params' => ['name' => 'edit', 'scope' => null]]], $dispatch('closeModal'));
    $this->assertSame([['name' => 'tallkit:modal-close', 'params' => ['name' => 'edit', 'scope' => $id]]], $dispatch('closeScoped'));
    $this->assertSame([['name' => 'tallkit:modal-close', 'params' => []]], $dispatch('closeAll'));
});

test('a modal handle is a named class that opens with show or open', function () {
    $this->startSession();

    $handle = TALLKit::modal('edit');
    $handle->open();

    $this->assertInstanceOf(ModalHandle::class, $handle);
    $this->assertInstanceOf(ModalsHandle::class, TALLKit::modals());
    $this->assertSame(['edit'], Session::get('tallkit.modals'));

    $handle->close();

    $this->assertSame([], Session::get('tallkit.modals'));
});

test('a livewire component opens its modal with open too', function () {
    $component = Livewire::test(new class extends Component
    {
        public function go(): void
        {
            $this->modal('edit')->open();
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $component->call('go')->assertDispatched('tallkit:modal-show', name: 'edit');
});
