<?php

namespace TALLKit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use TALLKit\Facades\TALLKit;

class UploadController extends Controller
{
    /**
     * Stores a file sent by the editors to POST /tallkit/upload and answers its url, path and disk. Only for a signed
     * link, of the user it was signed for (or a guest link); the size and kinds are the signed ones, which the body can
     * only narrow, and the guest limits apply again.
     */
    public function store(Request $request)
    {
        if (! $request->hasValidRelativeSignature()) {
            abort(403, __('The upload link is invalid or has expired. Reload the page and try again.'));
        }

        if (! $this->isUploadAllowed($request)) {
            // Logged in but not the user the link was signed for: forbidden, not unauthenticated.
            auth(config('tallkit.upload.guard'))->check()
                ? abort(403, __('This action is unauthorized.'))
                : abort(401, __('Unauthenticated.'));
        }

        $params = $request->query();
        $disk = TALLKit::uploadDisk($params['disk'] ?? null);

        if (! TALLKit::isUploadDiskAllowed($disk)) {
            throw ValidationException::withMessages([
                'disk' => __('The selected disk is invalid.'),
            ]);
        }

        // Before validating the file: a local disk without "url" still answers /storage/…, which serves nothing.
        if (config("filesystems.disks.{$disk}.driver") === 'local' && blank(config("filesystems.disks.{$disk}.url"))) {
            report(new \RuntimeException("TALLKit: the [{$disk}] disk has no public URL for uploads."));

            abort(500, __('The file could not be saved.'));
        }

        $types = array_filter(explode(',', (string) ($params['types'] ?? '')));
        // Several files (an array) are refused by the "file" rule below.
        $type = TALLKit::uploadTypeOfFile(($file = $request->file('file')) instanceof UploadedFile ? $file : null);

        $signedMax = $params['max_size'] ?? null;
        // A kind the map doesn't name gets its smallest size: the content may not be the kind the app signed for.
        $signedMax = (int) (is_array($signedMax) ? ($signedMax[$type] ?? ($signedMax ? min(array_map(intval(...), $signedMax)) : 0)) : $signedMax);

        // The body may only ask for a smaller size: the query's is the signed one.
        $asked = $request->request->get('max_size');
        // Guest limits checked again: a link the app signed itself, or signed before a config change, may allow more.
        $guest = (bool) $request->query('guest');
        $limits = array_filter([
            $signedMax,
            is_numeric($asked) ? (int) $asked : 0,
            $guest ? (int) config('tallkit.upload.guest_max_size', 2048) : 0,
        ], fn ($size) => $size > 0);
        $maxSize = TALLKit::uploadMaxSize($type, $limits ? min($limits) : null);

        $extensions = $types
            ? collect($types)->flatMap(fn ($kind) => TALLKit::uploadAllowedExtensions($kind))->unique()->all()
            : TALLKit::uploadAllowedExtensions();

        if ($guest && ($guestTypes = config('tallkit.upload.guest_types', ['image'])) !== null) {
            $extensions = array_intersect($extensions, collect($guestTypes)->flatMap(fn ($kind) => TALLKit::uploadAllowedExtensions($kind))->all());
        }

        $request->validate([
            'file' => ['required', 'file', "max:{$maxSize}", 'mimes:'.implode(',', $extensions ?: ['none'])],
        ]);

        $directory = $this->resolveDirectory($params['directory'] ?? null);

        try {
            $path = $request->file('file')->store($directory, $disk);
        } catch (\Throwable $e) {
            report($e);

            abort(500, __('The file could not be saved.'));
        }

        if ($path === false) {
            report(new \RuntimeException("TALLKit: an upload could not be saved on the [{$disk}] disk, in [{$directory}]."));

            abort(500, __('The file could not be saved.'));
        }

        try {
            $url = Storage::disk($disk)->url($path);
        } catch (\Throwable $e) {
            $url = null;
        }

        if (blank($url)) {
            Storage::disk($disk)->delete($path);

            report(new \RuntimeException("TALLKit: the [{$disk}] disk has no public URL for uploads.", previous: $e ?? null));

            abort(500, __('The file was uploaded to a disk with no public address.'));
        }

        return response()->json([
            'url' => $url,
            'path' => $path,
            'disk' => $disk,
        ]);
    }

    protected function isUploadAllowed(Request $request): bool
    {
        if ($request->query('guest')) {
            return true;
        }

        $auth = auth(config('tallkit.upload.guard'));

        return $auth->check() && (string) $auth->id() === (string) $request->query('user');
    }

    protected function resolveDirectory(?string $directory): string
    {
        $base = TALLKit::uploadDirectory();

        $segments = array_filter(
            explode('/', str_replace('\\', '/', (string) $directory)),
            fn ($segment) => $segment !== '' && $segment !== '.' && $segment !== '..',
        );

        return implode('/', array_filter([$base, ...$segments], fn ($segment) => $segment !== ''));
    }
}
