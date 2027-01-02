<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

function flashed(): array
{
    return Session::get('tallkit.toasts', []);
}

test('toast without session is ignored', function () {
    $this->assertNull(TALLKit::toast('Saved'));
    $this->assertSame([], TALLKit::pullFlashedToasts());
    $this->assertFalse($this->app['session']->isStarted());
});

test('toast is flashed outside livewire', function () {
    $this->startSession();

    $this->assertNull(TALLKit::toast('Saved', 'Done', 'success', 3000, 'top-end', true, 'sm', false, [['label' => 'Undo']], 'toast-1'));
    TALLKit::toast(title: 'Only title');

    $this->assertSame([
        [
            'message' => 'Saved',
            'title' => 'Done',
            'type' => 'success',
            'duration' => 3000,
            'position' => 'top-end',
            'progress' => true,
            'size' => 'sm',
            'invert' => false,
            'actions' => [['label' => 'Undo']],
            'id' => 'toast-1',
        ],
        ['title' => 'Only title'],
    ], flashed());
});

test('flashed toasts not yet shown keep only the last ten', function () {
    $this->startSession();

    foreach (range(1, 12) as $index) {
        TALLKit::toast("Toast {$index}");
        session()->ageFlashData();
    }

    $this->assertSame(array_map(fn ($index) => ['message' => "Toast {$index}"], range(3, 12)), flashed());
});

test('flashed toast drops method actions', function () {
    $this->startSession();

    TALLKit::toast('Deleted', actions: [['label' => 'Undo', 'method' => 'undo'], ['label' => 'Open', 'href' => '/x']]);

    $this->assertSame([['message' => 'Deleted', 'actions' => [['label' => 'Open', 'href' => '/x']]]], flashed());
});

test('htmlable content escapes the plain part', function () {
    $this->startSession();

    TALLKit::toast(new HtmlString('<b>Saved</b>'), '<i>Title</i>');
    TALLKit::toast('<b>Raw</b>');

    $this->assertSame([
        ['message' => '<b>Saved</b>', 'title' => '&lt;i&gt;Title&lt;/i&gt;', 'html' => true],
        ['message' => '<b>Raw</b>'],
    ], flashed());
});

test('htmlable title with null message', function () {
    $this->startSession();

    TALLKit::toast(null, new HtmlString('<b>T</b>'));

    $this->assertSame([['title' => '<b>T</b>', 'html' => true]], flashed());
});

test('type proxy maps positional arguments', function () {
    $this->startSession();

    TALLKit::toast()->success('Saved', 'Done', 5000);
    TALLKit::toast()->danger('Failed', position: 'bottom');

    $this->assertSame([
        ['message' => 'Saved', 'title' => 'Done', 'type' => 'success', 'duration' => 5000],
        ['message' => 'Failed', 'type' => 'danger', 'position' => 'bottom'],
    ], flashed());
});

test('type proxy close outside livewire does nothing', function () {
    $this->assertNull(TALLKit::toast()->close('toast-1'));
});

test('pull flashed', function () {
    $this->startSession();

    TALLKit::flashToast(['message' => 'A']);
    TALLKit::flashToast(['message' => 'B']);

    $this->assertSame([['message' => 'A'], ['message' => 'B']], TALLKit::pullFlashedToasts());
    $this->assertSame([], TALLKit::pullFlashedToasts());
});

test('toast inside livewire runs js', function () {
    $component = Livewire::test(new class extends Component
    {
        public function notify()
        {
            TALLKit::toast(new HtmlString('<b>Saved</b>'), type: 'success', actions: [
                ['label' => 'Undo', 'method' => 'undo'],
                ['label' => 'Other', 'method' => 'go', 'component' => 'other-id'],
                ['label' => 'Link', 'href' => '/x'],
            ]);
        }

        public function plain()
        {
            TALLKit::toast('Hi');
        }

        public function close()
        {
            TALLKit::toast()->close('toast-1');
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $component->call('notify')->assertJs('$tallkit.toast', [
        'message' => '<b>Saved</b>',
        'type' => 'success',
        'actions' => [
            ['label' => 'Undo', 'method' => 'undo', 'component' => $component->id()],
            ['label' => 'Other', 'method' => 'go', 'component' => 'other-id'],
            ['label' => 'Link', 'href' => '/x'],
        ],
        'html' => true,
    ]);

    $component->call('plain')->assertJs('$tallkit.toast', ['message' => 'Hi']);
    $component->call('close')->assertJs('$tallkit.toast().close', 'toast-1');
});

test('toast translates a plain text once and keeps a translated one', function () {
    $this->startSession();
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    TALLKit::toast('A', 'A');
    TALLKit::toast(TALLKit::translated("Tom's & co"), 'A');

    $this->assertSame([
        ['message' => 'B', 'title' => 'B'],
        ['message' => 'Tom&#039;s &amp; co', 'title' => 'B', 'html' => true],
    ], flashed());
});
