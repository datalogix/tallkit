<?php

namespace TALLKit\Tests\Feature\Http;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Mockery;

beforeEach(function () {
    Storage::fake('public');
});

function uploadUrl(array $params = ['guest' => 1]): string
{
    return URL::temporarySignedRoute('tallkit.upload', now()->addHour(), $params, absolute: false);
}

function image(string $name = 'photo.png', int $kilobytes = 10): UploadedFile
{
    return UploadedFile::fake()->image($name)->size($kilobytes);
}

function realFile(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'tk');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, null, true);
}

test('stores a guest upload', function () {
    $response = $this->postJson(uploadUrl(), ['file' => image()])->assertOk();

    $path = $response->json('path');

    $this->assertStringStartsWith('tallkit-uploads/', $path);
    $this->assertStringEndsWith('.png', $path);
    $this->assertSame('public', $response->json('disk'));
    $this->assertSame(Storage::disk('public')->url($path), $response->json('url'));
    Storage::disk('public')->assertExists($path);
});

test('stores an authenticated upload', function () {
    $this->actingAs(new User);

    $this->postJson(uploadUrl([]), ['file' => image()])->assertOk()->assertJsonPath('disk', 'public');
});

test('uses the configured guard', function () {
    config(['tallkit.upload.guard' => 'other', 'auth.guards.other' => ['driver' => 'session', 'provider' => 'users']]);

    $this->actingAs(new User);
    $this->postJson(uploadUrl([]), ['file' => image()])->assertUnauthorized();

    $this->actingAs(new User, 'other');
    $this->postJson(uploadUrl([]), ['file' => image()])->assertOk();
});

test('refuses an invalid signature', function () {
    $this->postJson('/tallkit/upload?guest=1', ['file' => image()])
        ->assertForbidden()
        ->assertJsonPath('message', 'The upload link is invalid or has expired. Reload the page and try again.');

    $this->postJson(uploadUrl().'&directory=other', ['file' => image()])->assertForbidden();
});

test('refuses an expired link', function () {
    $url = uploadUrl();

    $this->travel(2)->hours();

    $this->postJson($url, ['file' => image()])->assertForbidden();
});

test('refuses guests without a guest link', function () {
    $this->postJson(uploadUrl([]), ['file' => image()])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('refuses several files', function () {
    $this->postJson(uploadUrl(), ['file' => [image('a.png'), image('b.png')]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => 'The file field must be a file.']);
});

test('refuses several files with the translated attribute', function () {
    trans('validation.file');
    app('translator')->addLines(['validation.attributes.file' => 'upload'], 'en');

    $this->postJson(uploadUrl(), ['file' => [image()]])
        ->assertJsonValidationErrors(['file' => 'The upload field must be a file.']);
});

test('refuses a disk not allowed', function () {
    config(['filesystems.disks.other' => ['driver' => 'local', 'root' => storage_path('other')]]);
    Storage::fake('other');

    $this->postJson(uploadUrl(['guest' => 1, 'disk' => 'other']), ['file' => image()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['disk' => 'The selected disk is invalid.']);
});

test('stores on an allowed disk', function () {
    config(['filesystems.disks.other' => ['driver' => 'local', 'root' => storage_path('other'), 'url' => 'http://localhost/other']]);
    Storage::fake('other');
    config(['tallkit.upload.allowed_disks' => ['public', 'other']]);

    $path = $this->postJson(uploadUrl(['guest' => 1, 'disk' => 'other']), ['file' => image()])
        ->assertOk()
        ->assertJsonPath('disk', 'other')
        ->json('path');

    Storage::disk('other')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
});

test('requires a file', function () {
    $this->postJson(uploadUrl(), [])->assertJsonValidationErrors('file');
});

test('refuses extensions not allowed', function () {
    $this->postJson(uploadUrl(), ['file' => UploadedFile::fake()->create('page.html', 1, 'text/html')])
        ->assertJsonValidationErrors('file');
});

test('refuses when no extension is allowed', function () {
    config(['tallkit.upload.allowed_extensions' => ['pdf']]);

    $this->postJson(uploadUrl(['guest' => 1, 'types' => 'image']), ['file' => image()])
        ->assertJsonValidationErrors('file');
});

test('limits extensions to the signed types', function () {
    $this->actingAs(new User);
    $pdf = UploadedFile::fake()->create('doc.pdf', 5, 'application/pdf');

    $this->postJson(uploadUrl(['types' => 'image,video']), ['file' => $pdf])
        ->assertJsonValidationErrors('file');

    $this->postJson(uploadUrl(['types' => 'image,video']), ['file' => image()])
        ->assertOk();

    $this->postJson(uploadUrl(['types' => 'pdf']), ['file' => $pdf])
        ->assertOk();
});

test('limits the size by the kind ceiling', function () {
    $this->actingAs(new User);

    $this->postJson(uploadUrl([]), ['file' => image(kilobytes: 5121)])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl([]), ['file' => image(kilobytes: 5120)])->assertOk();
});

test('limits the size by the signed max size', function () {
    $this->postJson(uploadUrl(['guest' => 1, 'max_size' => 100]), ['file' => image(kilobytes: 101)])
        ->assertJsonValidationErrors('file');

    $this->postJson(uploadUrl(['guest' => 1, 'max_size' => 100]), ['file' => image(kilobytes: 100)])
        ->assertOk();
});

test('limits the size by the signed max size of the kind', function () {
    $this->actingAs(new User);
    $url = uploadUrl(['max_size' => ['image' => 50, 'video' => 1000]]);

    $this->postJson($url, ['file' => image(kilobytes: 51)])->assertJsonValidationErrors('file');
    $this->postJson($url, ['file' => image(kilobytes: 50)])->assertOk();

    // A kind the map doesn't name gets its smallest size.
    $this->postJson($url, ['file' => UploadedFile::fake()->create('doc.pdf', 51, 'application/pdf')])->assertJsonValidationErrors('file');
    $this->postJson($url, ['file' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf')])->assertOk();
});

test('a guest link keeps the guest types and size from the config', function () {
    config(['tallkit.upload.guest_types' => ['image'], 'tallkit.upload.guest_max_size' => 20]);
    $pdf = UploadedFile::fake()->create('doc.pdf', 5, 'application/pdf');

    $this->postJson(uploadUrl(['guest' => 1, 'types' => 'pdf']), ['file' => $pdf])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl(['guest' => 1]), ['file' => image(kilobytes: 21)])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl(['guest' => 1]), ['file' => image(kilobytes: 20)])->assertOk();
});

test('a guest link keeps the guest limits without the keys in an old published config', function () {
    config(['tallkit.upload' => array_diff_key(config('tallkit.upload'), array_flip(['guest_types', 'guest_max_size']))]);
    $pdf = UploadedFile::fake()->create('doc.pdf', 3000, 'application/pdf');

    $this->postJson(uploadUrl(['guest' => 1]), ['file' => $pdf])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl(['guest' => 1]), ['file' => image(kilobytes: 2049)])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl(['guest' => 1]), ['file' => image(kilobytes: 2048)])->assertOk();
});

test('a guest link without guest limits takes any allowed type', function () {
    config(['tallkit.upload.guest_types' => null, 'tallkit.upload.guest_max_size' => null]);
    $pdf = UploadedFile::fake()->create('doc.pdf', 3000, 'application/pdf');

    $this->postJson(uploadUrl(['guest' => 1]), ['file' => $pdf])->assertOk();
});

test('the body may only ask for a smaller size', function () {
    $url = uploadUrl(['guest' => 1, 'max_size' => 100]);

    $this->postJson($url, ['file' => image(kilobytes: 60), 'max_size' => 50])->assertJsonValidationErrors('file');
    $this->postJson($url, ['file' => image(kilobytes: 150), 'max_size' => 1000])->assertJsonValidationErrors('file');
    $this->postJson($url, ['file' => image(kilobytes: 90), 'max_size' => 'abc'])->assertOk();

    $this->postJson(uploadUrl(), ['file' => image(kilobytes: 60), 'max_size' => 50])->assertJsonValidationErrors('file');
});

test('stores in a sanitized sub directory', function () {
    $path = $this->postJson(uploadUrl(['guest' => 1, 'directory' => '../posts\\./images//']), ['file' => image()])
        ->assertOk()
        ->json('path');

    $this->assertMatchesRegularExpression('#^tallkit-uploads/posts/images/[^/]+\.png$#', $path);
});

test('stores without a base directory', function () {
    config(['tallkit.upload.directory' => '/']);

    $this->assertMatchesRegularExpression('#^[^/]+\.png$#', $this->postJson(uploadUrl(), ['file' => image()])->json('path'));

    $this->assertMatchesRegularExpression(
        '#^posts/[^/]+\.png$#',
        $this->postJson(uploadUrl(['guest' => 1, 'directory' => 'posts']), ['file' => image()])->json('path'),
    );
});

test('reports a disk that throws', function () {
    Exceptions::fake();
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('putFileAs')->andThrow(new \RuntimeException('Disk down'));
    Storage::set('public', $disk);

    $this->postJson(uploadUrl(), ['file' => image()])
        ->assertStatus(500)
        ->assertJsonPath('message', 'The file could not be saved.');

    Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'Disk down');
});

test('reports a disk that does not save', function () {
    Exceptions::fake();
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('putFileAs')->andReturn(false);
    Storage::set('public', $disk);

    $this->postJson(uploadUrl(), ['file' => image()])
        ->assertStatus(500)
        ->assertJsonPath('message', 'The file could not be saved.');

    Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'TALLKit: an upload could not be saved on the [public] disk, in [tallkit-uploads].');
});

test('deletes the file when the disk has no url', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('putFileAs')->andReturn('tallkit-uploads/a.png');
    $disk->shouldReceive('url')->with('tallkit-uploads/a.png')->andThrow(new \RuntimeException('No URLs'));
    $disk->shouldReceive('delete')->once()->with('tallkit-uploads/a.png')->andReturn(true);
    Storage::set('public', $disk);

    Exceptions::fake();

    $this->postJson(uploadUrl(), ['file' => image()])
        ->assertStatus(500)
        ->assertJsonPath('message', 'The file was uploaded to a disk with no public address.');

    Exceptions::assertReported(fn (\RuntimeException $e) => $e->getPrevious()?->getMessage() === 'No URLs');
});

test('deletes the file when the url is blank', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('putFileAs')->andReturn('tallkit-uploads/a.png');
    $disk->shouldReceive('url')->andReturn('');
    $disk->shouldReceive('delete')->once()->with('tallkit-uploads/a.png')->andReturn(true);
    Storage::set('public', $disk);

    Exceptions::fake();

    $this->postJson(uploadUrl(), ['file' => image()])->assertStatus(500);

    Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'TALLKit: the [public] disk has no public URL for uploads.');
});

test('refuses a local disk without url before storing', function () {
    Exceptions::fake();
    config(['filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('private')], 'tallkit.upload.allowed_disks' => ['private']]);
    Storage::fake('private');

    $this->postJson(uploadUrl(['guest' => 1, 'disk' => 'private']), ['file' => image()])
        ->assertStatus(500)
        ->assertJsonPath('message', 'The file could not be saved.');

    $this->assertSame([], Storage::disk('private')->allFiles());
    Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'TALLKit: the [private] disk has no public URL for uploads.');
});

test('the body cannot lift the limit with a negative or zero size', function () {
    $url = uploadUrl(['guest' => 1, 'max_size' => 100]);

    $this->postJson($url, ['file' => image(kilobytes: 150), 'max_size' => -1])->assertJsonValidationErrors('file');
    $this->postJson($url, ['file' => image(kilobytes: 150), 'max_size' => 0])->assertJsonValidationErrors('file');
});

test('a user link works only for that user', function () {
    $owner = (new User)->forceFill(['id' => 42]);
    $other = (new User)->forceFill(['id' => 7]);
    $url = uploadUrl(['user' => 42]);

    $this->actingAs($other);
    $this->postJson($url, ['file' => image()])
        ->assertForbidden()
        ->assertJsonPath('message', 'This action is unauthorized.');

    $this->actingAs($owner);
    $this->postJson($url, ['file' => image()])->assertOk();
});

test('the type comes from the content not the name', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

    $this->postJson(uploadUrl(), ['file' => realFile('x.png', $svg)])->assertJsonValidationErrors('file');
    $this->postJson(uploadUrl(), ['file' => realFile('x.png', '<?php echo 1;')])->assertJsonValidationErrors('file');

    $jpeg = UploadedFile::fake()->image('a.jpg')->getContent();
    $path = $this->postJson(uploadUrl(), ['file' => realFile('photo.png', $jpeg)])->assertOk()->json('path');

    $this->assertStringEndsWith('.jpg', $path);
});

test('reports a failed php upload', function () {
    $file = new UploadedFile(tempnam(sys_get_temp_dir(), 'tk'), 'a.png', null, UPLOAD_ERR_INI_SIZE, true);

    $this->postJson(uploadUrl(), ['file' => $file])->assertJsonValidationErrors('file');
});

test('stores an absolute directory under the base', function () {
    foreach (['/etc/x', 'C:\\x'] as $directory) {
        $path = $this->postJson(uploadUrl(['guest' => 1, 'directory' => $directory]), ['file' => image()])->assertOk()->json('path');

        $this->assertStringStartsWith('tallkit-uploads/', $path);
        $this->assertStringNotContainsString('..', $path);
    }
});
