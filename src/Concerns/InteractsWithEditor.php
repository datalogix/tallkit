<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

trait InteractsWithEditor
{
    /**
     * The paths in the upload directory that an editor's HTML points to (src, href, poster and every srcset candidate),
     * relative to $disk (tallkit.upload.disk by default), each once: for a tallkit:prune-uploads callback. An absolute
     * URL on another host still counts, so an old APP_URL or www. doesn't get its file pruned.
     */
    public function editorUploadPaths(?string $html, ?string $disk = null): Collection
    {
        $disk = $this->uploadDisk($disk);

        try {
            $basePath = (string) parse_url(Storage::disk($disk)->url(''), PHP_URL_PATH);
        } catch (\Throwable) {
            $basePath = '';
        }

        preg_match_all('/\b(src|href|poster|srcset)\s*=\s*(["\'])(.*?)\2/i', (string) $html, $matches, PREG_SET_ORDER);

        return collect($matches)
            ->flatMap(fn ($match) => strtolower($match[1]) === 'srcset'
                ? array_map(fn ($candidate) => Str::before(trim($candidate), ' '), explode(',', $match[3]))
                : [$match[3]])
            ->map(fn ($url) => html_entity_decode($url, ENT_QUOTES | ENT_HTML5))
            ->map(fn ($url) => rawurldecode(Str::before(Str::before($url, '#'), '?')))
            ->map(fn ($url) => $this->uploadPath($url, $disk))
            // An absolute URL on another host (www, an old APP_URL) is still the file: missing it would prune it.
            ->map(fn ($path) => parse_url($path, PHP_URL_HOST) ? (string) parse_url($path, PHP_URL_PATH) : $path)
            ->map(fn ($path) => ltrim($path, '/'))
            ->map(fn ($path) => ($base = ltrim($basePath, '/')) !== '' && str_starts_with($path, $base) ? substr($path, strlen($base)) : $path)
            ->map(fn ($path) => ltrim($path, '/'))
            ->filter(fn ($path) => $this->isUploadInDirectory($path, true, $disk))
            ->unique()
            ->values();
    }

    protected function editorUploadUrl(
        ?string $disk = null,
        ?string $directory = null,
        bool $guest = false,
        ?array $types = null,
        array|int|null $maxSize = null,
    ): ?string {
        if (! Route::has('tallkit.upload')) {
            return null;
        }

        if (filled($disk) && ! $this->isUploadDiskAllowed($disk)) {
            throw new \InvalidArgumentException("The disk [{$disk}] isn't configured, or isn't in tallkit.upload.allowed_disks.");
        }

        return rtrim(request()->getBaseUrl(), '/').URL::temporarySignedRoute(
            'tallkit.upload',
            now()->addMinutes((int) ($guest
                ? config('tallkit.upload.guest_url_ttl', 60 * 2)
                : config('tallkit.upload.url_ttl', 60 * 24))),
            array_filter([
                'disk' => $disk,
                'directory' => $directory,
                'guest' => $guest ? 1 : null,
                'user' => $guest ? null : auth(config('tallkit.upload.guard'))->id(),
                'types' => $types ? implode(',', $this->ensureUploadTypes($types)) : null,
                'max_size' => is_array($maxSize)
                    ? (array_filter(array_map(intval(...), $maxSize)) ?: null)
                    : ($maxSize ? (int) $maxSize : null),
            ], fn ($value) => $value !== null && $value !== ''),
            absolute: false,
        );
    }

    /**
     * Internal: what an editor's script needs to upload images and videos, from its `upload` prop: a signed URL to the
     * tallkit.upload route (or the given url) and the max size by type, the guest limits applied with guest. Null for
     * upload=false, with no type left, or when the route isn't registered.
     */
    public function editorUploadOptions(array|bool|null $upload = null): ?array
    {
        if ($upload === false) {
            return null;
        }

        $upload = is_array($upload) ? $upload : [];

        $guest = (bool) ($upload['guest'] ?? false);
        $types = (array) ($upload['types'] ?? ['image', 'video']);

        if ($guest && ($guestTypes = config('tallkit.upload.guest_types', ['image'])) !== null) {
            $types = array_values(array_intersect($types, (array) $guestTypes));
        }

        if ($types === []) {
            return null;
        }

        $upload['maxSize'] = collect($types)
            ->mapWithKeys(fn ($type) => [$type => $this->uploadMaxSize($type, collect([
                is_array($upload['maxSize'] ?? null) ? ($upload['maxSize'][$type] ?? null) : ($upload['maxSize'] ?? null),
                $guest ? config('tallkit.upload.guest_max_size', 2048) : null,
            ])->filter()->min())])
            ->all();

        $upload['url'] ??= $this->editorUploadUrl(
            disk: $upload['disk'] ?? null,
            directory: $upload['directory'] ?? null,
            guest: $guest,
            types: $types,
            maxSize: $upload['maxSize'],
        );

        return filled($upload['url'] ?? null) ? Arr::only($upload, ['url', 'maxSize']) : null;
    }

    /**
     * Internal: the upload errors an editor's script shows, translated.
     */
    public function editorUploadMessages(): array
    {
        return [
            'tooLarge' => __('The file may not be larger than :size.'),
            'invalidType' => __('This file type is not allowed.'),
            'failed' => __('The file could not be uploaded.'),
        ];
    }

    /**
     * Internal: the UI texts of an editor library ("quill" or "editorjs") in its own i18n shape, translated now; empty
     * for another editor.
     */
    public function editorTranslations(string $editor): array
    {
        $translate = fn (array $keys) => collect($keys)->mapWithKeys(fn ($text, $key) => [$key => __($text)])->all();

        return match ($editor) {
            'quill' => [
                'buttons' => $translate([
                    'bold' => 'Bold', 'italic' => 'Italic', 'underline' => 'Underline', 'strike' => 'Strikethrough',
                    'header' => 'Heading', 'color' => 'Text color', 'background' => 'Highlight color', 'size' => 'Size',
                    'script:sub' => 'Subscript', 'script:super' => 'Superscript', 'align' => 'Align',
                    'indent:-1' => 'Decrease indent', 'indent:+1' => 'Increase indent', 'direction:rtl' => 'Text direction',
                    'link' => 'Link', 'list:ordered' => 'Numbered list', 'list:bullet' => 'Bullet list', 'list:check' => 'Checklist',
                    'image' => 'Image', 'video' => 'Video', 'blockquote' => 'Quote', 'code-block' => 'Code block',
                    'clean' => 'Clear formatting',
                ]),
                'texts' => $translate([
                    'normal' => 'Normal', 'heading1' => 'Heading 1', 'heading2' => 'Heading 2', 'heading3' => 'Heading 3',
                    'heading4' => 'Heading 4', 'heading5' => 'Heading 5', 'heading6' => 'Heading 6',
                    'small' => 'Small', 'large' => 'Large', 'huge' => 'Huge',
                    'visit' => 'Visit URL:', 'edit' => 'Edit', 'remove' => 'Remove', 'save' => 'Save',
                    'enterLink' => 'Enter link:', 'enterVideo' => 'Enter video:', 'enterFormula' => 'Enter formula:',
                ]),
            ],
            'editorjs' => [
                'ui' => [
                    'blockTunes' => ['toggler' => $translate(['Click to tune' => 'Click to tune', 'or drag to move' => 'or drag to move'])],
                    'inlineToolbar' => ['converter' => $translate(['Convert to' => 'Convert to'])],
                    'toolbar' => ['toolbox' => $translate(['Add' => 'Add'])],
                    'popover' => $translate(['Filter' => 'Filter', 'Nothing found' => 'Nothing found', 'Convert to' => 'Convert to']),
                ],
                'toolNames' => $translate([
                    'Text' => 'Text', 'Heading' => 'Heading', 'List' => 'List', 'Warning' => 'Warning', 'Checklist' => 'Checklist',
                    'Unordered List' => 'Unordered List', 'Ordered List' => 'Ordered List',
                    'Quote' => 'Quote', 'Code' => 'Code', 'Delimiter' => 'Delimiter', 'Raw HTML' => 'Raw HTML', 'Table' => 'Table',
                    'Link' => 'Link', 'Marker' => 'Marker', 'Bold' => 'Bold', 'Italic' => 'Italic', 'InlineCode' => 'Inline code',
                    'Underline' => 'Underline', 'Image' => 'Image', 'Embed' => 'Embed',
                ]),
                'tools' => [
                    'warning' => $translate(['Title' => 'Title', 'Message' => 'Message']),
                    'link' => $translate(['Add a link' => 'Add a link']),
                    'list' => $translate(['Ordered' => 'Ordered', 'Unordered' => 'Unordered', 'Checklist' => 'Checklist']),
                ],
                'blockTunes' => [
                    'delete' => $translate(['Delete' => 'Delete', 'Click to delete' => 'Click to delete']),
                    'moveUp' => $translate(['Move up' => 'Move up']),
                    'moveDown' => $translate(['Move down' => 'Move down']),
                ],
            ],
            default => [],
        };
    }
}
