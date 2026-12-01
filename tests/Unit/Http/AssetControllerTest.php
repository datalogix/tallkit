<?php

namespace TALLKit\Tests\Unit\Http;

use Illuminate\Http\Request;
use TALLKit\Http\Controllers\AssetController;

function subject(): object
{
    return new class extends AssetController
    {
        public function fileResponse(string $file, ?string $contentType = null)
        {
            return $contentType === null ? $this->pretendResponseIsFile($file) : $this->pretendResponseIsFile($file, $contentType);
        }

        public function cacheMatches($lastModified): bool
        {
            return $this->matchesCache($lastModified);
        }
    };
}

test('content type defaults to javascript', function () {
    config(['app.debug' => true]);
    $file = tempnam(sys_get_temp_dir(), 'tk').'.css';
    file_put_contents($file, 'a{}');

    try {
        $response = subject()->fileResponse($file);
        $this->assertSame('application/javascript; charset=utf-8', $response->headers->get('Content-Type'));

        $response = subject()->fileResponse($file, 'text/plain');
        $this->assertSame('text/plain', $response->headers->get('Content-Type'));
    } finally {
        @unlink($file);
    }
});

test('matches cache needs a known modification time', function () {
    $this->app->instance(Request::class, Request::create('/', server: ['HTTP_IF_MODIFIED_SINCE' => gmdate('D, d M Y H:i:s', 0).' GMT']));

    $this->assertFalse(subject()->cacheMatches(false));
    $this->assertTrue(subject()->cacheMatches(0));
    $this->assertFalse(subject()->cacheMatches(1));
});

test('matches cache needs the request header', function () {
    $this->app->instance(Request::class, Request::create('/'));

    $this->assertFalse(subject()->cacheMatches(0));
});
