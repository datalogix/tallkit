<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use TALLKit\Facades\TALLKit;

beforeEach(function () {
    $this->publicPath = sys_get_temp_dir().'/tallkit-url-test-'.uniqid();
    File::ensureDirectoryExists($this->publicPath.'/images');
    $this->app->usePublicPath($this->publicPath);
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
});

function withUrlRequest(string $url, string $base = ''): void
{
    app()->instance('request', Request::create($url, server: $base === '' ? [] : [
        'SCRIPT_FILENAME' => '/var/www'.$base.'/index.php',
        'SCRIPT_NAME' => $base.'/index.php',
        'PHP_SELF' => $base.'/index.php',
    ]));
}

test('route detect', function () {
    Route::get('/dashboard/{id?}', fn () => '')->name('dashboard');
    app('router')->getRoutes()->refreshNameLookups();

    $this->assertSame('http://localhost/dashboard/5', TALLKit::routeDetect(['missing', null, 'dashboard'], ['id' => 5]));
    $this->assertSame('http://localhost/dashboard', TALLKit::routeDetect('dashboard'));
    $this->assertSame('http://localhost', TALLKit::routeDetect('missing'));
    $this->assertSame('/home', TALLKit::routeDetect(null, default: '/home'));
    $this->assertNull(TALLKit::routeDetect([], default: null));
});

test('find asset', function () {
    File::put($this->publicPath.'/logo.svg', '<svg/>');

    $this->assertSame('http://localhost/logo.svg', TALLKit::findAsset(['', 'missing.svg', 'logo.svg']));
    $this->assertSame('http://localhost/logo.svg', TALLKit::findAsset('logo.svg'));
    $this->assertNull(TALLKit::findAsset('missing.svg'));
});

test('find image is memoized', function () {
    $this->assertNull(TALLKit::findImage('logo'));

    File::put($this->publicPath.'/images/logo.jpg', 'x');

    $this->assertNull(TALLKit::findImage('logo'));
    $this->assertSame('http://localhost/images/logo.jpg', TALLKit::findImage('logo', ['images/']));

    $this->app->forgetScopedInstances();

    $this->assertSame('http://localhost/images/logo.jpg', TALLKit::findImage('logo'));
    $this->assertNull(TALLKit::findImage('logo', extensions: ['png']));
});

test('find image keeps dirs and extensions apart in its memo', function () {
    File::ensureDirectoryExists($this->publicPath.'/a');
    File::put($this->publicPath.'/a/x.b', 'x');

    $this->assertSame('http://localhost/a/x.b', TALLKit::findImage('x', ['a/'], ['b', 'c']));
    $this->assertNull(TALLKit::findImage('x', ['a/', 'b'], ['c']));
});

test('safe url', function () {
    $this->assertSame('https://example.com/a', TALLKit::safeUrl(' https://example.com/a '));
    $this->assertSame('HTTP://example.com', TALLKit::safeUrl('HTTP://example.com'));
    $this->assertSame('/path?x=1', TALLKit::safeUrl('/path?x=1'));
    $this->assertNull(TALLKit::safeUrl("java\tscript:alert(1)"));
    $this->assertNull(TALLKit::safeUrl('mailto:a@b.c'));
    $this->assertNull(TALLKit::safeUrl("\x00 "));
    $this->assertNull(TALLKit::safeUrl(null));
});

test('safe href', function () {
    $this->assertSame('mailto:a@b.c', TALLKit::safeHref('mailto:a@b.c'));
    $this->assertSame(' /a ', TALLKit::safeHref(' /a '));
    $this->assertSame('#top', TALLKit::safeHref(str('#top')));
    $this->assertNull(TALLKit::safeHref(null));
    $this->assertNull(TALLKit::safeHref(['/a']));
    $this->assertNull(TALLKit::safeHref(7));
    $this->assertNull(TALLKit::safeHref(' JavaScript:alert(1)'));
    $this->assertNull(TALLKit::safeHref("jav\nascript:alert(1)"));
    $this->assertNull(TALLKit::safeHref('vbscript:x'));
    $this->assertNull(TALLKit::safeHref('data:text/html,x'));
    $this->assertSame('tel:+5511999999999', TALLKit::safeHref('tel:+5511999999999'));
    $this->assertSame('HTTPS://example.com', TALLKit::safeHref('HTTPS://example.com'));
    $this->assertSame('//cdn.example.com/a.png', TALLKit::safeHref('//cdn.example.com/a.png'));
    $this->assertSame('users/1?tab=a:b', TALLKit::safeHref('users/1?tab=a:b'));
    $this->assertNull(TALLKit::safeHref('file:///etc/passwd'));
    $this->assertNull(TALLKit::safeHref('ms-msdt:/id PCWDiagnostic'));
    $this->assertSame('sms:+5511999999999', TALLKit::safeHref('sms:+5511999999999'));
    $this->assertSame('whatsapp://send?phone=5511999999999', TALLKit::safeHref('whatsapp://send?phone=5511999999999'));
    $this->assertNull(TALLKit::safeHref('skype:someone?call'));
});

test('safe href takes the configured schemes but never a script one', function () {
    config(['tallkit.url.allowed_schemes' => ['https', 'SKYPE', 'javascript', 'data']]);

    $this->assertSame('skype:someone?call', TALLKit::safeHref('skype:someone?call'));
    $this->assertNull(TALLKit::safeHref('sms:+5511999999999'));
    $this->assertNull(TALLKit::safeHref('mailto:a@b.c'));
    $this->assertNull(TALLKit::safeHref('javascript:alert(1)'));
    $this->assertNull(TALLKit::safeHref('data:text/html,x'));
    $this->assertSame('/a', TALLKit::safeHref('/a'));
    $this->assertNull(TALLKit::safeHref(''));
    $this->assertNull(TALLKit::safeHref(null));
});

test('is current href by path', function () {
    withUrlRequest('http://localhost/users/5');

    $this->assertTrue(TALLKit::isCurrentHref('/users'));
    $this->assertTrue(TALLKit::isCurrentHref('http://localhost/users/5'));
    $this->assertTrue(TALLKit::isCurrentHref('/users/5/'));
    $this->assertFalse(TALLKit::isCurrentHref('/users', exact: true));
    $this->assertTrue(TALLKit::isCurrentHref('/users/5', exact: true));
    $this->assertFalse(TALLKit::isCurrentHref('/posts'));
    $this->assertFalse(TALLKit::isCurrentHref('/'));
    $this->assertFalse(TALLKit::isCurrentHref(null));
    $this->assertFalse(TALLKit::isCurrentHref(''));
    $this->assertFalse(TALLKit::isCurrentHref('?tab=a'));
    $this->assertFalse(TALLKit::isCurrentHref('https://other.com/users'));
});

test('is current href home', function () {
    withUrlRequest('http://localhost/');

    $this->assertTrue(TALLKit::isCurrentHref('/'));
    $this->assertTrue(TALLKit::isCurrentHref('http://localhost'));
});

test('is current href decodes path', function () {
    withUrlRequest('http://localhost/caf%C3%A9');

    $this->assertTrue(TALLKit::isCurrentHref('/caf%C3%A9'));
});

test('is current href with app url host and base path', function () {
    config(['app.url' => 'https://app.test/sub']);
    withUrlRequest('http://localhost/sub/users', '/sub');

    $this->assertTrue(TALLKit::isCurrentHref('https://app.test/sub/users'));
    $this->assertTrue(TALLKit::isCurrentHref('/sub/users'));
    $this->assertFalse(TALLKit::isCurrentHref('/sub'));
    $this->assertFalse(TALLKit::isCurrentHref('/subway/users'));
});

test('is current href with the request base path and app url without one', function () {
    config(['app.url' => 'http://localhost']);
    withUrlRequest('http://localhost/sub/users', '/sub');

    $this->assertTrue(TALLKit::isCurrentHref(url('/users')));
    $this->assertFalse(TALLKit::isCurrentHref(url('/posts')));
});

test('is current href host is case insensitive', function () {
    withUrlRequest('http://localhost/users');

    $this->assertTrue(TALLKit::isCurrentHref('http://LOCALHOST/users'));
    $this->assertFalse(TALLKit::isCurrentHref('http://other.test/users'));
});

test('is current href base path root', function () {
    config(['app.url' => 'https://app.test/sub']);
    withUrlRequest('http://localhost/sub/', '/sub');

    $this->assertTrue(TALLKit::isCurrentHref('/sub'));
});

test('is current href with query', function () {
    withUrlRequest('http://localhost/users?tab=a&page=2&ids[]=1&ids[]=2&obj[a]=1');

    $this->assertTrue(TALLKit::isCurrentHref('/users?tab=a'));
    $this->assertTrue(TALLKit::isCurrentHref('/users?tab=a&page=2'));
    $this->assertTrue(TALLKit::isCurrentHref('/users?ids[]=1&ids[]=2'));
    $this->assertFalse(TALLKit::isCurrentHref('/users?ids[]=1'));
    $this->assertFalse(TALLKit::isCurrentHref('/users?tab=b'));
    $this->assertFalse(TALLKit::isCurrentHref('/users?missing=1'));
    $this->assertFalse(TALLKit::isCurrentHref('/users?obj=1'));
    $this->assertTrue(TALLKit::isCurrentHref('/users?tab=b', query: false));
    $this->assertTrue(TALLKit::isCurrentHref('/users?tab=a', query: true));
});

test('is current href on livewire request', function () {
    $request = Request::create('http://localhost/livewire/update', 'POST', [
        'components' => [['snapshot' => json_encode(['memo' => ['path' => 'caf%C3%A9/menu']])]],
    ]);
    $request->headers->set('X-Livewire', '1');
    $request->headers->set('referer', 'http://localhost/caf%C3%A9/menu?tab=a');
    $this->app->instance('request', $request);

    $this->assertTrue(TALLKit::isCurrentHref('/café'));
    $this->assertTrue(TALLKit::isCurrentHref('/café/menu', exact: true));
    $this->assertTrue(TALLKit::isCurrentHref('/café/menu?tab=a'));
    $this->assertFalse(TALLKit::isCurrentHref('/café/menu?tab=b'));
    $this->assertFalse(TALLKit::isCurrentHref('/livewire/update'));
});

test('current href match gives the rule a persisted link follows in the browser', function () {
    config(['app.url' => 'https://app.test/sub']);
    withUrlRequest('http://localhost/sub/users', '/sub');

    $this->assertSame('prefix', TALLKit::currentHrefMatch('/sub/users'));
    $this->assertSame('exact', TALLKit::currentHrefMatch('/sub/users', true));
    $this->assertSame('exact', TALLKit::currentHrefMatch('/sub'));
    $this->assertSame('prefix path', TALLKit::currentHrefMatch('/sub/users?tab=a', query: false));
    $this->assertNull(TALLKit::currentHrefMatch('#top'));
    $this->assertNull(TALLKit::currentHrefMatch('https://other.test/users'));
});

test('is current href matches the script on the shared fixture', function () {
    $request = request();

    try {
        foreach (json_decode(file_get_contents(__DIR__.'/../../fixtures/current-href.json'), true) as $case) {
            $this->app->instance('request', Request::create($case['current']));

            $this->assertSame($case['expected'], TALLKit::isCurrentHref($case['href'], $case['exact'], $case['query']), "{$case['href']} at {$case['current']}");
        }
    } finally {
        $this->app->instance('request', $request);
    }
});
