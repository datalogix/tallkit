<?php

namespace TALLKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use League\Flysystem\WhitespacePathNormalizer;
use TALLKit\Facades\TALLKit;

class PruneUploadsCommand extends Command
{
    protected $signature = 'tallkit:prune-uploads
        {--days=1 : Only files older than this many days (a newer one may be in a form not saved yet)}
        {--disk= : The disk to look in (default: tallkit.upload.disk)}
        {--dry-run : Only list the files that would be deleted}';

    protected $description = 'Delete the files sent to the upload route (the editors\' images and videos) that nothing uses anymore';

    /**
     * Deletes the uploads in tallkit.upload.directory older than --days that the app's resolveUploadsInUseUsing()
     * callback doesn't report as used; refuses to run without that callback.
     */
    public function handle(): int
    {
        $disk = TALLKit::uploadDisk($this->option('disk'));

        if (! array_key_exists($disk, config('filesystems.disks', []))) {
            $this->components->error("The disk [{$disk}] is not configured.");

            return self::FAILURE;
        }

        if (! TALLKit::hasUploadsInUseResolver()) {
            $this->components->error('Tell TALLKit which uploads are in use first, in a service provider: TALLKit::resolveUploadsInUseUsing(fn (array $paths, string $disk) => /* the ones your content uses */)');

            return self::FAILURE;
        }

        if (! ctype_digit((string) $this->option('days'))) {
            $this->components->error('--days must be a whole number of days (0 or more).');

            return self::FAILURE;
        }

        $directory = TALLKit::uploadDirectory();

        // As the disk reads it: "." or "a/.." is the disk's root, and a path above it throws.
        if (rescue(fn () => (new WhitespacePathNormalizer)->normalizePath($directory), '', false) === '') {
            $this->components->error('Set tallkit.upload.directory to a folder inside the disk: otherwise the whole disk would be pruned.');

            return self::FAILURE;
        }

        $before = now()->subDays((int) $this->option('days'))->getTimestamp();
        $storage = Storage::disk($disk);

        // Listed and checked before any delete: a failing listing or callback deletes nothing.
        try {
            $candidates = LazyCollection::make(fn () => yield from $storage->getDriver()->listContents($directory, true))
                ->filter(fn ($item) => $item->isFile())
                ->filter(fn ($file) => ($file->lastModified() ?? $storage->lastModified($file->path())) < $before)
                ->map(fn ($file) => $file->path())
                ->values()
                ->collect();

            $unused = $candidates->chunk(500)->flatMap(fn ($paths) => $paths->values()->diff(
                array_map(fn ($path) => ltrim($path, '/'), TALLKit::uploadsInUseOf($paths->values()->all(), $disk)),
            ))->values();
        } catch (\Throwable $e) {
            $this->components->error('Nothing was deleted: '.$e->getMessage());

            return self::FAILURE;
        }

        $failed = false;

        foreach ($unused as $path) {
            $this->line($path);
        }

        if (! $this->option('dry-run')) {
            foreach ($unused->chunk(500) as $paths) {
                if (! rescue(fn () => $storage->delete($paths->values()->all()), false, false)) {
                    $failed = true;
                }
            }
        }

        if ($failed) {
            $this->components->error('Some files could not be deleted.');

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            '%d of %d files %s.',
            $unused->count(),
            $candidates->count(),
            $this->option('dry-run') ? 'would be deleted' : 'deleted',
        ));

        return self::SUCCESS;
    }
}
