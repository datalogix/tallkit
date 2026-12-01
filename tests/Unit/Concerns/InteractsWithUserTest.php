<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Auth\GenericUser;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

test('user context without user', function () {
    $this->assertSame([null, null, null, null], TALLKit::userContext(new ComponentAttributeBag));
});

test('user context from authenticated user', function () {
    $user = new GenericUser(['id' => 1, 'name' => 'Jane', 'email' => 'jane@example.com', 'username' => 'jane']);
    $this->actingAs($user);

    $attributes = new ComponentAttributeBag(['class' => 'x']);

    $this->assertSame([$user, 'Jane', 'jane@example.com', 'jane'], TALLKit::userContext($attributes));
    $this->assertSame(['class' => 'x'], $attributes->getAttributes());
});

test('user context does not fall back to the authenticated user when user is null', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Jane']));

    $this->assertSame([null, null, null, null], TALLKit::userContext(new ComponentAttributeBag(['user' => null])));
});

test('user context uses guard', function () {
    config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'users']]);

    $admin = new GenericUser(['id' => 2, 'name' => 'Admin']);
    auth()->guard('admin')->setUser($admin);

    $attributes = new ComponentAttributeBag(['guard' => 'admin']);

    $this->assertSame([$admin, 'Admin', null, null], TALLKit::userContext($attributes));
    $this->assertSame([], $attributes->getAttributes());
    $this->assertSame([null, null, null, null], TALLKit::userContext(new ComponentAttributeBag));
});

test('user context with given user and overrides', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Auth']));

    $user = ['name' => 'Given', 'email' => 'given@example.com'];
    $attributes = new ComponentAttributeBag(['user' => $user, 'email' => 'other@example.com']);

    $this->assertSame([$user, 'Given', 'other@example.com', null], TALLKit::userContext($attributes));
    $this->assertSame([], $attributes->getAttributes());
});

test('user context with explicit fields skips auth user', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Auth', 'email' => 'auth@example.com']));

    $this->assertSame([null, null, null, 'bob'], TALLKit::userContext(new ComponentAttributeBag(['username' => 'bob'])));
    $this->assertSame([null, 'Bob', null, null], TALLKit::userContext(new ComponentAttributeBag(['name' => 'Bob'])));
    $this->assertSame([null, null, null, null], TALLKit::userContext(new ComponentAttributeBag(['name' => null])));
});

test('user context decodes only exactly escaped values', function () {
    $this->assertSame([null, "O'Neil & Co", null, null], TALLKit::userContext(new ComponentAttributeBag(['name' => e("O'Neil & Co")])));
    $this->assertSame([null, 'A & B', null, null], TALLKit::userContext(new ComponentAttributeBag(['name' => 'A & B'])));
    $this->assertSame([null, '&amp;', null, null], TALLKit::userContext(new ComponentAttributeBag(['name' => '&amp;amp;'])));
});

test('user context does not decode the models values', function () {
    $user = new GenericUser(['id' => 1, 'name' => 'Tom &amp; Co']);

    $this->assertSame('Tom &amp; Co', TALLKit::userContext(new ComponentAttributeBag(['user' => $user]))[1]);
    $this->assertSame('Tom & Co', TALLKit::userContext(new ComponentAttributeBag(['name' => 'Tom &amp; Co']))[1]);
});
