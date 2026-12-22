<?php

namespace TALLKit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AssetController extends Controller
{
    /**
     * Serves dist/tallkit.js with app.debug on, dist/tallkit.min.js otherwise, cached for a year as immutable (the URL
     * carries the version).
     */
    public function script()
    {
        return $this->pretendResponseIsFile(
            config('app.debug')
                ? __DIR__.'/../../../dist/tallkit.js'
                : __DIR__.'/../../../dist/tallkit.min.js'
        );
    }

    protected function pretendResponseIsFile(string $file, string $contentType = 'application/javascript; charset=utf-8')
    {
        $headers = ['Content-Type' => $contentType];

        if (config('app.debug')) {
            return response()->file($file, $headers);
        }

        $expires = strtotime('+1 year');
        $lastModified = @filemtime($file);
        $cacheControl = 'public, max-age=31536000, immutable';

        if ($this->matchesCache($lastModified)) {
            return response()->make('', 304, [
                'Expires' => $this->httpDate($expires),
                'Cache-Control' => $cacheControl,
            ]);
        }

        $headers['Expires'] = $this->httpDate($expires);
        $headers['Cache-Control'] = $cacheControl;

        return response()->file($file, $headers);
    }

    protected function matchesCache($lastModified)
    {
        if ($lastModified === false) {
            return false;
        }

        $ifModifiedSince = app(Request::class)->header('if-modified-since');

        if ($ifModifiedSince === null) {
            return false;
        }

        return strtotime($ifModifiedSince) === $lastModified;
    }

    protected function httpDate($timestamp)
    {
        return sprintf('%s GMT', gmdate('D, d M Y H:i:s', $timestamp));
    }
}
