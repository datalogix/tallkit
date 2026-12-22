<?php

namespace TALLKit\Tests\Feature;

use Composer\InstalledVersions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit as TALLKitFacade;
use TALLKit\Livewire\DateRange;
use TALLKit\Livewire\DateRangeSynth;
use TALLKit\TALLKit;
use TALLKit\TALLKitServiceProvider;

beforeEach(function () {
    $this->temp = null;
});

afterEach(function () {
    if ($this->temp !== null) {
        (new Filesystem)->deleteDirectory($this->temp);
    }
});

function temp(): string
{
    // The test proxy has no __isset, so ??= would always assign.
    if (test()->temp === null) {
        test()->temp = sys_get_temp_dir().'/tallkit-provider-'.bin2hex(random_bytes(6));
    }

    (new Filesystem)->ensureDirectoryExists(test()->temp);

    return test()->temp;
}

function provider(): TALLKitServiceProvider
{
    return app()->getProvider(TALLKitServiceProvider::class);
}

function callProvider(string $method, mixed ...$arguments): void
{
    (fn () => $this->{$method}(...$arguments))->call(provider());
}

test('register binds services', function () {
    $this->assertSame($this->app->make(TALLKit::class), $this->app->make('tallkit'));
    $this->assertTrue(class_exists('TALLKit'));
    $this->assertSame(TALLKitFacade::getFacadeRoot(), \TALLKit::getFacadeRoot());

    foreach (['ids', 'component-state', 'field-bags', 'uploads', 'icons', 'avatar-lookups', 'avatars', 'found-images'] as $name) {
        $store = app('tallkit')->state($name);

        $this->assertInstanceOf(\ArrayObject::class, $store);
        $this->assertSame($store, app('tallkit')->state($name));
    }

    $ids = app('tallkit')->state('ids');
    $this->app->forgetScopedInstances();
    $this->assertNotSame($ids, app('tallkit')->state('ids'));

    $this->assertSame('/tallkit/upload', config('tallkit.upload.route'));
});

test('boot registers livewire integration', function () {
    $this->assertNotNull(app('livewire')->findSynth(DateRange::today(), null));
    $this->assertInstanceOf(DateRangeSynth::class, app('livewire')->findSynth('tallkit-date-range', null));
    $this->assertTrue(Component::hasMacro('toast'));
});

test('boot registers blade directives and translations', function () {
    $this->assertArrayHasKey('scope', Blade::getCustomDirectives());
    $this->assertArrayHasKey('endscope', Blade::getCustomDirectives());

    $this->app->setLocale('pt_BR');
    $this->assertSame('Hoje', __('Today'));
});

test('boot registers the package component path', function () {
    $paths = collect(Blade::getAnonymousComponentPaths())->where('prefix', 'tallkit')->pluck('path');

    $this->assertContains(realpath(__DIR__.'/../../resources/views'), $paths->map(fn ($path) => realpath($path))->all());
});

test('app views override the package component path', function () {
    $base = temp();
    mkdir($base.'/resources/views/tallkit', 0777, true);
    file_put_contents($base.'/composer.json', '{"autoload":{"psr-4":{"App\\\\":"app/"}}}');
    file_put_contents($base.'/resources/views/tallkit/custom-widget.blade.php', "@props(['label' => null])\n<span>{{ \$label }}</span>");

    $original = $this->app->basePath();
    $this->app->setBasePath($base);

    try {
        callProvider('bootComponentPath');
        callProvider('registerTagCompiler', $this->app->make('blade.compiler'));

        $this->assertSame('<span>Hi</span>', trim(Blade::render('<tk:custom-widget label="Hi" />')));

        $compiler = app('blade.compiler');
        $compiler->setPath($base.'/resources/views/tallkit/custom-widget.blade.php');
        $this->assertStringContainsString('$__tkProps', $compiler->compileString("@props(['a' => 1])"));
    } finally {
        $this->app->setBasePath($original);
    }
});

test('props compiler only runs on package views', function () {
    $compiler = app('blade.compiler');

    $compiler->setPath(realpath(__DIR__.'/../../resources/views/kbd/kbd.blade.php'));
    $this->assertStringContainsString('$__tkProps', $compiler->compileString("@props(['a' => 1])"));

    $compiler->setPath(__FILE__);
    $this->assertStringNotContainsString('$__tkProps', $compiler->compileString("@props(['a' => 1])"));

    $compiler->setPath('/does/not/exist.blade.php');
    $this->assertStringNotContainsString('$__tkProps', $compiler->compileString("@props(['a' => 1])"));
});

test('tag compiler is applied to blade', function () {
    $this->assertStringContainsString('<kbd', Blade::render('<tk:kbd>K</tk:kbd>'));
});

test('compiled views are cleared when the version changes', function () {
    $base = temp();
    $compiled = $base.'/views';
    mkdir($compiled.'/nested', 0777, true);
    mkdir($base.'/storage/framework', 0777, true);
    file_put_contents($compiled.'/a.php', 'a');
    file_put_contents($compiled.'/nested/b.php', 'b');

    $this->app->useStoragePath($base.'/storage');
    config(['view.compiled' => $compiled]);

    callProvider('bootCompiledViews');

    $version = InstalledVersions::getPrettyVersion('datalogix/tallkit').'@'.InstalledVersions::getReference('datalogix/tallkit')
        .(app()->bound('blaze') ? '+blaze' : '');

    $this->assertSame([], glob($compiled.'/*'));
    $this->assertSame($version, file_get_contents($compiled.'/.tallkit-version'));

    file_put_contents($compiled.'/c.php', 'c');
    callProvider('bootCompiledViews');

    $this->assertFileExists($compiled.'/c.php');
});

test('blaze optimizes the package views except the stepper and the field group themselves', function () {
    $blaze = new class
    {
        public array $paths = [];

        public function optimize(): static
        {
            return $this;
        }

        public function in(string $path, bool $compile = true): static
        {
            $this->paths[realpath($path)] = $compile;

            return $this;
        }
    };

    $this->app->instance('blaze', $blaze);
    callProvider('bootBlaze');

    $views = realpath(__DIR__.'/../../resources/views');

    expect($blaze->paths)->toBe([
        $views => true,
        $views.'/stepper/stepper.blade.php' => false,
        $views.'/field/group/group.blade.php' => false,
    ]);
});

test('compiled views are kept when the stamp cannot be written', function () {
    $base = temp();
    mkdir($base.'/views');
    file_put_contents($base.'/views/a.php', 'a');

    config(['view.compiled' => $base.'/views']);
    chmod($base.'/views', 0555);

    try {
        callProvider('bootCompiledViews');
    } finally {
        chmod($base.'/views', 0755);
    }

    $this->assertFileExists($base.'/views/a.php');
});

test('compiled views require a valid directory', function () {
    $base = temp();
    mkdir($base.'/storage/framework', 0777, true);
    $this->app->useStoragePath($base.'/storage');

    foreach ([null, $base.'/missing'] as $path) {
        config(['view.compiled' => $path]);

        callProvider('bootCompiledViews');

        $this->assertFileDoesNotExist($base.'/missing/.tallkit-version');
    }
});

test('boot registers macros', function () {
    $this->assertTrue(ComponentAttributeBag::hasMacro('pull'));
    $this->assertTrue(ComponentAttributeBag::hasMacro('classes'));
});

test('upload route and rate limiter', function () {
    $route = Route::getRoutes()->getByName('tallkit.upload');

    $this->assertSame('tallkit/upload', $route->uri());
    $this->assertSame(['POST'], $route->methods());
    $this->assertSame(['web', 'throttle:tallkit.uploads'], $route->middleware());

    $limiter = RateLimiter::limiter('tallkit.uploads');

    $guest = Request::create('/tallkit/upload', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1']);
    $limit = $limiter($guest);
    $this->assertInstanceOf(Limit::class, $limit);
    $this->assertSame('ip:10.0.0.1', $limit->key);
    $this->assertSame(60, $limit->maxAttempts);

    config(['tallkit.upload.guard' => 'admin']);
    $user = (new User)->forceFill(['id' => 7]);
    $guards = [];
    $authenticated = Request::create('/tallkit/upload', 'POST');
    $authenticated->setUserResolver(function ($guard) use ($user, &$guards) {
        $guards[] = $guard;

        return $user;
    });

    $this->assertSame('user:7', $limiter($authenticated)->key);
    $this->assertSame(['admin'], $guards);
});

test('upload route follows config and can be disabled', function () {
    config(['tallkit.upload.route' => '/custom/upload', 'tallkit.upload.middleware' => ['api']]);
    callProvider('bootRoutes');

    $route = collect(Route::getRoutes()->getRoutes())->first(fn ($route) => $route->uri() === 'custom/upload');
    $this->assertSame('tallkit.upload', $route->getName());
    $this->assertSame(['api'], $route->middleware());

    $count = count(Route::getRoutes()->getRoutes());
    config(['tallkit.upload.enabled' => false]);
    callProvider('bootRoutes');

    $this->assertCount($count, Route::getRoutes()->getRoutes());
});

test('livewire upload rules', function () {
    $this->assertSame(['required', 'file', 'max:51200'], config('livewire.temporary_file_upload.rules'));

    $rules = function (array $config) {
        config(['livewire.temporary_file_upload.rules' => null, ...$config]);
        callProvider('bootLivewireUploads');

        return config('livewire.temporary_file_upload.rules');
    };

    $this->assertSame(['required', 'file', 'max:30000'], $rules(['tallkit.upload.max_size' => 30000]));
    $this->assertSame(['required', 'file', 'max:12288'], $rules(['tallkit.upload.max_size' => ['image' => 100]]));
    $this->assertSame(['required', 'file', 'max:20480'], $rules(['tallkit.upload.max_size' => []]));
    $this->assertNull($rules(['tallkit.upload.livewire_max_size' => false]));

    config(['livewire.temporary_file_upload.rules' => ['file'], 'tallkit.upload.livewire_max_size' => true]);
    callProvider('bootLivewireUploads');
    $this->assertSame(['file'], config('livewire.temporary_file_upload.rules'));
});

test('console commands and publishing', function () {
    $commands = Artisan::all();

    $this->assertArrayHasKey('tallkit:icons', $commands);
    $this->assertArrayHasKey('tallkit:prune-uploads', $commands);
    $this->assertSame('tallkit:icons', ServiceProvider::$optimizeCommands['tallkit-icons'] ?? null);

    $this->assertSame(
        [realpath(__DIR__.'/../../src').'/../config/tallkit.php' => config_path('tallkit.php')],
        ServiceProvider::pathsToPublish(TALLKitServiceProvider::class, 'tallkit-config'),
    );
});

test('asset route and scripts', function () {
    $this->assertNotNull(Route::getRoutes()->getByName('tallkit.script'));

    $script = TALLKitFacade::scripts();

    $this->assertMatchesRegularExpression('#^<script src="/tallkit/tallkit\.js\?id=[^"]*" data-navigate-once data-tooltip=\'[^\']+\' data-timezone="UTC"></script>$#', $script);
    $this->assertStringContainsString(e(json_encode(array_filter(config('tallkit.tooltip'), fn ($value) => $value !== null && $value !== ''))), $script);

    config(['tallkit.load_alpine' => false, 'tallkit.tooltip' => []]);

    $this->assertMatchesRegularExpression(
        '#^<script src="[^"]+" data-navigate-once data-load-alpine="false" data-timezone="UTC" nonce="a&quot;b"></script>$#',
        TALLKitFacade::scripts(['nonce' => 'a"b']),
    );
});

test('livewire is installed', function () {
    $this->assertTrue(app(TALLKit::class)->isLivewireInstalled());
    $this->assertTrue(class_exists(Livewire::class));
});

test('request state bindings are scoped', function () {
    $this->assertSame(['scripts' => false, 'components' => false], app('tallkit')->state('assets')->getArrayCopy());
    $this->assertInstanceOf(\WeakMap::class, app('tallkit')->state('livewire-queries'));

    foreach (['assets', 'icon-lookups', 'table-columns', 'livewire-queries'] as $name) {
        $first = app('tallkit')->state($name);
        $this->app->forgetScopedInstances();

        $this->assertNotSame($first, app('tallkit')->state($name), $name);
    }
});

test('routes are not registered when cached', function () {
    $router = app('router');
    $before = count($router->getRoutes());

    $provider = new TALLKitServiceProvider($this->app);
    $cached = \Mockery::mock($this->app)->makePartial()->shouldReceive('routesAreCached')->andReturn(true)->getMock();
    (fn () => $this->app = $cached)->call($provider);
    (fn () => $this->bootRoutes())->call($provider);

    $this->assertCount($before, $router->getRoutes());
});

test('the merged config is the package file', function () {
    $this->assertSame(require __DIR__.'/../../config/tallkit.php', config('tallkit'));
});
