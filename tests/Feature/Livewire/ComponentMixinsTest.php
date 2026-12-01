<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;

function makeComponent(): Component
{
    return new class extends Component
    {
        public function render()
        {
            return '<div></div>';
        }
    };
}

test('macros are registered', function () {
    foreach (['alert', 'modal', 'modals', 'toast', 'uploadPrune', 'uploadKept', 'notificationMarkAsRead', 'notificationMarkAllAsRead', 'notificationDelete'] as $macro) {
        $this->assertTrue(Component::hasMacro($macro), $macro);
    }

    $this->assertFalse(Component::hasMacro('notificationUser'));
});

test('macros that are not notification actions cannot be called from the browser', function () {
    foreach (['alert', 'modal', 'modals', 'toast', 'uploadPrune', 'uploadKept'] as $macro) {
        expect(fn () => Livewire::test(makeComponent()::class)->call($macro))->toThrow(MethodNotFoundException::class);
    }
});

test('alert', function () {
    $this->startSession();

    $this->assertNull(makeComponent()->alert('Saved', 'success'));

    $this->assertSame('Saved', Session::get('status.message'));
    $this->assertSame('success', Session::get('status.type'));
});

test('toast and modal inside livewire', function () {
    $component = Livewire::test(new class extends Component
    {
        public function notify()
        {
            $this->toast('Saved', type: 'success');
        }

        public function open()
        {
            $this->modal('edit')->show();
        }

        public function closeAll()
        {
            $this->modals()->close();
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $component->call('notify')->assertJs('$tallkit.toast', ['message' => 'Saved', 'type' => 'success']);

    $this->assertSame(
        [['name' => 'tallkit:modal-show', 'params' => ['name' => 'edit', 'scope' => $component->id()]]],
        $component->call('open')->effects['dispatches'],
    );
    $this->assertSame([['name' => 'tallkit:modal-close', 'params' => []]], $component->call('closeAll')->effects['dispatches']);
});

test('upload prune and kept', function () {
    Storage::fake('public');
    Storage::disk('public')->put('tallkit-uploads/a.jpg', 'a');
    Storage::disk('public')->put('tallkit-uploads/b.jpg', 'b');

    $component = makeComponent();

    $this->assertSame(
        ['tallkit-uploads/a.jpg'],
        $component->uploadKept(['tallkit-uploads/a.jpg'], ['tallkit-uploads/a.jpg', 'other.jpg']),
    );
    $this->assertSame(
        ['tallkit-uploads/b.jpg'],
        $component->uploadPrune(['tallkit-uploads/a.jpg', 'tallkit-uploads/b.jpg'], ['tallkit-uploads/a.jpg'], 'public'),
    );

    Storage::disk('public')->assertExists('tallkit-uploads/a.jpg');
    Storage::disk('public')->assertMissing('tallkit-uploads/b.jpg');
});
