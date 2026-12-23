<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\Facades\Session;
use TALLKit\Facades\TALLKit;

function alertValues(array $values = []): array
{
    return [
        'message' => null,
        'type' => null,
        'variant' => null,
        'icon' => null,
        'border' => null,
        'title' => null,
        'closable' => null,
        'duration' => null,
        'size' => null,
        'progress' => null,
        'pauseOnHover' => null,
        ...$values,
    ];
}

test('alert is flashed to status', function () {
    $this->startSession();

    $this->assertNull(TALLKit::alert('Saved', 'success', 'solid', 'check', 'left', 'Done', true, 3000, 'sm', null, 'bar', true));

    $this->assertSame(alertValues([
        'message' => 'Saved',
        'type' => 'success',
        'variant' => 'solid',
        'icon' => 'check',
        'border' => 'left',
        'title' => 'Done',
        'closable' => true,
        'duration' => 3000,
        'size' => 'sm',
        'progress' => 'bar',
        'pauseOnHover' => true,
    ]), Session::get('status'));
    $this->assertContains('status', Session::get('_flash.new'));
});

test('alerts in the same request accumulate', function () {
    $this->startSession();

    TALLKit::alert('One');
    TALLKit::alert('Two');
    TALLKit::alert(title: 'Three');

    $this->assertSame([
        alertValues(['message' => 'One']),
        alertValues(['message' => 'Two']),
        alertValues(['title' => 'Three']),
    ], Session::get('status'));
});

test('alert joins a flashed string status', function () {
    $this->startSession();

    Session::flash('status', 'Profile updated');
    TALLKit::alert('Saved');

    $this->assertSame(['Profile updated', alertValues(['message' => 'Saved'])], Session::get('status'));
});

test('alert replaces a status from a previous request', function () {
    $this->startSession();

    Session::put('status', 'old');
    TALLKit::alert('Saved');

    $this->assertSame(alertValues(['message' => 'Saved']), Session::get('status'));
});

test('alert with name and array message', function () {
    $this->startSession();

    TALLKit::alert(['First', 'Second'], name: 'errors-box');

    $this->assertSame(alertValues(['message' => ['First', 'Second']]), Session::get('errors-box'));
    $this->assertNull(Session::get('status'));
});

test('blank alert is ignored', function () {
    $this->startSession();

    $this->assertNull(TALLKit::alert('', title: ' '));
    $this->assertNull(TALLKit::alert(null));

    $this->assertNull(Session::get('status'));
});

test('alert without session is ignored', function () {
    $this->assertNull(TALLKit::alert('Saved'));
    $this->assertFalse($this->app['session']->isStarted());
});

test('type proxy', function () {
    $this->startSession();

    $this->assertNull(TALLKit::alert()->danger('Failed', 'Oops', 'outline'));

    $this->assertSame(
        alertValues(['message' => 'Failed', 'type' => 'danger', 'variant' => 'outline', 'title' => 'Oops']),
        Session::get('status'),
    );
});

test('type proxy fails with positional arguments past the last name', function () {
    $this->startSession();

    $count = (new \ReflectionMethod(TALLKit::getFacadeRoot(), 'alert'))->getNumberOfParameters();

    TALLKit::alert()->danger('Failed', ...array_fill(0, $count, null));
})->throws(\ArgumentCountError::class);

test('type proxy close is not special for alerts', function () {
    $this->startSession();

    TALLKit::alert()->close('Closed');

    $this->assertSame(alertValues(['message' => 'Closed', 'type' => 'close']), Session::get('status'));
});

test('alert keeps an htmlable as its html and translates the other text then', function () {
    $this->startSession();
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    TALLKit::alert(TALLKit::translated("Tom's & co"), title: 'A');

    $this->assertSame(alertValues(['message' => 'Tom&#039;s &amp; co', 'title' => 'B', 'html' => true]), Session::get('status'));
});
