<?php

namespace TALLKit\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File as FileRule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportFormObjects\Form;
use Symfony\Component\Mime\MimeTypes;
use TALLKit\Rules\Upload;

trait InteractsWithUpload
{
    protected ?\Closure $uploadsInUse = null;

    /**
     * Tells tallkit:prune-uploads which uploaded files are still used, in a service provider: the callback gets a chunk
     * of candidate paths and the disk, and returns the paths in use. The command refuses to run without one. Kept on
     * the singleton, so set it at boot (Octane keeps it across requests).
     */
    public function resolveUploadsInUseUsing(callable $callback): void
    {
        $this->uploadsInUse = $callback(...);
    }

    /**
     * Internal: whether resolveUploadsInUseUsing() was called, for tallkit:prune-uploads.
     */
    public function hasUploadsInUseResolver(): bool
    {
        return $this->uploadsInUse !== null;
    }

    /**
     * Internal: the paths the resolveUploadsInUseUsing() callback says are in use; throws when it returns something
     * that is not iterable (a forgotten return), which would delete everything.
     */
    public function uploadsInUseOf(array $paths, string $disk): array
    {
        $used = ($this->uploadsInUse)($paths, $disk);

        // A callback that forgot to return would say nothing is in use, and the prune would delete everything.
        if (! is_iterable($used)) {
            throw new \UnexpectedValueException('The uploads in use callback must return the paths in use, got '.get_debug_type($used).'.');
        }

        return collect($used)->values()->all();
    }

    /**
     * Internal: $disk when filled, else tallkit.upload.disk (public by default).
     */
    public function uploadDisk(?string $disk = null): string
    {
        return filled($disk) ? $disk : (string) config('tallkit.upload.disk', 'public');
    }

    /**
     * Internal: tallkit.upload.directory without slashes at its ends, where the editors' files are stored
     * (tallkit-uploads by default).
     */
    public function uploadDirectory(): string
    {
        return trim((string) config('tallkit.upload.directory', 'tallkit-uploads'), '/');
    }

    /**
     * Internal: the files tk:upload lists from its value: a Livewire temporary file by its preview URL, a stored path
     * by its disk's URL and size (looked up once per request, cached for 5 minutes on a remote disk). With $stored (a
     * directory, or true for uploadDirectory()), only paths inside it; missing files and other values are left out.
     */
    public function uploadedFiles($value, ?string $disk = null, string|bool $stored = false): Collection
    {
        $disk = $this->uploadDisk($disk);

        return Collection::wrap($value)->map(function ($file) use ($disk, $stored) {
            if ($file instanceof TemporaryUploadedFile) {
                return [
                    'name' => $file->getClientOriginalName(),
                    'url' => $this->temporaryUploadUrl($file),
                    'size' => $file->getSize(),
                    'type' => $this->uploadTypeOfExtension($file->getClientOriginalExtension()),
                    'status' => 'done',
                    'progress' => 100,
                    'value' => null,
                    'tmpFilename' => $file->getFilename(),
                ];
            }

            if (is_string($file) && ($stored === false || $this->isUploadInDirectory($file, $stored, $disk))) {
                return $this->resolveStoredFile($file, $disk);
            }

            return null;
        })->filter()->values();
    }

    /**
     * Internal: a tk:upload's bound Livewire value without the paths the browser wrote into it: a path is kept only
     * when the server showed it before (remembered in the session per component and field) or the component set it in
     * this request. The browser can send any path, and only these are looked up on the disk.
     */
    public function uploadServerValue(object $component, string $field, mixed $value): mixed
    {
        $strings = fn ($items) => collect($items)->flatten()->filter(fn ($item) => is_string($item) && $item !== '');

        if (! method_exists($component, 'getId') || ! request()->hasSession()) {
            return $value;
        }

        $key = $component->getId().'|'.$field;
        $shown = request()->session()->get($this->storageKey('upload-paths'), []);
        // Every entry of the component: a payload can repeat it, one entry with the update and one without.
        $entries = $this->livewireRequestEntries()->filter(fn ($entry) => ($entry['snapshot']['memo']['id'] ?? null) === $component->getId());

        if ($entries->isEmpty()) {
            $trusted = $strings(is_iterable($value) ? $value : [$value]);
        } else {
            $before = $strings($entries->map(fn ($entry) => $entry['snapshot']['data'] ?? []));
            $sent = $strings($entries->flatMap(fn ($entry) => collect($entry['updates'] ?? [])
                ->filter(fn ($update, $name) => $name === $field
                    || str_starts_with((string) $name, $field.'.')
                    || str_starts_with($field, $name.'.'))
                ->values()));
            $known = collect($shown[$key] ?? []);

            $trusted = $strings(is_iterable($value) ? $value : [$value])->filter(fn ($path) => $known->contains($path)
                || (! $before->contains($path) && ! $sent->contains($path)));

            $value = is_iterable($value)
                ? collect($value)->reject(fn ($file) => is_string($file) && $file !== '' && ! $trusted->contains($file))->values()->all()
                : (is_string($value) && $value !== '' && ! $trusted->contains($value) ? null : $value);
        }

        unset($shown[$key]);
        $shown[$key] = $trusted->unique()->values()->all();
        request()->session()->put($this->storageKey('upload-paths'), array_slice($shown, -50, preserve_keys: true));

        return $value;
    }

    protected function livewireRequestEntries(): Collection
    {
        $uploads = $this->state('uploads');

        return $uploads['livewire-entries'] ??= collect(request()->input('components', []))
            ->map(fn ($entry) => is_array($entry) && is_string($entry['snapshot'] ?? null)
                ? [...$entry, 'snapshot' => json_decode($entry['snapshot'], true)]
                : null)
            ->filter();
    }

    protected function resolveStoredFile(string $file, string $disk): ?array
    {
        $path = $this->uploadPath($file, $disk);
        $key = $this->uploadCacheKey($disk, $path);
        $request = $this->state('uploads');

        if (! isset($request[$key])) {
            $local = config("filesystems.disks.{$disk}.driver") === 'local';

            try {
                $request[$key] = $local
                    ? ($this->describeStoredFile($path, $disk) ?? false)
                    : Cache::remember($key, 60 * 5, fn () => $this->describeStoredFile($path, $disk) ?? false);
            } catch (\Throwable) {
                $request[$key] = false;
            }
        }

        $described = $request[$key];

        return $described ? [...$described, 'value' => $file] : null;
    }

    protected function describeStoredFile(string $path, string $disk): ?array
    {
        if (! Storage::disk($disk)->exists($path)) {
            return null;
        }

        return [
            'name' => File::basename($path),
            'url' => Storage::disk($disk)->url($path),
            'size' => Storage::disk($disk)->size($path),
            'type' => $this->uploadTypeOfExtension(File::extension($path)),
            'status' => 'done',
            'progress' => 100,
            'tmpFilename' => null,
        ];
    }

    protected function uploadCacheKey(string $disk, string $path): string
    {
        return $this->storageKey('upload', md5($disk.'|'.$path));
    }

    protected function uploadPath(string $value, string $disk): string
    {
        try {
            $base = Storage::disk($disk)->url('');

            return $base !== '' && Str::startsWith($value, $base) ? Str::after($value, $base) : $value;
        } catch (\Throwable) {
            return $value;
        }
    }

    /**
     * Deletes from the disk the stored paths in $original that $current no longer has (strings only, new uploads
     * ignored) and returns them. Throws for a disk that is not configured. Also a Livewire macro: $this->uploadPrune().
     */
    public function uploadPrune($original, $current, ?string $disk = null): array
    {
        $disk = $this->uploadDisk($disk);

        if (! array_key_exists($disk, config('filesystems.disks', []))) {
            throw new \InvalidArgumentException("The disk [{$disk}] is not configured.");
        }

        $removed = $this->uploadStoredPaths($original, $disk)->diff($this->uploadStoredPaths($current, $disk))->unique()
            ->filter(fn ($path) => Storage::disk($disk)->exists($path))
            ->values()
            ->all();

        if ($removed !== []) {
            Storage::disk($disk)->delete($removed);

            foreach ($removed as $path) {
                Cache::forget($this->uploadCacheKey($disk, $path));
            }
        }

        return $removed;
    }

    /**
     * The files of $current to keep: the new uploads (anything but a string) and the paths that were in $original, so a
     * path the browser wrote is dropped; empty values left out. Also a Livewire macro: $this->uploadKept().
     */
    public function uploadKept($original, $current, ?string $disk = null): array
    {
        $disk = $this->uploadDisk($disk);

        return Collection::wrap($current)
            ->filter(fn ($file) => $file !== null && $file !== '')
            ->filter(fn ($file) => ! is_string($file) || $this->isUploadStored($file, $original, $disk))
            ->values()
            ->all();
    }

    /**
     * Internal: whether $value (a path, or the disk's URL of it) is one of the stored paths in $stored; false for an
     * empty value or nothing stored.
     */
    public function isUploadStored(string $value, $stored, ?string $disk = null): bool
    {
        if ($value === '' || blank($stored)) {
            return false;
        }

        $disk = $this->uploadDisk($disk);

        return $this->uploadStoredPaths($stored, $disk)->contains($this->uploadPath($value, $disk));
    }

    /**
     * Internal: whether $value (a path, or the disk's URL of it) is inside $directory (true for uploadDirectory()),
     * without . or .. segments that would step out of it. False for any other $directory.
     */
    public function isUploadInDirectory(string $value, mixed $directory, ?string $disk = null): bool
    {
        if (! is_string($directory) && $directory !== true) {
            return false;
        }

        $directory = trim($directory === true ? $this->uploadDirectory() : (string) $directory, '/');
        $path = ltrim($this->uploadPath($value, $this->uploadDisk($disk)), '/');

        return $directory !== ''
            && str_starts_with($path, $directory.'/')
            && ! preg_match('#(^|[/\\\\])\.\.?([/\\\\]|$)#', $path);
    }

    protected function uploadStoredPaths($value, string $disk): Collection
    {
        return Collection::wrap($value)
            ->filter(fn ($file) => is_string($file) && $file !== '')
            ->map(fn ($file) => $this->uploadPath($file, $disk))
            ->values();
    }

    protected function temporaryUploadUrl(TemporaryUploadedFile $file): ?string
    {
        try {
            return $file->temporaryUrl();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function ensureUploadTypes(array $types): array
    {
        $known = $this->uploadFileTypes();

        foreach ($types as $type) {
            if (! array_key_exists($type, $known)) {
                throw new \InvalidArgumentException("The upload type [{$type}] doesn't exist. Use one of: ".implode(', ', array_keys($known)).'.');
            }
        }

        return array_values($types);
    }

    /**
     * Internal: the upload's kinds of file and their extensions, with tallkit.upload.file_types merged in (a new kind,
     * or more extensions for a known one).
     *
     * @return array<string, list<string>>
     */
    public function uploadFileTypes(): array
    {
        $types = [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'video' => ['mp4', 'mov', 'webm'],
            'audio' => ['mp3', 'wav'],
            'pdf' => ['pdf'],
            'doc' => ['doc', 'docx'],
            'xls' => ['xls', 'xlsx'],
            'ppt' => ['ppt', 'pptx'],
            'archive' => ['zip', 'rar', '7z'],
            'text' => ['txt', 'md'],
            'csv' => ['csv'],
            'code' => ['json', 'js', 'ts', 'html', 'css'],
        ];

        foreach ((array) config('tallkit.upload.file_types', []) as $type => $extensions) {
            $types[$type] = array_values(array_unique([...($types[$type] ?? []), ...array_map(strtolower(...), (array) $extensions)]));
        }

        return $types;
    }

    /**
     * The icon of a file by its name's extension: ph:file-pdf, ph:file-image..., ph:file for a kind it doesn't know.
     * The kinds are the upload's (tallkit.upload.file_types included), plus some only shown, never let in by the
     * upload: an .svg can carry a script.
     */
    public function fileIcon(?string $filename): string
    {
        return $this->fileTypeIcon($this->fileType($filename));
    }

    /**
     * The kind of a file, as fileIcon() reads it: image, pdf, doc... or "unknown". $type is a kind already (returned as
     * is) or a MIME type (image/png, application/pdf), read before the name's extension.
     */
    public function fileType(?string $filename, ?string $type = null): string
    {
        $type = Str::lower(trim((string) $type));

        if ($type !== '' && ! str_contains($type, '/')) {
            return $type;
        }

        $byMime = match (true) {
            $type === 'application/pdf' => 'pdf',
            in_array(Str::before($type, '/'), ['image', 'video', 'audio'], true) => Str::before($type, '/'),
            default => null,
        };

        $extension = Str::lower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        $shownOnly = [
            'svg' => 'image', 'bmp' => 'image', 'avi' => 'video', 'mkv' => 'video', 'ogg' => 'audio', 'flac' => 'audio',
            'odt' => 'doc', 'ods' => 'xls', 'odp' => 'ppt', 'tar' => 'archive', 'gz' => 'archive',
        ];

        return $byMime ?? $this->uploadExtensionTypes()[$extension] ?? $shownOnly[$extension] ?? 'unknown';
    }

    /**
     * The icon of a kind of file (fileType()): a kind of the app's own (tallkit.upload.file_types) has no icon of its
     * own, so it gets the plain file's.
     */
    public function fileTypeIcon(?string $type): string
    {
        return in_array($type, $this->fileIconTypes(), true) ? "ph:file-{$type}" : 'ph:file';
    }

    /**
     * The kinds of file with an icon of their own, ph:file-<kind>: the others get ph:file.
     *
     * @return list<string>
     */
    public function fileIconTypes(): array
    {
        return ['image', 'video', 'audio', 'pdf', 'doc', 'xls', 'ppt', 'archive', 'text', 'csv', 'code'];
    }

    /**
     * Internal: the upload kind of an extension (image, pdf...), case-insensitive; "unknown" for one no kind lists.
     */
    public function uploadTypeOfExtension(?string $extension): string
    {
        return $this->uploadExtensionTypes()[Str::lower((string) $extension)] ?? 'unknown';
    }

    protected function uploadExtensionTypes(): array
    {
        $types = [];

        foreach ($this->uploadFileTypes() as $type => $extensions) {
            foreach ($extensions as $extension) {
                $types[$extension] ??= $type;
            }
        }

        return $types;
    }

    /**
     * Internal: the upload kind of a file from its content (as the mimes rule reads it), not its name, so renaming a
     * file can't pick a kind with a larger limit; by the client's extension for a failed upload, "unknown" for null.
     */
    public function uploadTypeOfFile(?UploadedFile $file): string
    {
        if (! $file) {
            return 'unknown';
        }

        if (! $file->isValid()) {
            return $this->uploadTypeOfExtension($file->getClientOriginalExtension());
        }

        $category = match (Str::before((string) $file->getMimeType(), '/')) {
            'image' => 'image',
            'video' => 'video',
            'audio' => 'audio',
            default => null,
        };

        // From the content, like the "mimes" rule: by renaming the file,
        // the client could pick the type with the largest limit.
        return $category ?? $this->uploadTypeOfExtension($file->guessExtension());
    }

    /**
     * Internal: tallkit.upload.allowed_extensions (empty means every kind but code, never "any"), only those of $type
     * when given.
     *
     * @return list<string>
     */
    public function uploadAllowedExtensions(?string $type = null): array
    {
        // Empty means the default: "none" would refuse everything and "any" would let an .html in.
        $extensions = array_map(strtolower(...), (array) config('tallkit.upload.allowed_extensions'))
            ?: collect($this->uploadFileTypes())->except('code')->flatten()->all();
        $types = $this->uploadExtensionTypes();

        return $type
            ? array_values(array_filter($extensions, fn ($extension) => ($types[$extension] ?? 'unknown') === $type))
            : array_values($extensions);
    }

    /**
     * Internal: the size limit in KB of a kind, from tallkit.upload.max_size (one number, or a map by kind with a
     * default); a $requested size only lowers it.
     */
    public function uploadMaxSize(?string $type = null, ?int $requested = null): int
    {
        $sizes = config('tallkit.upload.max_size', 20480);

        $ceiling = (int) (is_array($sizes)
            ? ($sizes[$type] ?? $sizes['default'] ?? 20480)
            : $sizes);

        return $requested > 0 ? min($requested, $ceiling) : $ceiling;
    }

    /**
     * The limits the rules of the current Livewire component or of its Form object (#[Validate] included)
     * give the field: the max of its own rule (of field.* with multiple) is the size in KB, and with
     * multiple the max of the field's array rule is the number of files.
     *
     * @return array{maxSize: ?int, maxFiles: ?int}
     */
    public function uploadRuleLimits(?string $field, bool $multiple = false): array
    {
        $component = $field && $this->inLivewire() ? $this->livewireComponent() : null;
        $rules = $component?->getRules() ?? [];
        $prefix = Str::before((string) $field, '.');
        $form = $component && $prefix !== $field ? data_get($component, $prefix) : null;

        // A Form object keeps its own rules (rules() and #[Validate]), named without the property.
        if ($form instanceof Form) {
            foreach ($form->getRules() as $key => $rule) {
                $rules[$prefix.'.'.$key] ??= $rule;
            }
        }

        return [
            'maxSize' => $this->uploadRuleMax($this->uploadFieldRule($rules, $multiple ? $field.'.*' : (string) $field)),
            'maxFiles' => $multiple ? $this->uploadRuleMax($this->uploadFieldRule($rules, (string) $field)) : null,
        ];
    }

    /**
     * The rule of a field, or of its wildcard key when the field is an item of an array
     * (documents.0 reads documents.*, items.0.photo reads items.*.photo), as Livewire matches them.
     *
     * @param  array<string, mixed>  $rules
     */
    protected function uploadFieldRule(array $rules, string $field): mixed
    {
        return $rules[$field] ?? $rules[preg_replace('/\.\d+(?=\.|$)/', '.*', $field)] ?? null;
    }

    protected function uploadRuleMax(mixed $rules): ?int
    {
        foreach (is_string($rules) ? explode('|', $rules) : (array) $rules as $rule) {
            // File keeps its limit (already in KB) to itself.
            $max = match (true) {
                $rule instanceof FileRule => (new \ReflectionProperty(FileRule::class, 'maximumFileSize'))->getValue($rule),
                is_string($rule) && preg_match('/^\s*max:\s*(\d+)\s*$/', $rule, $match) === 1 => $match[1],
                default => null,
            };

            if ((int) $max > 0) {
                return (int) $max;
            }
        }

        return null;
    }

    /**
     * Internal: tk:upload's hint, translated: the number of files, the size limit (one, or one per kind when they
     * differ) and the accepted types, "Up to 3 files · max 5 MB each · PNG, JPG". Null when there is nothing to say.
     */
    public function uploadHintText(?string $accept, ?int $maxSize, ?int $maxFiles, bool $multiple = true): ?string
    {
        $accepted = $this->uploadAcceptKinds($accept);
        $types = $this->uploadExtensionTypes();
        $kinds = $accepted
            ? array_keys($accepted)
            : collect($this->uploadAllowedExtensions())->map(fn ($extension) => $types[$extension] ?? 'unknown')->unique()->values()->all();
        $sizes = collect($kinds)->mapWithKeys(fn ($kind) => [$kind => $this->uploadMaxSize($kind, $maxSize ?: null)]);
        $single = $sizes->unique()->count() === 1;

        $hint = collect([
            $maxFiles ? trans_choice('Up to :count file|Up to :count files', $maxFiles, ['count' => $maxFiles]) : null,
            $single
                ? __($multiple ? 'max :size each' : 'max :size', ['size' => $this->formatUploadSize($sizes->first())])
                : $this->uploadHintSizes($sizes, $this->uploadMaxSize(null, $maxSize ?: null), $accepted ? $this->uploadAcceptKinds($accept, true) : null),
            // With a size per group, the groups already name every accepted type.
            $accepted && $single ? collect($accepted)->flatten()->unique()->implode(', ') : null,
        ])->filter()->implode(' · ');

        // "max :size" is written for the middle of the line; when it comes first, it starts the sentence.
        return $hint !== '' ? Str::ucfirst($hint) : null;
    }

    /**
     * "images up to 5 MB, videos up to 50 MB, other files up to 20 MB": the types of each size, in the order
     * accepted. Without accept, the kinds at the default size are the "other files", told last.
     */
    protected function uploadHintSizes(Collection $sizes, int $default, ?array $accepted): string
    {
        $names = ['image' => __('images'), 'video' => __('videos'), 'audio' => __('audio')];
        $groups = [];

        foreach ($sizes as $kind => $size) {
            if ($accepted) {
                $labels = $accepted[$kind];
            } elseif ($size === $default) {
                continue;
            } else {
                $labels = isset($names[$kind])
                    ? [$names[$kind]]
                    : array_map(strtoupper(...), $this->uploadAllowedExtensions($kind));
            }

            $groups[$size] = [...($groups[$size] ?? []), ...$labels];
        }

        $text = collect($groups)->map(fn ($labels, $size) => __(':types up to :size', [
            'types' => collect($labels)->unique()->implode(', '),
            'size' => $this->formatUploadSize($size),
        ]));

        if (! $accepted && $sizes->contains($default)) {
            $text->push(__('other files up to :size', ['size' => $this->formatUploadSize($default)]));
        }

        return $text->implode(', ');
    }

    // Number::fileSize() needs ext-intl, which the package doesn't require.
    protected function formatUploadSize(int $kilobytes): string
    {
        $units = ['KB', 'MB', 'GB', 'TB'];
        $size = $kilobytes;

        for ($i = 0; $size / 1024 >= 1 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }

        // Floored, so the hint never states more than the limit; one decimal below 10 keeps 1536 KB as 1.5 MB.
        return ($size < 10 ? floor($size * 10) / 10 : floor($size)).' '.$units[$i];
    }

    // $inSentence: "images" rather than "Images", for the middle of the hint.
    protected function uploadAcceptKinds(?string $accept, bool $inSentence = false): array
    {
        $kinds = [];

        foreach (array_filter(array_map(trim(...), explode(',', (string) $accept))) as $rule) {
            if (str_starts_with($rule, '.')) {
                $extension = strtolower(substr($rule, 1));
                $kinds[$this->uploadTypeOfExtension($extension)][] = strtoupper($extension);
            } elseif (in_array($rule, ['image/*', 'video/*', 'audio/*'], true)) {
                $kind = Str::before($rule, '/');
                $kinds[$kind][] = match ($kind) {
                    'image' => __($inSentence ? 'images' : 'Images'),
                    'video' => __($inSentence ? 'videos' : 'Videos'),
                    default => __($inSentence ? 'audio' : 'Audio'),
                };
            } elseif (str_contains($rule, '/') && ! str_ends_with($rule, '/*')) {
                $extension = MimeTypes::getDefault()->getExtensions(strtolower($rule))[0] ?? null;
                $kinds[$extension ? $this->uploadTypeOfExtension($extension) : 'unknown'][] = strtoupper($extension ?? Str::after($rule, '/'));
            }
        }

        return $kinds;
    }

    /**
     * Internal: whether the upload route may store on $disk: one of tallkit.upload.allowed_disks (only the upload disk
     * when unset) that is configured.
     */
    public function isUploadDiskAllowed(string $disk): bool
    {
        $allowed = config('tallkit.upload.allowed_disks') ?? [$this->uploadDisk()];

        return in_array($disk, $allowed, true) && array_key_exists($disk, config('filesystems.disks', []));
    }

    /**
     * The validation rules of an upload field: the allowed extensions of $type, its size limit (lowered by $maxSize),
     * and with $multiple an array of at most $maxFiles. A path in $original (the stored files) passes as it is. Throws
     * for an unknown type or one with no allowed extension.
     *
     * @return array<string, array<int, mixed>>
     */
    public function uploadRules(
        string $field,
        ?string $type = null,
        ?int $maxSize = null,
        ?int $maxFiles = null,
        bool $multiple = false,
        mixed $original = null,
        ?string $disk = null,
    ): array {
        if ($type !== null) {
            $this->ensureUploadTypes([$type]);
        }

        $extensions = $this->uploadAllowedExtensions($type);

        // Without an extension there would be no "mimes" rule and any file (a .php) would pass.
        if ($extensions === []) {
            throw new \InvalidArgumentException("No extension of the upload type [{$type}] is in tallkit.upload.allowed_extensions.");
        }

        $fileRules = [new Upload([
            'file',
            'mimes:'.implode(',', $extensions),
        ], $original, $disk, $type, $maxSize)];

        if (! $multiple) {
            return [$field => $fileRules];
        }

        return [
            $field => array_filter(['array', $maxFiles ? "max:{$maxFiles}" : null]),
            "{$field}.*" => $fileRules,
        ];
    }
}
