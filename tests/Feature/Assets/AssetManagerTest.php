<?php

namespace TALLKit\Tests\Feature\Assets;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use TALLKit\Assets\AssetManager;
use TALLKit\Facades\TALLKit;
use TALLKit\Http\Controllers\AssetController;

function versionHash(): string
{
    return json_decode(file_get_contents(__DIR__.'/../../../dist/manifest.json'), true)['/tallkit.js'];
}

test('registers the script route', function () {
    $route = Route::getRoutes()->getByName('tallkit.script');

    $this->assertSame('tallkit/tallkit.js', $route->uri());
    $this->assertSame(AssetController::class.'@script', $route->getActionName());
});

test('scripts renders the script tag', function () {
    config(['tallkit.tooltip' => []]);

    $this->assertSame(
        '<script src="/tallkit/tallkit.js?id='.versionHash().'" data-navigate-once data-tallkit-timezone="UTC" data-tallkit-locale="en"></script>',
        AssetManager::scripts(),
    );
    $this->assertTrue(app('tallkit')->state('assets')['scripts']);
});

test('scripts version hash is cached', function () {
    $first = AssetManager::scripts();

    $this->assertSame($first, AssetManager::scripts());
    $this->assertStringContainsString('id='.versionHash(), $first);
});

test('scripts version falls back to the build time without a manifest entry', function () {
    $manifest = __DIR__.'/../../../dist/manifest.json';
    $backup = file_get_contents($manifest);
    $version = new \ReflectionProperty(AssetManager::class, 'versionHash');

    try {
        file_put_contents($manifest, '{}');
        $version->setValue(null, null);

        $this->assertStringContainsString('id='.filemtime(__DIR__.'/../../../dist/tallkit.js'), AssetManager::scripts());
    } finally {
        file_put_contents($manifest, $backup);
        $version->setValue(null, null);
    }
});

test('scripts without alpine', function () {
    config(['tallkit.load_alpine' => false]);

    $this->assertStringContainsString(' data-tallkit-load-alpine="false"', AssetManager::scripts());
});

test('scripts with tooltip config drops empty values', function () {
    config(['tallkit.tooltip' => ['delay' => 100, 'position' => null, 'align' => '', 'arrow' => false]]);

    $this->assertStringContainsString(
        " data-tallkit-tooltip-defaults='".e(json_encode(['delay' => 100, 'arrow' => false]))."'",
        AssetManager::scripts(),
    );
});

test('scripts url is relative and keeps the base path', function () {
    $this->app->instance('request', Request::create('http://localhost/sub/page', server: [
        'SCRIPT_FILENAME' => '/var/www/sub/index.php',
        'SCRIPT_NAME' => '/sub/index.php',
        'PHP_SELF' => '/sub/index.php',
    ]));
    app('url')->setRequest(app('request'));

    $this->assertStringStartsWith('<script src="/sub/tallkit/tallkit.js?id=', AssetManager::scripts());
});

test('scripts escapes tooltip values', function () {
    config(['tallkit.tooltip' => ['class' => "a'b<c"]]);

    $this->assertStringContainsString(" data-tallkit-tooltip-defaults='".e(json_encode(['class' => "a'b<c"]))."'", AssetManager::scripts());
    $this->assertStringNotContainsString("a'b", AssetManager::scripts());
});

test('scripts with nonce option', function () {
    $this->assertStringEndsWith(' nonce="a&quot;b"></script>', AssetManager::scripts(['nonce' => 'a"b']));
});

test('scripts uses the vite nonce', function () {
    Vite::useCspNonce('vite-nonce');

    $this->assertStringContainsString(' nonce="vite-nonce"', TALLKit::scripts());
});

test('directive renders scripts', function () {
    $this->assertStringContainsString('app(\'tallkit\')->scripts(["nonce" => "x"])', Blade::compileString('@tallkitScripts(["nonce" => "x"])'));
    $this->assertStringContainsString(' nonce="abc"', Blade::render('@tallkitScripts([\'nonce\' => \'abc\'])'));
});

test('marks rendered components on every request', function () {
    $this->assertFalse(app('tallkit')->state('assets')['components']);

    Blade::render('<tk:badge>Hi</tk:badge>');

    $this->assertTrue(app('tallkit')->state('assets')['components']);
    // A wildcard view composer would run on every view of the app (Blaze, when installed, adds its own).
    $this->assertArrayNotHasKey('composing: '.hash('xxh128', 'tallkit').'::*', app('events')->getRawListeners());

    // What Octane does before each request: a view rendered after the last one doesn't leak into it.
    $this->app->forgetScopedInstances();

    $this->assertFalse(app('tallkit')->state('assets')['components']);
    $this->assertFalse(app('tallkit')->state('assets')['scripts']);

    Blade::render('<tk:badge>Hi</tk:badge>');

    $this->assertTrue(app('tallkit')->state('assets')['components']);
});

test('scripts pass the number separators that are set', function () {
    $this->assertStringNotContainsString('separator', AssetManager::scripts());

    config(['tallkit.number' => ['decimal_separator' => ',', 'thousands_separator' => null]]);
    $this->assertStringContainsString(' data-tallkit-decimal-separator=","', AssetManager::scripts());
    $this->assertStringNotContainsString('data-thousands-separator', AssetManager::scripts());

    config(['tallkit.number' => ['decimal_separator' => null, 'thousands_separator' => '']]);
    $this->assertStringContainsString(' data-tallkit-thousands-separator=""', AssetManager::scripts());
});

test('scripts pass the locale numbers and dates are written in', function () {
    app()->setLocale('pt_BR');
    $this->assertStringContainsString(' data-tallkit-locale="pt-BR"', AssetManager::scripts());

    app()->setLocale('en-gb');
    $this->assertStringContainsString(' data-tallkit-locale="en-GB"', AssetManager::scripts());

    app()->setLocale('jp');
    config(['app.fallback_locale' => 'pt_BR']);
    $this->assertStringContainsString(' data-tallkit-locale="pt-BR"', AssetManager::scripts());
});

test('without intl, scripts pass the separators PHP writes numbers with', function () {
    TALLKit::partialMock()->shouldReceive('hasIntl')->andReturn(false);
    app()->setLocale('pt_BR');

    $html = AssetManager::scripts();

    $this->assertStringContainsString(' data-tallkit-decimal-separator="."', $html);
    $this->assertStringContainsString(' data-tallkit-thousands-separator=","', $html);
    $this->assertStringContainsString(' data-tallkit-locale="pt-BR"', $html);
});
