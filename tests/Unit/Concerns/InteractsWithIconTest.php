<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use TALLKit\Facades\TALLKit;
use TALLKit\TALLKit as TALLKitClass;

beforeEach(function () {
    $this->storage = sys_get_temp_dir().'/tallkit-icon-test-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($this->storage);
    $this->app->useStoragePath($this->storage);

    config(['cache.default' => 'array', 'tallkit.icon.collections' => ['mdi', 'ph']]);

    resetStatics();

    Http::preventStrayRequests();
});

afterEach(function () {
    resetStatics();
    File::deleteDirectory($this->storage);
});

function resetStatics(): void
{
    (new \ReflectionProperty(TALLKitClass::class, 'iconManifest'))->setValue(null, null);
    (new \ReflectionProperty(TALLKitClass::class, 'iconBundled'))->setValue(null, null);
}

function iconsPath(string $path = ''): string
{
    return test()->storage.'/app/tallkit/icons'.($path === '' ? '' : '/'.$path);
}

function storeIcon(string $path, string $svg): void
{
    File::ensureDirectoryExists(dirname(iconsPath($path)));
    File::put(iconsPath($path), $svg);
}

function writeManifest(array $icons): void
{
    File::ensureDirectoryExists(iconsPath());
    File::put(iconsPath('manifest.php'), '<?php return '.var_export($icons, true).';');
}

function manifestOnDisk(): array
{
    return include iconsPath('manifest.php');
}

function sanitize(string $svg): ?string
{
    return (new \ReflectionMethod(TALLKitClass::class, 'sanitizeIconSvg'))->invoke(app('tallkit'), $svg);
}

function missingKey(string $name): string
{
    return (fn () => $this->iconMissingKey($name))->call(app('tallkit'));
}

function svg(string $body, string $viewBox = '0 0 24 24'): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="'.$viewBox.'">'.$body.'</svg>';
}

test('icon name is valid', function () {
    $this->assertTrue(TALLKit::isValidIconName('home'));
    $this->assertTrue(TALLKit::isValidIconName('MDI:Home-Outline'));
    $this->assertTrue(TALLKit::isValidIconName('material-symbols:home_rounded'));
    $this->assertTrue(TALLKit::isValidIconName('icon-2'));
    $this->assertFalse(TALLKit::isValidIconName(''));
    $this->assertFalse(TALLKit::isValidIconName('../etc/passwd'));
    $this->assertFalse(TALLKit::isValidIconName('a:b:c'));
    $this->assertFalse(TALLKit::isValidIconName('home-'));
    $this->assertFalse(TALLKit::isValidIconName('-home'));
    $this->assertFalse(TALLKit::isValidIconName('mdi_x:home'));
    $this->assertFalse(TALLKit::isValidIconName('home icon'));
});

test('icon svg rejects empty and invalid names', function () {
    $this->assertNull(TALLKit::iconSvg(null));
    $this->assertNull(TALLKit::iconSvg(''));
    $this->assertNull(TALLKit::iconSvg('bad/name'));
    $this->assertSame(['bad/name' => null], app('tallkit')->state('icons')->getArrayCopy());
});

test('icon svg returns bundled icon without network', function () {
    $bundled = include TALLKit::iconBundledPath();

    $this->assertSame($bundled['mdi:alert-outline'], TALLKit::iconSvg('alert-outline'));
    $this->assertSame($bundled['mdi:alert-outline'], TALLKit::iconSvg('Alert-Outline'));
    $this->assertSame($bundled['mdi:alert-outline'], app('tallkit')->state('icons')['alert-outline']);
    $this->assertFileDoesNotExist(TALLKit::iconManifestPath());
});

test('a name without a collection is not taken from the bundle of another collection', function () {
    config(['tallkit.icon.collections' => ['ph']]);

    $this->assertSame(['status' => 'wanted', 'svg' => null], TALLKit::iconLookup(['check'], fetch: false)['check']);
});

test('a name with a collection is taken from the bundle whatever the collections', function () {
    config(['tallkit.icon.collections' => ['ph']]);
    $bundled = include TALLKit::iconBundledPath();

    $this->assertSame(['status' => 'found', 'svg' => $bundled['mdi:check']], TALLKit::iconLookup(['mdi:check'], fetch: false)['mdi:check']);
    Http::assertNothingSent();
});

test('a name without a collection follows the collections order', function () {
    config(['tallkit.icon.collections' => ['ph', 'mdi']]);
    writeManifest(['mdi:home' => '<svg>m</svg>']);
    storeIcon('mdi/rocket.svg', svg('<g/>'));

    $this->assertSame('wanted', TALLKit::iconLookup(['home'], fetch: false)['home']['status']);
    $this->assertSame('wanted', TALLKit::iconLookup(['rocket'], fetch: false)['rocket']['status']);
    $this->assertSame('wanted', TALLKit::iconLookup(['check'], fetch: false)['check']['status']);

    Cache::put(missingKey('ph:home'), true);
    Cache::put(missingKey('ph:rocket'), true);
    Cache::put(missingKey('ph:check'), true);
    $bundled = include TALLKit::iconBundledPath();

    $this->assertSame(['status' => 'found', 'svg' => '<svg>m</svg>'], TALLKit::iconLookup(['home'], fetch: false)['home']);
    $this->assertSame(['status' => 'found', 'svg' => svg('<g/>')], TALLKit::iconLookup(['rocket'], fetch: false)['rocket']);
    $this->assertSame(['status' => 'found', 'svg' => $bundled['mdi:check']], TALLKit::iconLookup(['check'], fetch: false)['check']);
    $this->assertSame(['mdi:home' => '<svg>m</svg>', 'mdi:rocket' => svg('<g/>')], manifestOnDisk());
    Http::assertNothingSent();
});

test('a collection lacking the icon is remembered so the next one is used without network', function () {
    config(['tallkit.icon.collections' => ['ph', 'mdi']]);
    Http::fake([
        'https://api.iconify.design/ph.json*' => Http::response(['icons' => []]),
        'https://api.iconify.design/mdi.json*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]]),
    ]);

    $this->assertSame('mdi', TALLKit::iconLookup(['home'])['home']['collection']);
    $this->assertTrue(Cache::has(missingKey('ph:home')));
    $this->assertSame(['mdi:home' => svg('<g/>', '0 0 16 16')], manifestOnDisk());

    $this->assertSame(['status' => 'found', 'svg' => svg('<g/>', '0 0 16 16')], TALLKit::iconLookup(['home'])['home']);
    Http::assertSentCount(2);
});

test('icon svg memoizes per request', function () {
    app('tallkit')->state('icons')['alert-outline'] = '<svg>seen</svg>';

    $this->assertSame('<svg>seen</svg>', TALLKit::iconSvg('alert-outline'));
});

test('icon svg fetches a missing icon after the response', function () {
    Http::fake(['*' => Http::response(['icons' => ['rocket' => ['body' => '<g/>'], 'heart' => ['body' => '<g/>']]])]);

    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    $this->assertNull(TALLKit::iconSvg('mdi:heart'));
    Http::assertNothingSent();
    $this->assertCount(1, app(DeferredCallbackCollection::class));

    app(DeferredCallbackCollection::class)->invoke();

    Http::assertSentCount(1);
    $this->assertSame(['mdi:heart', 'mdi:rocket'], array_keys(TALLKit::iconManifest()));
});

test('icon svg schedules one fetch per icon while pending', function () {
    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    app('tallkit')->state('icons')->exchangeArray([]);
    app('tallkit')->state('icon-lookups')->exchangeArray([]);

    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    $this->assertCount(0, app('tallkit')->state('icon-lookups'));
});

test('icon svg does not fetch when disabled', function () {
    config(['tallkit.icon.fetch' => false]);

    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    $this->assertCount(0, app(DeferredCallbackCollection::class));
    Http::assertNothingSent();
});

test('icon svg warns in debug about an icon not in the manifest', function () {
    config(['app.debug' => true, 'tallkit.icon.fetch' => false]);
    Log::spy();

    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));

    Log::shouldHaveReceived('warning')->once()
        ->with('TALLKit: icon [mdi:rocket] is not in the icon manifest. Run `php artisan tallkit:icons` to fetch it.');
});

test('icon svg warns in debug about an icon fetched after the response or while the api is unavailable', function () {
    config(['app.debug' => true]);
    Http::fake();
    Log::spy();

    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));
    Cache::put('tallkit.icon.unavailable', true);
    $this->assertNull(TALLKit::iconSvg('mdi:truck'));

    Log::shouldHaveReceived('warning')
        ->with('TALLKit: icon [mdi:rocket] is not in the icon manifest: it is fetched after this response and shows on the next load. Run `php artisan tallkit:icons` to fetch it ahead of time.');
    Log::shouldHaveReceived('warning')
        ->with('TALLKit: icon [mdi:truck] could not be fetched: Iconify did not answer. It is asked again in a minute.');
});

test('icon svg warns in debug about a missing icon and an invalid name', function () {
    config(['app.debug' => true]);
    Cache::put(missingKey('mdi:nope'), true);
    Log::spy();

    $this->assertNull(TALLKit::iconSvg('mdi:nope'));
    $this->assertNull(TALLKit::iconSvg('not an icon'));

    Log::shouldHaveReceived('warning')->with('TALLKit: icon [mdi:nope] was not found on Iconify.');
    Log::shouldHaveReceived('warning')->with('TALLKit: [not an icon] is not an icon name.');
});

test('icon svg does not warn about a found icon or without debug', function () {
    Log::spy();
    writeManifest(['mdi:home' => '<svg/>']);

    config(['app.debug' => true]);
    $this->assertSame('<svg/>', TALLKit::iconSvg('mdi:home'));

    config(['app.debug' => false, 'tallkit.icon.fetch' => false]);
    $this->assertNull(TALLKit::iconSvg('mdi:rocket'));

    Log::shouldNotHaveReceived('warning');
});

test('icon bundled path points to resources', function () {
    $this->assertSame(realpath(__DIR__.'/../../../resources/icons/icons.php'), realpath(TALLKit::iconBundledPath()));
});

test('bundled icons are empty when file is missing', function () {
    Http::fake(['*' => Http::response('404')]);

    $kit = new class extends TALLKitClass
    {
        public function iconBundledPath(): string
        {
            return '/nonexistent/icons.php';
        }
    };

    $this->assertSame(['status' => 'missing', 'svg' => null], $kit->iconLookup(['alert-outline'])['alert-outline']);
});

test('lookup marks invalid names as missing', function () {
    $this->assertSame(
        ['bad name' => ['status' => 'missing', 'svg' => null]],
        TALLKit::iconLookup(['bad name', 'bad name']),
    );
});

test('lookup reads manifest case insensitively', function () {
    writeManifest(['mdi:home' => '<svg>m</svg>']);

    $this->assertSame(['MDI:Home' => ['status' => 'found', 'svg' => '<svg>m</svg>']], TALLKit::iconLookup(['MDI:Home']));
});

test('icon manifest path and contents', function () {
    $this->assertSame(iconsPath('manifest.php'), TALLKit::iconManifestPath());
    $this->assertSame([], TALLKit::iconManifest());

    writeManifest(['a:b' => '<svg/>']);

    $this->assertSame([], TALLKit::iconManifest());
    $this->assertSame(['a:b' => '<svg/>'], TALLKit::iconManifest(fresh: true));
    $this->assertSame(['a:b' => '<svg/>'], TALLKit::iconManifest());
});

test('a truncated manifest is deleted and ignored', function () {
    Http::fake(['*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]])]);
    File::ensureDirectoryExists(iconsPath());
    File::put(iconsPath('manifest.php'), "<?php\n\nreturn ['mdi:home' => '<svg");

    $this->assertSame([], TALLKit::iconManifest());
    $this->assertFileDoesNotExist(iconsPath('manifest.php'));
    $this->assertSame('found', TALLKit::iconLookup(['mdi:home'])['mdi:home']['status']);
    $this->assertArrayHasKey('mdi:home', manifestOnDisk());
});

test('a manifest write that fails leaves no temporary file and keeps the old manifest', function () {
    writeManifest(['mdi:other' => '<svg>o</svg>']);
    File::partialMock()->shouldReceive('put')->andReturn(false);

    (fn () => $this->rememberIcons(['mdi:home' => '<svg>m</svg>']))->call(app('tallkit'));

    $this->assertSame([], glob(iconsPath('*.tmp')));
    $this->assertSame(['mdi:other' => '<svg>o</svg>'], manifestOnDisk());
});

test('a manifest write that throws removes the partial temporary file', function () {
    writeManifest(['mdi:other' => '<svg>o</svg>']);
    File::partialMock()->shouldReceive('put')->andReturnUsing(function (string $path) {
        file_put_contents($path, '<?php return [');

        throw new \ErrorException('No space left on device');
    });

    expect(fn () => (fn () => $this->rememberIcons(['mdi:home' => '<svg>m</svg>']))->call(app('tallkit')))
        ->toThrow(\ErrorException::class);

    $this->assertSame([], glob(iconsPath('*.tmp')));
    $this->assertSame(['mdi:other' => '<svg>o</svg>'], manifestOnDisk());
});

test('lookup reads stored svg and remembers it', function () {
    writeManifest(['mdi:other' => '<svg>o</svg>']);
    storeIcon('ph/home.svg', svg('<path d="M0 0"/>'));
    Cache::put(missingKey('mdi:home'), true);

    $result = TALLKit::iconLookup(['Home']);

    $this->assertSame('found', $result['Home']['status']);
    $this->assertSame(svg('<path d="M0 0"/>'), $result['Home']['svg']);
    $this->assertSame(['mdi:other' => '<svg>o</svg>', 'ph:home' => $result['Home']['svg']], manifestOnDisk());
    $this->assertSame(manifestOnDisk(), TALLKit::iconManifest());
    $this->assertFileExists(iconsPath('manifest.php.lock'));
    $this->assertSame([], glob(iconsPath('*.tmp')));
});

test('lookup skips names cached as missing', function () {
    Cache::put(missingKey('home'), true);

    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['HOME'])['HOME']);
    Http::assertNothingSent();
});

test('lookup of a missing name does not read the disk', function () {
    Cache::put(missingKey('home'), true);
    storeIcon('ph/home.svg', svg('<path d="M0 0"/>'));

    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['home'])['home']);
});

test('changing the collections looks a missing name up again', function () {
    Http::fake(['*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]])]);
    Cache::put(missingKey('home'), true);

    config(['tallkit.icon.collections' => ['tabler']]);

    $this->assertSame('found', TALLKit::iconLookup(['home'])['home']['status']);
});

test('lookup without writable storage still returns the icon', function () {
    Http::fake(['*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]])]);
    $reported = [];
    $this->app->make(ExceptionHandler::class)->reportable(function (\Throwable $e) use (&$reported) {
        $reported[] = $e;

        return false;
    });

    chmod($this->storage, 0555);

    try {
        $result = TALLKit::iconLookup(['mdi:home'])['mdi:home'];
    } finally {
        chmod($this->storage, 0755);
    }

    $this->assertSame('found', $result['status']);
    $this->assertStringContainsString('viewBox', $result['svg']);
    $this->assertNotEmpty($reported);
    $this->assertFileDoesNotExist(iconsPath('manifest.php'));
});

test('lookup fails fast while api is unavailable', function () {
    Cache::put('tallkit.icon.unavailable', true);

    $this->assertSame(
        ['mdi:a' => ['status' => 'failed', 'svg' => null], 'mdi:b' => ['status' => 'failed', 'svg' => null]],
        TALLKit::iconLookup(['mdi:a', 'mdi:b']),
    );
    Http::assertNothingSent();
});

test('lookup fetches from iconify and stores the svg', function () {
    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response('404'),
        'https://api.iconify.design/ph.json*' => Http::response([
            'width' => 32,
            'icons' => [
                'home' => ['body' => '<path d="M1 1"/>', 'left' => 1, 'top' => 2, 'height' => 20],
            ],
        ]),
    ]);

    $result = TALLKit::iconLookup(['home']);
    $svg = svg('<path d="M1 1"/>', '1 2 32 20');

    $this->assertSame(['home' => ['status' => 'found', 'svg' => $svg, 'collection' => 'ph']], $result);
    $this->assertSame($svg, File::get(iconsPath('ph/home.svg')));
    $this->assertSame(['ph:home' => $svg], manifestOnDisk());
    $this->assertTrue(Cache::has(missingKey('mdi:home')));
    $this->assertFalse(Cache::has('tallkit.icon.unavailable'));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.iconify.design/ph.json?icons=home');
    Http::assertSentCount(2);
});

test('fetch groups icons by collection', function () {
    Http::fake(['*' => Http::response(['icons' => [
        'a' => ['body' => '<g/>'],
        'b' => ['body' => '<g/>'],
    ]])]);

    $result = TALLKit::iconLookup(['mdi:a', 'mdi:b']);

    $this->assertSame(svg('<g/>', '0 0 16 16'), $result['mdi:a']['svg']);
    $this->assertSame('found', $result['mdi:b']['status']);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['icons'] === 'a,b');
});

test('icon not in any collection is cached as missing', function () {
    config(['tallkit.icon.missing_ttl' => 10]);
    Http::fake(['*' => Http::response(['icons' => ['x' => 'not-an-array', 'y' => ['nobody' => true]]])]);

    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['mdi:x'])['mdi:x']);
    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['mdi:y'])['mdi:y']);
    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['mdi:z'])['mdi:z']);
    $this->assertTrue(Cache::has('tallkit.icon.missing:mdi:x'));
    $this->assertFileDoesNotExist(TALLKit::iconManifestPath());

    $this->travel(11)->seconds();

    $this->assertFalse(Cache::has('tallkit.icon.missing:mdi:x'));
});

test('retry and refresh bypass caches', function () {
    Http::fake(['*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]])]);
    Cache::put('tallkit.icon.missing:mdi:home', true);
    Cache::put('tallkit.icon.unavailable', true);

    $this->assertSame('found', TALLKit::iconLookup(['mdi:home'], retry: true)['mdi:home']['status']);

    writeManifest(['mdi:home' => '<svg>old</svg>']);
    File::put(iconsPath('mdi/home.svg'), '<svg>old</svg>');
    TALLKit::iconManifest(fresh: true);

    $refreshed = TALLKit::iconLookup(['mdi:home'], refresh: true)['mdi:home'];

    $this->assertSame(svg('<g/>', '0 0 16 16'), $refreshed['svg']);
    $this->assertSame($refreshed['svg'], manifestOnDisk()['mdi:home']);
    Http::assertSentCount(2);
});

test('unsuccessful response fails and marks api unavailable', function () {
    Http::fake(['*' => Http::response('error', 500)]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:home'])['mdi:home']);
    $this->assertTrue(Cache::has('tallkit.icon.unavailable'));

    $this->travel(61)->seconds();

    $this->assertFalse(Cache::has('tallkit.icon.unavailable'));
});

test('non json response fails', function () {
    Http::fake(['*' => Http::response('not json')]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:home'])['mdi:home']);
    $this->assertTrue(Cache::has('tallkit.icon.unavailable'));
});

test('connection failure fails', function () {
    Http::fake(['*' => Http::failedConnection()]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:home'])['mdi:home']);
    $this->assertTrue(Cache::has('tallkit.icon.unavailable'));
});

test('pool exception is reported and fails', function () {
    $exception = new \RuntimeException('pool exploded');
    $reported = [];
    $this->app->make(ExceptionHandler::class)
        ->reportable(function (\RuntimeException $e) use (&$reported) {
            $reported[] = $e;

            return false;
        });

    Http::shouldReceive('pool')->once()->andThrow($exception);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:home'])['mdi:home']);
    $this->assertSame([$exception], $reported);
});

test('failed collection stops the candidate search', function () {
    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response('', 503),
        'https://api.iconify.design/ph.json*' => Http::response(['icons' => ['home' => ['body' => '<g/>']]]),
    ]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['home'])['home']);
    $this->assertFalse(Cache::has(missingKey('home')));
});

test('aliases resolve to the parent icon', function () {
    Http::fake(['*' => Http::response([
        'icons' => ['home' => ['body' => '<g/>']],
        'aliases' => ['house' => ['parent' => 'cabin'], 'cabin' => ['parent' => 'home']],
    ])]);

    $this->assertSame(svg('<g/>', '0 0 16 16'), TALLKit::iconLookup(['mdi:house'])['mdi:house']['svg']);
});

test('alias loop gives up', function () {
    Http::fake(['*' => Http::response([
        'icons' => [],
        'aliases' => ['a' => ['parent' => 'b'], 'b' => ['parent' => 'a']],
    ])]);

    $this->assertSame(['status' => 'missing', 'svg' => null], TALLKit::iconLookup(['mdi:a'])['mdi:a']);
});

test('transformed alias and icon are fetched as svg', function () {
    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response([
            'icons' => [
                'home' => ['body' => '<g/>'],
                'turned' => ['body' => '<g/>', 'rotate' => 1],
            ],
            'aliases' => ['flipped' => ['parent' => 'home', 'hFlip' => true]],
        ]),
        'https://api.iconify.design/mdi:flipped.svg' => Http::response(svg('<g id="flipped"/>')),
        'https://api.iconify.design/mdi:turned.svg' => Http::response(svg('<g id="turned"/>')),
    ]);

    $result = TALLKit::iconLookup(['mdi:flipped', 'mdi:turned']);

    $this->assertSame(svg('<g id="flipped"/>'), $result['mdi:flipped']['svg']);
    $this->assertSame(svg('<g id="turned"/>'), $result['mdi:turned']['svg']);
    $this->assertSame(svg('<g id="flipped"/>'), File::get(iconsPath('mdi/flipped.svg')));
});

test('svg api failures fail the icon', function () {
    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response(['icons' => [
            'a' => ['body' => '<g/>', 'vFlip' => true],
            'b' => ['body' => '<g/>', 'vFlip' => true],
        ]]),
        'https://api.iconify.design/mdi:a.svg' => Http::response('<SVG>', 404),
        'https://api.iconify.design/mdi:b.svg' => Http::response('nothing'),
    ]);

    $this->assertSame(
        ['mdi:a' => ['status' => 'failed', 'svg' => null], 'mdi:b' => ['status' => 'failed', 'svg' => null]],
        TALLKit::iconLookup(['mdi:a', 'mdi:b']),
    );
});

test('svg api failure marks api unavailable', function () {
    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response(['icons' => ['a' => ['body' => '<g/>', 'vFlip' => true]]]),
        'https://api.iconify.design/mdi:a.svg' => Http::failedConnection(),
    ]);

    TALLKit::iconLookup(['mdi:a']);
    TALLKit::iconLookup(['mdi:a']);

    $this->assertTrue(Cache::has('tallkit.icon.unavailable'));
    Http::assertSentCount(2);
});

test('svg api connection failure is reported', function () {
    $reported = [];
    $this->app->make(ExceptionHandler::class)
        ->reportable(function (\Throwable $e) use (&$reported) {
            $reported[] = $e;

            return false;
        });

    Http::fake([
        'https://api.iconify.design/mdi.json*' => Http::response(['icons' => ['a' => ['body' => '<g/>', 'hFlip' => true]]]),
        'https://api.iconify.design/mdi:a.svg' => Http::failedConnection(),
    ]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:a'])['mdi:a']);
    $this->assertCount(1, $reported);
    $this->assertInstanceOf(ConnectionException::class, $reported[0]);
});

test('unsafe svg body fails', function () {
    Http::fake(['*' => Http::response(['icons' => ['a' => ['body' => '<g>']]])]);

    $this->assertSame(['status' => 'failed', 'svg' => null], TALLKit::iconLookup(['mdi:a'])['mdi:a']);
    $this->assertFileDoesNotExist(iconsPath('mdi/a.svg'));
});

test('rebuild manifest from stored files', function () {
    $this->assertSame(0, TALLKit::rebuildIconManifest());
    $this->assertSame([], manifestOnDisk());

    writeManifest(['stale:icon' => '<svg/>']);
    storeIcon('mdi/home.svg', svg('<g/>'));
    storeIcon('ph/sub/deep.svg', svg('<g/>'));
    storeIcon('mdi/broken.svg', '<svg>');
    storeIcon('mdi/notes.txt', svg('<g/>'));

    $this->assertSame(2, TALLKit::rebuildIconManifest());
    $this->assertSame(['mdi:home' => svg('<g/>'), 'ph:sub:deep' => svg('<g/>')], manifestOnDisk());
    $this->assertSame(manifestOnDisk(), TALLKit::iconManifest());
});

test('sanitize rejects invalid documents', function () {
    $this->assertNull(sanitize('not xml'));
    $this->assertNull(sanitize('<svg>'));
    $this->assertNull(sanitize('<html><body/></html>'));
    $this->assertNull(sanitize('<!DOCTYPE svg [<!ENTITY x "y">]><svg>&x;</svg>'));
    $this->assertNull(sanitize('<!DOCTYPE svg><svg/>'));
});

test('sanitize removes dangerous nodes', function () {
    $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg">'
        .'<?php echo 1; ?><!-- comment -->'
        .'<script>alert(1)</script><SCRIPT>alert(2)</SCRIPT>'
        .'<foreignObject><div>x</div></foreignObject>'
        .'<title>T<b>bold</b></title><desc>D<span>s</span></desc>'
        .'<iframe/><handler/><img/>'
        .'<g><path d="M0 0"/></g>'
        .'</svg>';

    $this->assertSame(
        '<svg xmlns="http://www.w3.org/2000/svg"><title>T</title><desc>D</desc><g><path d="M0 0"/></g></svg>',
        sanitize($svg),
    );
});

test('sanitize removes every style', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg">'
        .'<style>@import "x.css";</style>'
        .'<style>.a{fill:url( "https://evil")}</style>'
        .'<STYLE>.b{fill:url(&#104;ttp://evil)}</STYLE>'
        .'<style>.c{fill:url(#grad)}</style>'
        .'<style>.d{fill:red}</style>'
        .'</svg>';

    $this->assertSame('<svg xmlns="http://www.w3.org/2000/svg"/>', sanitize($svg));
});

test('sanitize removes hidden external styles', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg">'
        .'<style>.a{fill:u\\72l(https://evil)}</style>'
        .'<style>.b{background:image-set("https://evil/x")}</style>'
        .'<style>.c{fill:url(data:image/png;base64,xx)}</style>'
        .'</svg>';

    $this->assertSame('<svg xmlns="http://www.w3.org/2000/svg"/>', sanitize($svg));
});

test('sanitize removes external references in attributes', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
        .'<g style="fill:url(https://evil/x)" fill="url( \'https://evil\')"/>'
        .'<image href="https://evil/p.png" src="//evil/p.png"/>'
        .'<use xlink:href="https://evil/s.svg#a"/>'
        .'<use xlink:href="#a" fill="url(#g)" style="fill:red"/>'
        .'<image href="data:image/png;base64,xx"/>'
        .'</svg>';

    $this->assertSame(
        '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
        .'<g/><image/><use/><use xlink:href="#a" fill="url(#g)" style="fill:red"/><image href="data:image/png;base64,xx"/></svg>',
        sanitize($svg),
    );
});

test('sanitize removes dangerous attributes', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" onload="x()">'
        .'<a href="java&#x09;script:alert(1)" ONCLICK="y()"/>'
        .'<a xlink:href=" JavaScript:alert(1)"/>'
        .'<set attributeName="href" values="0;javascript:alert(1)"/>'
        .'<a href="data:text/html;base64,xx"/>'
        .'<a href="vbscript:x"/>'
        .'<a href="#ok" fill="red"/>'
        .'</svg>';

    $this->assertSame(
        '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
        .'<a/><a/><set attributeName="href"/><a/><a/><a href="#ok" fill="red"/></svg>',
        sanitize($svg),
    );
});

test('sanitize keeps cdata as text', function () {
    $this->assertSame(
        '<svg xmlns="http://www.w3.org/2000/svg"><text>a&lt;b</text></svg>',
        sanitize('<svg xmlns="http://www.w3.org/2000/svg"><text><![CDATA[a<b]]></text></svg>'),
    );
});

test('sanitize restores libxml error mode', function () {
    $previous = libxml_use_internal_errors(false);

    sanitize('<svg>');

    $this->assertFalse(libxml_use_internal_errors($previous));
    $this->assertFalse(libxml_get_last_error());
});
