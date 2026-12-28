<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentSlot;
use TALLKit\Facades\TALLKit;

afterEach(function () {
    app('view')->flushState();
});

function shareErrors(array $default = [], array $login = []): void
{
    $errors = (new ViewErrorBag)
        ->put('default', new MessageBag($default))
        ->put('login', new MessageBag($login));

    app('view')->share('errors', $errors);
}

test('error bag is empty without errors', function () {
    $bag = TALLKit::errorBag();

    $this->assertInstanceOf(MessageBag::class, $bag);
    $this->assertTrue($bag->isEmpty());
});

test('error bag reads shared errors and named bags', function () {
    shareErrors(['email' => ['Invalid email']], ['password' => ['Wrong password']]);

    $this->assertSame('Invalid email', TALLKit::errorBag()->first('email'));
    $this->assertSame('Wrong password', TALLKit::errorBag('login')->first('password'));
});

test('error bag falls back to session errors', function () {
    $this->app['session']->put('errors', (new ViewErrorBag)->put('default', new MessageBag(['name' => ['Required']])));

    $this->assertSame('Required', TALLKit::errorBag()->first('name'));
});

test('error bag uses the error bag of the parent component', function () {
    shareErrors(['email' => ['Default bag']], ['email' => ['Login bag']]);

    app('view')->startComponent('form', ['errorBag' => 'login']);

    try {
        $this->assertSame('Login bag', TALLKit::errorBag()->first('email'));
        $this->assertSame('Default bag', TALLKit::errorBag('default')->first('email'));
    } finally {
        ob_end_clean();
    }
});

test('has error converts brackets and matches nested keys', function () {
    shareErrors([
        'user.email' => ['Invalid'],
        'tags.0' => ['Bad tag'],
        'roles.1.name' => ['Bad role'],
    ]);

    $this->assertTrue(TALLKit::hasError('user[email]'));
    $this->assertTrue(TALLKit::hasError('user.email'));
    $this->assertTrue(TALLKit::hasError('tags[]'));
    $this->assertTrue(TALLKit::hasError('tags'));
    $this->assertTrue(TALLKit::hasError('roles[][name]'));
    $this->assertFalse(TALLKit::hasError('name'));
    $this->assertFalse(TALLKit::hasError('user[email]', 'login'));
});

test('error key turns a field name into its dotted key', function () {
    $this->assertSame('email', TALLKit::errorKey('email'));
    $this->assertSame('items.0.name', TALLKit::errorKey('items[0][name]'));
    $this->assertSame('files', TALLKit::errorKey('files[]'));
    $this->assertSame('items.*.name', TALLKit::errorKey('items[][name]'));
    $this->assertSame('photos_kept', TALLKit::errorKey('photos_kept'));
});

test('error message', function () {
    shareErrors(['user.email' => ['Invalid'], 'tags.0' => ['Bad tag']], ['email' => ['Login']]);
    $slot = new ComponentSlot('Custom');

    $this->assertSame('Invalid', TALLKit::errorMessage('user[email]'));
    $this->assertSame('Bad tag', TALLKit::errorMessage('tags[]'));
    $this->assertSame('Login', TALLKit::errorMessage('email', bag: 'login'));
    $this->assertSame('', TALLKit::errorMessage('missing'));
    $this->assertSame('Invalid', TALLKit::errorMessage('user.email', $slot));
    $this->assertSame($slot, TALLKit::errorMessage(slot: $slot));
    $this->assertNull(TALLKit::errorMessage());
});

test('error keys stay a bounded cache', function () {
    $keys = fn () => (fn () => static::$errorKeys)->call(app('tallkit'));
    (fn () => static::$errorKeys = [])->call(app('tallkit'));

    for ($i = 0; $i < 1001; $i++) {
        TALLKit::errorKey("rows[{$i}][name]");
    }

    $this->assertCount(1, $keys());
    $this->assertSame('rows.1000.name', TALLKit::errorKey('rows[1000][name]'));
    $this->assertSame('rows.0.name', TALLKit::errorKey('rows[0][name]'));
    $this->assertCount(2, $keys());
});
