<?php

namespace TALLKit\Tests\Feature\Console;

use Illuminate\Support\Facades\Storage;
use TALLKit\Facades\TALLKit;

beforeEach(function () {
    $this->asked = [];

    Storage::fake('public');
});

function putOld(string $path, int $daysOld): void
{
    Storage::disk('public')->put($path, 'x');
    touch(Storage::disk('public')->path($path), now()->subDays($daysOld)->subMinute()->getTimestamp());
}

function inUse(array $used): void
{
    TALLKit::resolveUploadsInUseUsing(function (array $paths, string $disk) use ($used) {
        test()->asked = [...test()->asked, [$paths, $disk]];

        return array_values(array_filter($used, fn ($path) => in_array(ltrim($path, '/'), $paths, true)));
    });
}

test('fails without the in use callback', function () {
    $this->artisan('tallkit:prune-uploads')
        ->expectsOutputToContain('Tell TALLKit which uploads are in use first')
        ->assertFailed();
});

test('fails on a disk not configured', function () {
    inUse([]);

    $this->artisan('tallkit:prune-uploads', ['--disk' => 'nope'])
        ->expectsOutputToContain('The disk [nope] is not configured.')
        ->assertFailed();
});

test('deletes old unused files', function () {
    putOld('tallkit-uploads/used.png', 2);
    putOld('tallkit-uploads/posts/unused.png', 2);
    putOld('tallkit-uploads/new.png', 0);
    putOld('other/old.png', 5);
    inUse(['/tallkit-uploads/used.png']);

    $this->artisan('tallkit:prune-uploads')
        ->expectsOutput('tallkit-uploads/posts/unused.png')
        ->doesntExpectOutput('tallkit-uploads/used.png')
        ->expectsOutputToContain('1 of 2 files deleted.')
        ->assertSuccessful();

    $disk = Storage::disk('public');
    $disk->assertMissing('tallkit-uploads/posts/unused.png');
    $disk->assertExists(['tallkit-uploads/used.png', 'tallkit-uploads/new.png', 'other/old.png']);
    $this->assertSame('public', $this->asked[0][1]);
});

test('dry run deletes nothing', function () {
    putOld('tallkit-uploads/unused.png', 2);
    inUse([]);

    $this->artisan('tallkit:prune-uploads', ['--dry-run' => true])
        ->expectsOutput('tallkit-uploads/unused.png')
        ->expectsOutputToContain('1 of 1 files would be deleted.')
        ->assertSuccessful();

    Storage::disk('public')->assertExists('tallkit-uploads/unused.png');
});

test('days option', function () {
    putOld('tallkit-uploads/a.png', 2);
    putOld('tallkit-uploads/b.png', 5);
    inUse([]);

    $this->artisan('tallkit:prune-uploads', ['--days' => 3])
        ->expectsOutputToContain('1 of 1 files deleted.')
        ->assertSuccessful();

    Storage::disk('public')->assertExists('tallkit-uploads/a.png');
    Storage::disk('public')->assertMissing('tallkit-uploads/b.png');

    foreach ([-5, 'abc', '1d', ''] as $days) {
        $this->artisan('tallkit:prune-uploads', ['--days' => $days])
            ->expectsOutputToContain('--days must be a whole number of days (0 or more).')
            ->assertFailed();
    }

    Storage::disk('public')->assertExists('tallkit-uploads/a.png');

    $this->artisan('tallkit:prune-uploads', ['--days' => 0])
        ->expectsOutputToContain('1 of 1 files deleted.')
        ->assertSuccessful();

    Storage::disk('public')->assertMissing('tallkit-uploads/a.png');
});

test('refuses to prune without an upload directory', function () {
    putOld('avatars/user1.png', 5);
    inUse([]);

    foreach (['', '/', null, '.', 'tallkit-uploads/..', '../outside'] as $directory) {
        config(['tallkit.upload.directory' => $directory]);

        $this->artisan('tallkit:prune-uploads')
            ->expectsOutputToContain('Set tallkit.upload.directory to a folder inside the disk')
            ->assertFailed();
    }

    Storage::disk('public')->assertExists('avatars/user1.png');
});

test('fails when the in use callback returns nothing', function () {
    putOld('tallkit-uploads/a.png', 5);
    TALLKit::resolveUploadsInUseUsing(function (array $paths, string $disk) {});

    $this->artisan('tallkit:prune-uploads')
        ->expectsOutputToContain('Nothing was deleted')
        ->assertFailed();

    Storage::disk('public')->assertExists('tallkit-uploads/a.png');
});

test('a callback failing on a later chunk deletes nothing', function () {
    foreach (range(1, 501) as $index) {
        putOld("tallkit-uploads/{$index}.png", 5);
    }

    $calls = 0;
    TALLKit::resolveUploadsInUseUsing(function (array $paths) use (&$calls) {
        if (++$calls === 2) {
            throw new \RuntimeException('database timeout');
        }

        return [];
    });

    $this->artisan('tallkit:prune-uploads')->expectsOutputToContain('database timeout')->assertFailed();

    $this->assertCount(501, Storage::disk('public')->files('tallkit-uploads'));
});

test('fails when a file could not be deleted', function () {
    putOld('tallkit-uploads/a.png', 5);
    inUse([]);
    $disk = Storage::disk('public');
    Storage::set('public', \Mockery::mock($disk)->makePartial()->shouldReceive('delete')->andReturn(false)->getMock());

    $this->artisan('tallkit:prune-uploads')
        ->expectsOutputToContain('Some files could not be deleted.')
        ->doesntExpectOutputToContain('files deleted')
        ->assertFailed();
});

test('fails without a false count when the disk throws on delete', function () {
    putOld('tallkit-uploads/a.png', 5);
    inUse([]);
    $disk = Storage::disk('public');
    Storage::set('public', \Mockery::mock($disk)->makePartial()->shouldReceive('delete')->andThrow(new \RuntimeException('denied'))->getMock());

    $this->artisan('tallkit:prune-uploads')
        ->expectsOutputToContain('Some files could not be deleted.')
        ->doesntExpectOutputToContain('files deleted')
        ->assertFailed();
});

test('uses the disk option', function () {
    config(['filesystems.disks.other' => ['driver' => 'local', 'root' => storage_path('other')]]);
    Storage::fake('other');
    Storage::disk('other')->put('tallkit-uploads/a.png', 'x');
    touch(Storage::disk('other')->path('tallkit-uploads/a.png'), now()->subDays(3)->getTimestamp());
    inUse([]);

    $this->artisan('tallkit:prune-uploads', ['--disk' => 'other'])
        ->expectsOutputToContain('1 of 1 files deleted.')
        ->assertSuccessful();

    Storage::disk('other')->assertMissing('tallkit-uploads/a.png');
    $this->assertSame('other', $this->asked[0][1]);
});

test('asks in chunks of 500', function () {
    foreach (range(1, 501) as $i) {
        putOld("tallkit-uploads/{$i}.txt", 2);
    }

    inUse(['tallkit-uploads/1.txt']);

    $this->artisan('tallkit:prune-uploads', ['--dry-run' => true])
        ->expectsOutputToContain('500 of 501 files would be deleted.')
        ->assertSuccessful();

    $this->assertCount(2, $this->asked);
    $this->assertCount(500, $this->asked[0][0]);
    $this->assertCount(1, $this->asked[1][0]);
});

test('reports nothing to delete', function () {
    inUse([]);

    $this->artisan('tallkit:prune-uploads')
        ->expectsOutputToContain('0 of 0 files deleted.')
        ->assertSuccessful();
});
