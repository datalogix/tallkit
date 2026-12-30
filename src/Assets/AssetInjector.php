<?php

namespace TALLKit\Assets;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Str;
use TALLKit\TALLKit;

class AssetInjector
{
    public static function register()
    {
        app('events')->listen(RequestHandled::class, function ($handled) {
            try {
                // An exception thrown inside a slot (abort(403), a validation redirect) leaves the depth moved.
                $response = $handled->response;
                app('tallkit')->checkSlotDepth(failed: ! $response->isSuccessful() || ($response->exception ?? null) !== null);
                self::handle($handled);
            } finally {
                // Scoped bindings are only flushed by Octane and queue workers, not between requests (tests).
                app()->forgetInstance('tallkit.state');
                // What an exception thrown mid-render left there.
                TALLKit::$tagPath = [];
            }
        });
    }

    protected static function handle(RequestHandled $handled)
    {
        if (Str::doesntContain((string) $handled->response->headers->get('content-type'), 'text/html', true)) {
            return;
        }

        // A compressed body has no </html> to find; changing it would also need its encoding redone.
        if ($handled->response->isRedirection() || $handled->response->headers->has('Content-Encoding')
            || (config('app.debug') && $handled->response->isServerError())) {
            return;
        }

        $html = $handled->response->getContent();

        if (! is_string($html) || ! self::shouldInjectAssets()) {
            return;
        }

        $assetsBody = AssetManager::scripts()."\n";

        if (($injected = self::injectAssets($html, $assetsBody)) !== null) {
            // setContent() also replaces $original, where Illuminate's response keeps the view; Symfony's has none.
            $originalContent = $handled->response->original ?? null;
            $handled->response->setContent($injected);
            $handled->response->headers->remove('Content-Length');

            if ($originalContent !== null) {
                $handled->response->original = $originalContent;
            }
        }
    }

    protected static function shouldInjectAssets()
    {
        $inject = config('tallkit.inject_assets', 'auto');
        $rendered = app('tallkit')->state('assets');

        if ($inject === false || $rendered['scripts']) {
            return false;
        }

        return $inject === true || $rendered['components']
            || app('tallkit')->hasRenderedLivewireComponent();
    }

    // Before the last </body> (else </html>): an earlier one is in the content, like a string in an inline script.
    protected static function injectAssets(string $html, string $assetsBody)
    {
        $offset = strripos($html, '</html');

        if ($offset === false) {
            return null;
        }

        $body = strripos($html, '</body', $offset - strlen($html));

        return substr_replace($html, $assetsBody, $body === false ? $offset : $body, 0);
    }
}
