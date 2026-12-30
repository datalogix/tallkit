<?php

namespace TALLKit\Assets;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;

class AssetManager
{
    protected static ?string $versionHash = null;

    public static function register()
    {
        Blade::directive('tallkitScripts', fn ($expression) => "{!! app('tallkit')->scripts({$expression}) !!}");

        AssetInjector::register();
    }

    public static function scripts(?array $options = null)
    {
        app('tallkit')->state('assets')['scripts'] = true;

        $nonce = $options['nonce'] ?? Vite::cspNonce();
        $nonce = $nonce ? ' nonce="'.e($nonce).'"' : '';

        $loadAlpine = config('tallkit.load_alpine', true) ? '' : ' '.app('tallkit')->dataKey('load-alpine').'="false"';

        $tooltip = array_filter((array) config('tallkit.tooltip', []), fn ($value) => $value !== null && $value !== '');
        $tooltip = $tooltip ? ' '.app('tallkit')->dataKey('tooltip-defaults')."='".e(json_encode($tooltip))."'" : '';
        $timezone = ' '.app('tallkit')->dataKey('timezone').'="'.e(config('app.timezone', 'UTC')).'"';

        // tallkit.number, so the script writes numbers with the separators PHP uses (formatNumber(), formatFileSize()).
        $separators = '';

        foreach (['decimal' => config('tallkit.number.decimal_separator'), 'thousands' => config('tallkit.number.thousands_separator')] as $key => $separator) {
            $separators .= $separator === null ? '' : ' '.app('tallkit')->dataKey($key.'-separator').'="'.e((string) $separator).'"';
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
