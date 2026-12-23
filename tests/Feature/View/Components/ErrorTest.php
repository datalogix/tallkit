<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('error announces itself when inserted later', function () {
    $html = Blade::render('<tk:error message="Required" />');

    $this->assertStringContainsString('$tk.announce($el.textContent.trim())', $html);
});

test('error group lists the errors of a bag in a danger alert', function () {
    View::share('errors', (new ViewErrorBag)
        ->put('default', new MessageBag(['name' => ['Name is required'], 'email' => ['Email <b>bad</b>']]))
        ->put('login', new MessageBag(['user' => ['Login failed']])));

    $html = Blade::render('<tk:error.group title="Fix these" />');

    $this->assertMatchesRegularExpression('/role="alert"/', $html);
    $this->assertMatchesRegularExpression('/Fix these.*<li[^>]*>.*Name is required.*<li[^>]*>.*Email &lt;b&gt;bad&lt;\/b&gt;/s', $html);
    $this->assertStringNotContainsString('Login failed', $html);
    $this->assertStringContainsString('Login failed', Blade::render('<tk:error.group bag="login" />'));
});

test('error group renders nothing without errors', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['name' => ['Required']])));

    $this->assertSame('', trim(Blade::render('<tk:error.group bag="other" />')));
});

test('hidden errors are not announced', function () {
    $this->assertStringContainsString('! $el.hidden && $tk.announce', Blade::render('<tk:error message="x" hidden />'));
});
