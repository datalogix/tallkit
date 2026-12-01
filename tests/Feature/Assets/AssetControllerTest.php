<?php

namespace TALLKit\Tests\Feature\Assets;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

function dist(string $file): string
{
    return realpath(__DIR__.'/../../../dist/'.$file);
}

test('serves the full script in debug without cache headers', function () {
    config(['app.debug' => true]);

    $response = $this->get('/tallkit/tallkit.js')->assertOk();

    $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
    $this->assertSame(dist('tallkit.js'), $response->baseResponse->getFile()->getRealPath());
    $this->assertSame('application/javascript; charset=utf-8', $response->headers->get('Content-Type'));
    $this->assertNull($response->headers->get('Expires'));
    $this->assertFalse($response->headers->hasCacheControlDirective('immutable'));
});

test('serves the minified script with cache headers', function () {
    config(['app.debug' => false]);

    $response = $this->get('/tallkit/tallkit.js')->assertOk();

    $this->assertSame(dist('tallkit.min.js'), $response->baseResponse->getFile()->getRealPath());
    $this->assertSame('application/javascript; charset=utf-8', $response->headers->get('Content-Type'));
    $this->assertTrue($response->headers->hasCacheControlDirective('immutable'));
    $this->assertSame('31536000', $response->headers->getCacheControlDirective('max-age'));
    $this->assertSame(
        gmdate('D, d M Y H:i:s', filemtime(dist('tallkit.min.js'))).' GMT',
        $response->headers->get('Last-Modified'),
    );
    $this->assertGreaterThan(strtotime('+364 days'), strtotime($response->headers->get('Expires')));
});

test('answers not modified when the file did not change', function () {
    config(['app.debug' => false]);
    $lastModified = gmdate('D, d M Y H:i:s', filemtime(dist('tallkit.min.js'))).' GMT';

    $response = $this->get('/tallkit/tallkit.js', ['If-Modified-Since' => $lastModified]);

    $response->assertStatus(304);
    $this->assertSame('', $response->getContent());
    $this->assertTrue($response->headers->hasCacheControlDirective('immutable'));
    $this->assertNotNull($response->headers->get('Expires'));
});

test('serves the file when it changed since', function () {
    config(['app.debug' => false]);

    $this->get('/tallkit/tallkit.js', ['If-Modified-Since' => 'Mon, 01 Jan 2001 00:00:00 GMT'])->assertOk();
    $this->get('/tallkit/tallkit.js', ['If-Modified-Since' => 'not a date'])->assertOk();
});
