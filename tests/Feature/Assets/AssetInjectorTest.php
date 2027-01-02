<?php

namespace TALLKit\Tests\Feature\Assets;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use TALLKit\TALLKit;

trait AssetInjectorRoutes
{
    protected function defineRoutes($router): void
    {
        Route::get('/plain', fn () => '<html><body><p>Hi</p></body></html>');
        Route::get('/livewire-script', fn () => '<html><body><a href="/x" wire:navigate>X</a><script src="/livewire/livewire.min.js" data-csrf="t" data-update-uri="/livewire/update"></script></body></html>');
        Route::get('/component', fn () => Blade::render('<html><body><tk:badge>Hi</tk:badge></body></html>'));
        Route::get('/scripts', fn () => Blade::render('<html><head>@tallkitScripts</head><body></body></html>'));
        Route::get('/no-html-tag', fn () => '<body><x></x></body>');
        Route::get('/no-body', fn () => '<html><p>Hi</p></html>');
        Route::get('/inline-body', fn () => '<html><body><script>let a = "</body>";</script></body></html>');
        Route::get('/json', fn () => response()->json(['html' => '</body></html>']));
        Route::get('/redirect', fn () => redirect('/plain'));
        Route::get('/error', fn () => response('<html><body></body></html>', 500));
        Route::get('/view', fn () => view('tallkit-test::page'));
        Route::get('/symfony', fn () => new Response('<html><body></body></html>', 200, ['Content-Type' => 'text/html']));
        Route::get('/length', fn () => response('<html><body></body></html>', 200, ['Content-Length' => 26]));
        Route::get('/encoded', fn () => response('<html><body></body></html>', 200, ['Content-Encoding' => 'gzip']));
        Route::get('/upper', fn () => '<HTML><BODY></BODY></HTML>');
        Route::get('/body-first', fn () => '</body></html>');
        Route::get('/livewire', fn () => Blade::render('<html><body>@livewire(\'tallkit-injector-probe\')</body></html>'));
        Route::get('/slot-throws/{status}', fn (string $status) => Blade::render('<html><body><tk:card>@php throw match ($status) { "403" => new \\Illuminate\\Auth\\Access\\AuthorizationException, "404" => (new \\Illuminate\\Database\\Eloquent\\ModelNotFoundException)->setModel("User"), default => new \\Symfony\\Component\\HttpKernel\\Exception\\HttpException((int) $status) }; @endphp</tk:card></body></html>', ['status' => $status]));
        // A view rendered (and failed) before the controller's validation threw.
        Route::get('/validation', function () {
            rescue(fn () => Blade::render('<tk:card>@php throw new \\RuntimeException; @endphp</tk:card>'), report: false);

            throw ValidationException::withMessages(['name' => 'Required']);
        });
        Route::get('/rendered-exception', function () {
            $e = rescue(fn () => Blade::render('<tk:card>@php throw new \\RuntimeException; @endphp</tk:card>'), fn ($e) => $e, false);

            return response('<html><body>Handled</body></html>')->withException($e);
        });
        Route::get('/created', fn () => response(Blade::render('<html><body><tk:badge>Hi</tk:badge></body></html>'), 201));
        Route::get('/stream', fn () => response()->stream(fn () => print '<html><body></body></html>', 200, ['Content-Type' => 'text/html']));
    }
}

uses(AssetInjectorRoutes::class);

test('never changes a streamed response', function () {
    config(['tallkit.inject_assets' => true]);

    $this->assertStringNotContainsString('/tallkit/tallkit.js', $this->get('/stream')->assertOk()->streamedContent());
});

test('injects into a plain symfony response', function () {
    config(['tallkit.inject_assets' => true]);

    $this->get('/symfony')->assertOk()->assertSee('tallkit/tallkit.js', false);
});

test('drops a content length the injection made wrong', function () {
    config(['tallkit.inject_assets' => true]);

    $response = $this->get('/length')->assertOk()->assertSee('tallkit/tallkit.js', false);

    $this->assertFalse($response->headers->has('Content-Length'));
});

test('skips an encoded body', function () {
    config(['tallkit.inject_assets' => true]);

    $this->get('/encoded')->assertDontSee('tallkit/tallkit.js', false);
});

test('finds uppercase tags and a body at the start', function () {
    config(['tallkit.inject_assets' => true]);

    $this->assertStringEndsWith("></script>\n</BODY></HTML>", $this->get('/upper')->getContent());
    $this->assertStringStartsWith('<script', $this->get('/body-first')->getContent());
});

test('injected script carries the vite nonce', function () {
    Vite::useCspNonce('page-nonce');

    $this->get('/component')->assertSee(' nonce="page-nonce"', false);
});

test('does not inject when nothing from tallkit rendered', function () {
    $this->get('/plain')->assertOk()->assertDontSee('tallkit/tallkit.js', false);
});

// Livewire's script alone is not enough: a page loads the package only when a component (tk: or Livewire) renders.
test('skips a page with only the livewire script', function () {
    $this->assertStringNotContainsString('/tallkit/tallkit.js', $this->get('/livewire-script')->assertOk()->getContent());

    config(['tallkit.inject_assets' => true]);

    $this->assertSame(1, substr_count($this->get('/livewire-script')->assertOk()->getContent(), '/tallkit/tallkit.js'));
});

test('injects before body when a component rendered', function () {
    $content = $this->get('/component')->assertOk()->getContent();

    $this->assertSame(1, substr_count($content, '/tallkit/tallkit.js'));
    $this->assertStringEndsWith("></script>\n</body></html>", $content);
});

test('flags are reset after each request', function () {
    $this->get('/component');

    $this->assertFalse(app('tallkit')->state('assets')['components']);
    $this->assertFalse(app('tallkit')->state('assets')['scripts']);

    $this->get('/plain')->assertDontSee('tallkit/tallkit.js', false);

    $this->get('/component')->assertSee('tallkit/tallkit.js', false);
});

test('does not inject twice when the directive was used', function () {
    $content = $this->get('/scripts')->getContent();

    $this->assertSame(1, substr_count($content, '/tallkit/tallkit.js'));
    $this->assertStringContainsString('<head><script', $content);
});

test('injects always when config is true', function () {
    config(['tallkit.inject_assets' => true]);

    $this->get('/plain')->assertSee('tallkit/tallkit.js', false);
});

test('never injects when config is false', function () {
    config(['tallkit.inject_assets' => false]);

    $this->get('/component')->assertDontSee('tallkit/tallkit.js', false);
});

test('injects before html when there is no body', function () {
    config(['tallkit.inject_assets' => true]);

    $this->assertStringEndsWith("></script>\n</html>", $this->get('/no-body')->getContent());
});

test('skips content without closing html', function () {
    config(['tallkit.inject_assets' => true]);

    $this->assertSame('<body><x></x></body>', $this->get('/no-html-tag')->getContent());
});

test('injects before the last body', function () {
    config(['tallkit.inject_assets' => true]);

    $content = $this->get('/inline-body')->getContent();

    $this->assertStringContainsString('let a = "</body>";</script><script', $content);
    $this->assertStringEndsWith("></script>\n</body></html>", $content);
});

test('skips non html responses', function () {
    config(['tallkit.inject_assets' => true]);

    $this->get('/json')->assertExactJson(['html' => '</body></html>']);
});

test('skips redirects', function () {
    config(['tallkit.inject_assets' => true]);

    $this->get('/redirect')->assertRedirect('/plain')->assertDontSee('tallkit/tallkit.js', false);
});

test('skips server errors only in debug', function () {
    config(['tallkit.inject_assets' => true, 'app.debug' => true]);
    $this->get('/error')->assertStatus(500)->assertDontSee('tallkit/tallkit.js', false);

    config(['app.debug' => false]);
    $this->get('/error')->assertStatus(500)->assertSee('tallkit/tallkit.js', false);
});

test('keeps the original response content', function () {
    $this->app['view']->addNamespace('tallkit-test', __DIR__.'/views');
    config(['tallkit.inject_assets' => true]);

    $response = $this->get('/view');

    $response->assertViewIs('tallkit-test::page');
    $response->assertSee('tallkit/tallkit.js', false);
});

test('injects when a livewire component rendered', function () {
    Livewire::component('tallkit-injector-probe', InjectorProbe::class);

    $this->get('/livewire')->assertOk()->assertSee('Probe')->assertSee('tallkit/tallkit.js', false);
});

class InjectorProbe extends Component
{
    public function render()
    {
        return '<div>Probe</div>';
    }
}

test('warns once in debug when a request leaves the component slots unbalanced', function () {
    $warnings = [];
    Log::listen(function ($message) use (&$warnings) {
        $warnings[] = [$message->level, $message->message];
    });

    config(['app.debug' => true]);
    // What an earlier test left behind is the starting point.
    TALLKit::$slotDepthAtRest = TALLKit::$slotDepth;
    $this->get('/component')->assertOk();
    expect($warnings)->toBe([]);

    TALLKit::$slotDepth++;

    try {
        $this->get('/component')->assertOk();
        $this->get('/component')->assertOk();
        expect($warnings)->toHaveCount(1)
            ->and($warnings[0][0])->toBe('warning')
            ->and($warnings[0][1])->toContain('slot depth');

        // Without debug, or for a failed response (an exception mid-render), nothing is logged.
        TALLKit::$slotDepth++;
        $this->get('/error');
        config(['app.debug' => false]);
        TALLKit::$slotDepth++;
        $this->get('/component')->assertOk();
        expect($warnings)->toHaveCount(1);
    } finally {
        TALLKit::$slotDepth -= 3;
    }
});

test('does not warn about the slot depth when an exception in a slot ends the request', function (string $status, int $expected) {
    Log::spy();
    config(['app.debug' => true]);
    TALLKit::$slotDepthAtRest = TALLKit::$slotDepth;
    $depth = TALLKit::$slotDepth;

    try {
        $this->get($status)->assertStatus($expected);
        // A 2xx response with no exception that left the depth moved is still reported.
        TALLKit::$slotDepth++;
        $this->get('/created')->assertCreated();
    } finally {
        TALLKit::$slotDepth = $depth;
        TALLKit::$slotDepthAtRest = $depth;
    }

    Log::shouldHaveReceived('warning')->once();
})->with([
    'authorization' => ['/slot-throws/403', 403],
    'model not found' => ['/slot-throws/404', 404],
    'http exception' => ['/slot-throws/418', 418],
    'validation redirect' => ['/validation', 302],
    'exception rendered as 200' => ['/rendered-exception', 200],
]);
