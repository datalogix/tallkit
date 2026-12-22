<?php

namespace TALLKit\Assets;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;

class AssetManager
{
    protected static ?string $versionHash = null;

    /**
     * Internal: registers the @tallkitScripts directive and the AssetInjector.
     */
    public static function register()
    {
        Blade::directive('tallkitScripts', fn ($expression) => "{!! app('tallkit')->scripts({$expression}) !!}");

        AssetInjector::register();
    }

    /**
     * Internal: the <script> tag for the package's JavaScript, with a relative versioned URL and the data-* options the
     * script reads (Alpine loading, tooltip, timezone, number separators). $options['nonce'] defaults to Vite's CSP
     * nonce. Marks the request so AssetInjector doesn't add a second tag.
     */
    public static function scripts(?array $options = null)
    {
        app('tallkit')->state('assets')['scripts'] = true;

        $nonce = $options['nonce'] ?? Vite::cspNonce();
        $nonce = $nonce ? ' nonce="'.e($nonce).'"' : '';

        $loadAlpine = config('tallkit.load_alpine', true) ? '' : ' data-load-alpine="false"';

        $tooltip = array_filter((array) config('tallkit.tooltip', []), fn ($value) => $value !== null && $value !== '');
        $tooltip = $tooltip ? " data-tooltip='".e(json_encode($tooltip))."'" : '';
        $timezone = ' data-timezone="'.e(config('app.timezone', 'UTC')).'"';

        // tallkit.number, so the script writes numbers with the separators PHP uses (formatNumber(), formatFileSize()).
        $separators = '';

        foreach (['decimal' => config('tallkit.number.decimal_separator'), 'thousands' => config('tallkit.number.thousands_separator')] as $key => $separator) {
            $separators .= $separator === null ? '' : ' data-'.$key.'-separator="'.e((string) $separator).'"';
        }

        // Relative (no stale host behind a proxy or a page cache); route() without the host also drops the base path.
        $src = rtrim(request()->getBaseUrl(), '/').route('tallkit.script', ['id' => self::versionHash()], false);

        return '<script src="'.e($src).'" data-navigate-once'.$loadAlpine.$tooltip.$timezone.$separators.$nonce.'></script>';
    }

    protected static function versionHash(): string
    {
        if (self::$versionHash !== null) {
            return self::$versionHash;
        }

        $manifest = json_decode((string) @file_get_contents(__DIR__.'/../../dist/manifest.json'), true);

        // No manifest: the id is the build's mtime, as the script is cached as immutable and a blank id never changes.
        return self::$versionHash = (string) ($manifest['/tallkit.js'] ?? @filemtime(__DIR__.'/../../dist/tallkit.js') ?: '');
    }
}
