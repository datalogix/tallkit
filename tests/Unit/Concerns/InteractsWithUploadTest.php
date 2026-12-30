<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use TALLKit\Facades\TALLKit;
use TALLKit\Rules\Upload;

beforeEach(function () {
    Storage::fake('public');
});

function publicUrl(string $path = ''): string
{
    return Storage::disk('public')->url($path);
}

function livewireLike(string $id): object
{
    return new class($id)
    {
        public function __construct(protected string $id) {}

        public function getId(): string
        {
            return $this->id;
        }
    };
}

function withLivewireUpdateRequest(array $input): void
{
    $request = Request::create('/livewire/update', 'POST', $input);
    $request->setLaravelSession(app('session.store'));

    app()->instance('request', $request);
}

test('uploads in use callback', function () {
    $this->assertFalse(TALLKit::hasUploadsInUseResolver());

    TALLKit::resolveUploadsInUseUsing(fn (array $paths, string $disk) => ['x' => $paths[0].'@'.$disk]);

    $this->assertTrue(TALLKit::hasUploadsInUseResolver());
    $this->assertSame(['a.png@public'], TALLKit::uploadsInUseOf(['a.png'], 'public'));
});

test('uploads in use without a resolver is a logic error', function () {
    TALLKit::uploadsInUseOf(['a.png'], 'public');
})->throws(\LogicException::class, 'resolveUploadsInUseUsing');

test('upload disk and directory', function () {
    $this->assertSame('public', TALLKit::uploadDisk());
    $this->assertSame('public', TALLKit::uploadDisk(''));
    $this->assertSame('s3', TALLKit::uploadDisk('s3'));

    config(['tallkit.upload.disk' => 'local', 'tallkit.upload.directory' => '/files/']);

    $this->assertSame('local', TALLKit::uploadDisk());
    $this->assertSame('files', TALLKit::uploadDirectory());
});

test('editor upload paths', function () {
    $base = publicUrl();
    $html = '<img src="'.$base.'tallkit-uploads/a.png">'
        .'<a href=\'/storage/tallkit-uploads/b.pdf\'>b</a>'
        .'<video poster="tallkit-uploads/c.jpg"></video>'
        .'<img src="'.$base.'tallkit-uploads/a.png">'
        .'<img src="'.$base.'other/d.png">'
        .'<img src="'.$base.'tallkit-uploads/../secret.txt">'
        .'<img src="tallkit-uploads/x/./y.png">'
        .'<img src="'.$base.'tallkit-uploads/e&amp;f.png">';

    $paths = TALLKit::editorUploadPaths($html);

    $this->assertInstanceOf(Collection::class, $paths);
    $this->assertSame([
        'tallkit-uploads/a.png',
        'tallkit-uploads/b.pdf',
        'tallkit-uploads/c.jpg',
        'tallkit-uploads/e&f.png',
    ], $paths->all());

    $this->assertSame([], TALLKit::editorUploadPaths(null)->all());
});

test('editor upload paths strip query fragment and encoding', function () {
    $base = publicUrl();
    $html = '<img src="'.$base.'tallkit-uploads/a.png?v=2">'
        .'<img src="'.$base.'tallkit-uploads/b%20c.png#x">'
        .'<img src="'.$base.'tallkit-uploads/%2e%2e/secret.txt">';

    $this->assertSame(
        ['tallkit-uploads/a.png', 'tallkit-uploads/b c.png'],
        TALLKit::editorUploadPaths($html)->all(),
    );
});

test('editor upload paths from another host and srcset', function () {
    $html = '<img src="https://www.example.com/storage/tallkit-uploads/a.png">'
        .'<img src="//cdn.example.com/tallkit-uploads/b.png">'
        .'<img srcset="/storage/tallkit-uploads/c.png 1x, /storage/tallkit-uploads/d.png 2x" src="tallkit-uploads/e.png">'
        .'<img src="https://www.example.com/storage/tallkit-uploads/../secret.txt">';

    $this->assertSame(
        ['tallkit-uploads/a.png', 'tallkit-uploads/b.png', 'tallkit-uploads/c.png', 'tallkit-uploads/d.png', 'tallkit-uploads/e.png'],
        TALLKit::editorUploadPaths($html)->all(),
    );
});

test('editor upload paths with unconfigured disk', function () {
    $this->assertSame(
        ['tallkit-uploads/a.png'],
        TALLKit::editorUploadPaths('<img src="/tallkit-uploads/a.png">', 'missing')->all(),
    );
});

test('editor upload disabled', function () {
    $this->assertNull(TALLKit::editorUploadOptions(false));
});

test('editor upload link is signed for the user', function () {
    $this->actingAs((new User)->forceFill(['id' => 42]));

    parse_str(parse_url(TALLKit::editorUploadOptions()['url'], PHP_URL_QUERY), $query);
    $this->assertSame('42', $query['user']);

    parse_str(parse_url(TALLKit::editorUploadOptions(['guest' => true])['url'], PHP_URL_QUERY), $query);
    $this->assertArrayNotHasKey('user', $query);
});

test('editor upload guest limits without the keys in an old published config', function () {
    config(['tallkit.upload' => array_diff_key(config('tallkit.upload'), array_flip(['guest_types', 'guest_max_size']))]);

    $this->assertSame(['image' => 2048], TALLKit::editorUploadOptions(['guest' => true])['maxSize']);
});

test('editor upload defaults', function () {
    $upload = TALLKit::editorUploadOptions();

    $this->assertSame(['image' => 5120, 'video' => 51200], $upload['maxSize']);
    $this->assertStringStartsWith('/tallkit/upload?', $upload['url']);

    parse_str(parse_url($upload['url'], PHP_URL_QUERY), $query);

    $this->assertSame('image,video', $query['types']);
    $this->assertSame(['image' => '5120', 'video' => '51200'], $query['max_size']);
    $this->assertArrayHasKey('signature', $query);
    $this->assertArrayHasKey('expires', $query);
    $this->assertArrayNotHasKey('guest', $query);
    $this->assertArrayNotHasKey('disk', $query);
    $this->assertEqualsWithDelta(now()->addMinutes(60 * 24)->timestamp, (int) $query['expires'], 5);
});

test('editor upload with true', function () {
    $this->assertSame(['image' => 5120, 'video' => 51200], TALLKit::editorUploadOptions(true)['maxSize']);
});

test('editor upload for guest', function () {
    $upload = TALLKit::editorUploadOptions(['guest' => true, 'disk' => 'public', 'directory' => 'posts']);

    $this->assertSame(['image' => 2048], $upload['maxSize']);

    parse_str(parse_url($upload['url'], PHP_URL_QUERY), $query);

    $this->assertSame('1', $query['guest']);
    $this->assertSame('public', $query['disk']);
    $this->assertSame('posts', $query['directory']);
    $this->assertSame('image', $query['types']);
    $this->assertEqualsWithDelta(now()->addMinutes(120)->timestamp, (int) $query['expires'], 5);
});

test('editor upload accepts a single type as a string', function () {
    $this->assertSame(['image' => 5120], TALLKit::editorUploadOptions(['types' => 'image'])['maxSize']);
});

test('editor upload guest without allowed types', function () {
    $this->assertNull(TALLKit::editorUploadOptions(['guest' => true, 'types' => ['video']]));
});

test('editor upload guest types null keeps types', function () {
    config(['tallkit.upload.guest_types' => null, 'tallkit.upload.guest_max_size' => null]);

    $upload = TALLKit::editorUploadOptions(['guest' => true, 'types' => ['pdf']]);

    $this->assertSame(['pdf' => 20480], $upload['maxSize']);
});

test('editor upload max size scalar and per type', function () {
    $this->assertSame(
        ['image' => 100, 'video' => 100],
        TALLKit::editorUploadOptions(['maxSize' => 100])['maxSize'],
    );

    $this->assertSame(
        ['image' => 300, 'video' => 51200],
        TALLKit::editorUploadOptions(['maxSize' => ['image' => 300]])['maxSize'],
    );

    $this->assertSame(
        ['image' => 5120],
        TALLKit::editorUploadOptions(['types' => ['image'], 'maxSize' => 99999])['maxSize'],
    );
});

test('editor upload with given url', function () {
    $this->assertSame(
        ['url' => '/my-upload', 'maxSize' => ['image' => 5120]],
        TALLKit::editorUploadOptions(['url' => '/my-upload', 'types' => ['image'], 'disk' => 'other']),
    );
});

test('editor upload without route', function () {
    app('router')->setRoutes(new RouteCollection);

    $this->assertNull(TALLKit::editorUploadOptions());
});

test('editor upload with disallowed disk', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The disk [local] isn\'t configured, or isn\'t in tallkit.upload.allowed_disks.');

    TALLKit::editorUploadOptions(['disk' => 'local']);
});

test('editor upload with unknown type', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The upload type [foo] doesn\'t exist. Use one of: image, video');

    TALLKit::editorUploadOptions(['types' => ['foo']]);
});

test('editor upload messages', function () {
    $this->assertSame([
        'tooLarge' => 'The file may not be larger than :size.',
        'invalidType' => 'This file type is not allowed.',
        'failed' => 'The file could not be uploaded.',
        'expired' => 'The page has expired. Reload it and try again.',
        'tooManyUploads' => 'Too many uploads at once. Wait a moment and try again.',
    ], TALLKit::editorUploadMessages());
});

test('uploaded files from stored paths', function () {
    Storage::disk('public')->put('docs/report.pdf', 'pdf-content');

    $files = TALLKit::uploadedFiles(['docs/report.pdf', 'docs/missing.pdf', 123]);

    $this->assertSame([[
        'name' => 'report.pdf',
        'url' => publicUrl('docs/report.pdf'),
        'size' => 11,
        'type' => 'pdf',
        'status' => 'done',
        'progress' => 100,
        'tmpFilename' => null,
        'value' => 'docs/report.pdf',
    ]], $files->all());
});

test('uploaded files from full url and request memo', function () {
    Storage::disk('public')->put('a.png', 'x');

    $url = publicUrl('a.png');

    $first = TALLKit::uploadedFiles($url)->first();

    $this->assertSame($url, $first['value']);
    $this->assertSame('a.png', $first['name']);

    Storage::disk('public')->delete('a.png');

    $this->assertSame('a.png', TALLKit::uploadedFiles('a.png')->first()['name']);
});

test('missing local file is memoized per request', function () {
    $this->assertSame([], TALLKit::uploadedFiles('nope.png')->all());

    Storage::disk('public')->put('nope.png', 'x');

    $this->assertSame([], TALLKit::uploadedFiles('nope.png')->all());
});

test('uploaded files only stored', function () {
    Storage::disk('public')->put('avatars/a.png', 'x');
    Storage::disk('public')->put('other/b.png', 'x');
    Storage::disk('public')->put('tallkit-uploads/c.png', 'x');
    $paths = ['avatars/a.png', 'other/b.png', 'tallkit-uploads/c.png', 'avatars/../other/b.png'];

    $this->assertSame(['avatars/a.png'], TALLKit::uploadedFiles($paths, stored: 'avatars')->pluck('value')->all());
    $this->assertSame(['avatars/a.png'], TALLKit::uploadedFiles($paths, stored: '/avatars/')->pluck('value')->all());
    $this->assertSame(['tallkit-uploads/c.png'], TALLKit::uploadedFiles($paths, stored: true)->pluck('value')->all());
    $this->assertSame([publicUrl('avatars/a.png')], TALLKit::uploadedFiles(publicUrl('avatars/a.png'), stored: 'avatars')->pluck('value')->all());
});

test('upload is in directory', function () {
    $this->assertTrue(TALLKit::isUploadInDirectory('avatars/a.png', 'avatars'));
    $this->assertTrue(TALLKit::isUploadInDirectory('tallkit-uploads/a.png', true));
    $this->assertFalse(TALLKit::isUploadInDirectory('avatars-old/a.png', 'avatars'));
    $this->assertFalse(TALLKit::isUploadInDirectory('avatars/../.env', 'avatars'));
    $this->assertFalse(TALLKit::isUploadInDirectory('a.png', ''));
    $this->assertFalse(TALLKit::isUploadInDirectory('a.png', false));
});

test('uploaded files on remote disk are cached', function () {
    Storage::fake('remote');
    config(['filesystems.disks.remote.driver' => 's3']);
    Storage::disk('remote')->put('a.png', 'abc');

    $file = TALLKit::uploadedFiles('a.png', 'remote')->first();

    $this->assertSame(3, $file['size']);
    $this->assertSame(
        $file['name'],
        Cache::get(TALLKit::storageKey('upload', md5('remote|a.png')))['name'],
    );

    $this->assertSame([], TALLKit::uploadedFiles('nope.png', 'remote')->all());
    $this->assertFalse(Cache::get(TALLKit::storageKey('upload', md5('remote|nope.png'))));
});

test('uploaded files on unconfigured disk', function () {
    $this->assertSame([], TALLKit::uploadedFiles('a.png', 'missing')->all());
});

test('uploaded files from temporary uploads', function () {
    Storage::fake('tmp-for-tests');

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
    $image = 'hash1-meta'.base64_encode('photo.png').'-.png';
    $archive = 'hash2-meta'.base64_encode('files.zip').'-.zip';

    Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$image, $png);
    Storage::disk('tmp-for-tests')->put('livewire-tmp/'.$archive, 'zip-content');

    $files = TALLKit::uploadedFiles([
        new TemporaryUploadedFile($image, 'tmp-for-tests'),
        new TemporaryUploadedFile($archive, 'tmp-for-tests'),
    ]);

    $this->assertSame('photo.png', $files[0]['name']);
    $this->assertStringContainsString('preview-file', $files[0]['url']);
    $this->assertSame(strlen($png), $files[0]['size']);
    $this->assertSame('image', $files[0]['type']);
    $this->assertSame('done', $files[0]['status']);
    $this->assertSame(100, $files[0]['progress']);
    $this->assertNull($files[0]['value']);
    $this->assertSame($image, $files[0]['tmpFilename']);

    $this->assertSame('files.zip', $files[1]['name']);
    $this->assertNull($files[1]['url']);
    $this->assertSame('archive', $files[1]['type']);
});

test('upload server value without session or id', function () {
    $this->assertSame('a.png', TALLKit::uploadServerValue(new \stdClass, 'file', 'a.png'));
    $this->assertSame('a.png', TALLKit::uploadServerValue(livewireLike('c1'), 'file', 'a.png'));
});

test('upload server value trusts initial render', function () {
    withLivewireUpdateRequest([]);

    $this->assertSame(['a.png', ''], TALLKit::uploadServerValue(livewireLike('c1'), 'files', ['a.png', '']));
    $this->assertSame(
        ['c1|files' => ['a.png']],
        session(TALLKit::storageKey('upload-paths')),
    );
});

test('upload server value filters untrusted paths', function () {
    withLivewireUpdateRequest(['components' => [
        'not-an-array',
        ['snapshot' => json_encode(['memo' => ['id' => 'other'], 'data' => []])],
        [
            'snapshot' => json_encode(['memo' => ['id' => 'c1'], 'data' => ['files' => ['old.png', 'known.png']]]),
            'updates' => ['files.0' => 'sent.png', 'other' => 'x.png'],
        ],
    ]]);

    session([TALLKit::storageKey('upload-paths') => ['c1|files' => ['known.png']]]);

    $value = TALLKit::uploadServerValue(
        livewireLike('c1'),
        'files',
        ['known.png', 'old.png', 'sent.png', 'new.png', 7],
    );

    $this->assertSame(['known.png', 'new.png', 7], $value);
    $this->assertSame(['c1|files' => ['known.png', 'new.png']], session(TALLKit::storageKey('upload-paths')));
});

test('upload server value checks every entry of a repeated component', function () {
    $snapshot = json_encode(['memo' => ['id' => 'c1'], 'data' => ['file' => null]]);

    withLivewireUpdateRequest(['components' => [
        ['snapshot' => $snapshot, 'updates' => []],
        ['snapshot' => $snapshot, 'updates' => ['file' => 'secret/report.pdf']],
    ]]);

    $this->assertNull(TALLKit::uploadServerValue(livewireLike('c1'), 'file', 'secret/report.pdf'));
});

test('upload server value with scalar and traversable', function () {
    withLivewireUpdateRequest(['components' => [[
        'snapshot' => json_encode(['memo' => ['id' => 'c1'], 'data' => ['form' => ['file' => 'old.png']]]),
        'updates' => ['form' => ['file' => 'sent.png']],
    ]]]);

    $component = livewireLike('c1');

    $this->assertNull(TALLKit::uploadServerValue($component, 'form.file', 'old.png'));
    $this->assertNull(TALLKit::uploadServerValue($component, 'form.file', 'sent.png'));
    $this->assertSame('new.png', TALLKit::uploadServerValue($component, 'form.file', 'new.png'));
    $this->assertSame(5, TALLKit::uploadServerValue($component, 'form.file', 5));
    $this->assertSame(
        ['new.png'],
        TALLKit::uploadServerValue($component, 'form.file', collect(['old.png', 'new.png'])),
    );
    $this->assertSame(
        ['new.png'],
        TALLKit::uploadServerValue($component, 'form.file', new \ArrayIterator(['old.png', 'new.png'])),
    );
});

test('upload server value trusts traversable paths without snapshot', function () {
    withLivewireUpdateRequest([]);

    TALLKit::uploadServerValue(livewireLike('c1'), 'files', new \ArrayIterator(['a.png', 'b.png']));

    $this->assertSame(['c1|files' => ['a.png', 'b.png']], session(TALLKit::storageKey('upload-paths')));
});

test('upload server value keeps last fifty entries', function () {
    withLivewireUpdateRequest([]);

    session([TALLKit::storageKey('upload-paths') => collect(range(1, 60))
        ->mapWithKeys(fn ($i) => ["c{$i}|f" => []])
        ->all()]);

    TALLKit::uploadServerValue(livewireLike('c1'), 'f', 'a.png');

    $shown = session(TALLKit::storageKey('upload-paths'));

    $this->assertCount(50, $shown);
    $this->assertSame('c1|f', array_key_last($shown));
    $this->assertArrayNotHasKey('c11|f', $shown);
    $this->assertArrayHasKey('c12|f', $shown);
});

test('upload prune', function () {
    Storage::disk('public')->put('a.png', 'x');
    Storage::disk('public')->put('b.png', 'x');
    Cache::put(TALLKit::storageKey('upload', md5('public|a.png')), ['cached']);

    $removed = TALLKit::uploadPrune(['a.png', 'b.png', 'gone.png', ''], [publicUrl('b.png')]);

    $this->assertSame(['a.png'], $removed);
    Storage::disk('public')->assertMissing('a.png');
    Storage::disk('public')->assertExists('b.png');
    $this->assertNull(Cache::get(TALLKit::storageKey('upload', md5('public|a.png'))));

    $this->assertSame([], TALLKit::uploadPrune(['b.png'], ['b.png']));
});

test('upload prune with unconfigured disk', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The disk [missing] is not configured.');

    TALLKit::uploadPrune([], [], 'missing');
});

test('upload kept', function () {
    $file = UploadedFile::fake()->create('a.pdf');

    $this->assertSame(
        ['a.png', $file],
        TALLKit::uploadKept(['a.png'], ['a.png', 'forged.png', null, '', $file]),
    );
});

test('upload is stored', function () {
    $this->assertFalse(TALLKit::isUploadStored('', ['a.png']));
    $this->assertFalse(TALLKit::isUploadStored('a.png', null));
    $this->assertFalse(TALLKit::isUploadStored('a.png', []));
    $this->assertTrue(TALLKit::isUploadStored('a.png', 'a.png'));
    $this->assertTrue(TALLKit::isUploadStored(publicUrl('a.png'), ['a.png']));
    $this->assertTrue(TALLKit::isUploadStored('a.png', [publicUrl('a.png')], 'public'));
    $this->assertFalse(TALLKit::isUploadStored('b.png', ['a.png']));
});

test('upload file types merge config', function () {
    $this->assertSame(['jpg', 'jpeg', 'png', 'gif', 'webp'], TALLKit::uploadFileTypes()['image']);

    config(['tallkit.upload.file_types' => ['image' => ['HEIC', 'png'], 'model' => 'stl']]);

    $types = TALLKit::uploadFileTypes();

    $this->assertSame(['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic'], $types['image']);
    $this->assertSame(['stl'], $types['model']);
});

test('upload file type', function () {
    $this->assertSame('image', TALLKit::uploadTypeOfExtension('PNG'));
    $this->assertSame('code', TALLKit::uploadTypeOfExtension('json'));
    $this->assertSame('unknown', TALLKit::uploadTypeOfExtension('exe'));
    $this->assertSame('unknown', TALLKit::uploadTypeOfExtension(null));
});

test('uploaded file type', function () {
    $this->assertSame('unknown', TALLKit::uploadTypeOfFile(null));
    $this->assertSame('image', TALLKit::uploadTypeOfFile(UploadedFile::fake()->image('a.png')));
    $this->assertSame('video', TALLKit::uploadTypeOfFile(UploadedFile::fake()->create('a.bin', 1, 'video/mp4')));
    $this->assertSame('audio', TALLKit::uploadTypeOfFile(UploadedFile::fake()->create('a.bin', 1, 'audio/mpeg')));
    $this->assertSame('pdf', TALLKit::uploadTypeOfFile(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')));
    $this->assertSame('archive', TALLKit::uploadTypeOfFile(UploadedFile::fake()->create('a.pdf', 1, 'application/zip')));

    $invalid = new UploadedFile(__FILE__, 'clip.MOV', null, UPLOAD_ERR_NO_FILE, true);

    $this->assertSame('video', TALLKit::uploadTypeOfFile($invalid));
});

test('upload allowed extensions', function () {
    $this->assertContains('pdf', TALLKit::uploadAllowedExtensions());
    $this->assertSame(['mp4', 'mov', 'webm'], TALLKit::uploadAllowedExtensions('video'));

    config(['tallkit.upload.allowed_extensions' => []]);

    $all = TALLKit::uploadAllowedExtensions();

    $this->assertContains('md', $all);
    $this->assertNotContains('html', $all);
    $this->assertSame([], TALLKit::uploadAllowedExtensions('code'));

    config(['tallkit.upload.allowed_extensions' => ['JPG', 'Pdf']]);

    $this->assertSame(['jpg', 'pdf'], TALLKit::uploadAllowedExtensions());
    $this->assertSame(['jpg'], TALLKit::uploadAllowedExtensions('image'));
});

test('upload max size', function () {
    $this->assertSame(5120, TALLKit::uploadMaxSize('image'));
    $this->assertSame(20480, TALLKit::uploadMaxSize('pdf'));
    $this->assertSame(20480, TALLKit::uploadMaxSize());
    $this->assertSame(100, TALLKit::uploadMaxSize('image', 100));
    $this->assertSame(5120, TALLKit::uploadMaxSize('image', 99999));
    $this->assertSame(5120, TALLKit::uploadMaxSize('image', 0));

    config(['tallkit.upload.max_size' => 1000]);
    $this->assertSame(1000, TALLKit::uploadMaxSize('video'));

    config(['tallkit.upload.max_size' => ['image' => 10]]);
    $this->assertSame(20480, TALLKit::uploadMaxSize('pdf'));
});

test('upload hint text', function () {
    $this->assertSame(
        'Up to 3 files · max 5 KB each · Images',
        TALLKit::uploadHintText('image/*', 5, 3),
    );

    $this->assertSame(
        'Max 5 MB · Images',
        TALLKit::uploadHintText('image/*', null, null, false),
    );

    $this->assertSame(
        'PNG up to 5 MB, videos up to 50 MB, audio, PDF, BIN, X-UNKNOWN up to 20 MB',
        TALLKit::uploadHintText('.png, video/*, audio/*, application/pdf, application/octet-stream, foo/x-unknown, junk', null, null),
    );

    $this->assertSame('Images up to 5 MB, videos up to 50 MB', TALLKit::uploadHintText('image/*, video/*', null, null));
    $this->assertSame('Images up to 5 MB, PDF up to 20 MB', TALLKit::uploadHintText('image/*, .pdf', null, null, false));
    $this->assertSame('Max 5 MB each · Images, Videos', TALLKit::uploadHintText('image/*, video/*', 5120, null));

    $this->assertSame('Max 20 MB each · PDF', TALLKit::uploadHintText('text/*, .pdf', null, null));
    $this->assertSame('Max 1 KB each', TALLKit::uploadHintText(null, 1, null));
    $this->assertSame('Max 500 KB', TALLKit::uploadHintText(null, 500, null, false));
    $this->assertSame('Max 1,000 KB', TALLKit::uploadHintText(null, 1000, null, false));
    $this->assertSame('Max 1.5 MB', TALLKit::uploadHintText(null, 1536, null, false));
    $this->assertSame('Max 1.9 MB', TALLKit::uploadHintText(null, 2000, null, false));
    $this->assertSame('Images up to 5 MB, videos up to 50 MB, other files up to 20 MB', TALLKit::uploadHintText(null, null, null));
    $this->assertSame(
        'Up to 3 files · images up to 5 MB, other files up to 9.7 MB',
        TALLKit::uploadHintText(null, 10000, 3),
    );

    config(['tallkit.upload.allowed_extensions' => ['jpg', 'mp4']]);
    $this->assertSame('Images up to 5 MB, videos up to 50 MB', TALLKit::uploadHintText(null, null, null));

    config([
        'tallkit.upload.allowed_extensions' => ['jpg', 'pdf', 'docx'],
        'tallkit.upload.max_size' => ['image' => 100, 'pdf' => 100, 'default' => 2048],
    ]);
    $this->assertSame('Images, PDF up to 100 KB, other files up to 2 MB', TALLKit::uploadHintText(null, null, null));

    app()->setLocale('pt_BR');
    $this->assertSame('Imagens, PDF até 100 KB, outros arquivos até 2 MB', TALLKit::uploadHintText(null, null, null));
    $this->assertSame('Imagens até 100 KB, vídeos até 2 MB', TALLKit::uploadHintText('image/*, video/*', null, null));
    app()->setLocale('en');
    config(['tallkit.upload.allowed_extensions' => null]);

    config(['tallkit.upload.max_size' => 3 * 1024 * 1024]);

    $this->assertSame('Max 20 MB', TALLKit::uploadHintText(null, 20480, null, false));
    $this->assertSame('Max 2 GB', TALLKit::uploadHintText(null, 2 * 1024 * 1024, null, false));
});
test('upload hint sizes follow the locale and floor the limit', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('Máx. 1,5 MB', TALLKit::uploadHintText(null, 1536, null, false));
    $this->assertSame('Máx. 1,9 MB', TALLKit::uploadHintText(null, 2047, null, false));
    $this->assertSame('Máx. 1.000 KB', TALLKit::uploadHintText(null, 1000, null, false));
    $this->assertSame('Máx. 2 MB', TALLKit::uploadHintText(null, 2048, null, false));
});


test('upload disk allowed', function () {
    $this->assertTrue(TALLKit::isUploadDiskAllowed('public'));
    $this->assertFalse(TALLKit::isUploadDiskAllowed('local'));

    config(['tallkit.upload.allowed_disks' => ['public', 'local', 'missing']]);

    $this->assertTrue(TALLKit::isUploadDiskAllowed('local'));
    $this->assertFalse(TALLKit::isUploadDiskAllowed('missing'));
});

test('upload rules single', function () {
    $rules = TALLKit::uploadRules('photo', 'image', 100, original: ['a.png'], disk: 'public');

    $this->assertSame(['photo'], array_keys($rules));
    $this->assertCount(1, $rules['photo']);
    $this->assertInstanceOf(Upload::class, $rules['photo'][0]);

    $rule = (fn () => [$this->rules, $this->original, $this->disk, $this->type, $this->maxSize])->call($rules['photo'][0]);

    $this->assertSame([['file', 'mimes:jpg,jpeg,png,gif,webp'], ['a.png'], 'public', 'image', 100], $rule);
});

test('upload rules multiple', function () {
    $rules = TALLKit::uploadRules('docs', multiple: true, maxFiles: 5);

    $this->assertSame(['array', 'max:5'], $rules['docs']);
    $this->assertInstanceOf(Upload::class, $rules['docs.*'][0]);

    $this->assertSame(['array'], TALLKit::uploadRules('docs', multiple: true)['docs']);
});

test('upload rules with unknown type', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The upload type [foo] doesn\'t exist.');

    TALLKit::uploadRules('file', 'foo');
});

test('upload rules without allowed extensions', function () {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('No extension of the upload type [code] is in tallkit.upload.allowed_extensions.');

    TALLKit::uploadRules('file', 'code');
});

test('file icon by the name extension', function () {
    $this->assertSame('ph:file-pdf', TALLKit::fileIcon('report.PDF'));
    $this->assertSame('ph:file-image', TALLKit::fileIcon('photos/logo.svg'));
    $this->assertSame('ph:file-archive', TALLKit::fileIcon('backup.tar'));
    $this->assertSame('ph:file', TALLKit::fileIcon('setup.exe'));
    $this->assertSame('ph:file', TALLKit::fileIcon(null));

    config(['tallkit.upload.file_types' => ['design' => ['fig']]]);

    $this->assertSame('ph:file', TALLKit::fileIcon('mockup.fig'));
});

test('file icon types are the kinds with an icon of their own', function () {
    config(['tallkit.upload.file_types' => ['design' => ['fig']]]);

    $this->assertSame(['image', 'video', 'audio', 'pdf', 'doc', 'xls', 'ppt', 'archive', 'text', 'csv', 'code'], TALLKit::fileIconTypes());
});

test('file type by the kind, the mime type or the name extension', function () {
    $this->assertSame('pdf', TALLKit::fileType('report.PDF'));
    $this->assertSame('xls', TALLKit::fileType('Budget', 'XLS'));
    $this->assertSame('pdf', TALLKit::fileType('Invoice', 'application/pdf'));
    $this->assertSame('image', TALLKit::fileType(null, 'image/png'));
    $this->assertSame('video', TALLKit::fileType('clip', 'video/mp4'));
    $this->assertSame('doc', TALLKit::fileType('letter.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
    $this->assertSame('unknown', TALLKit::fileType('setup.exe'));
    $this->assertSame('ph:file-xls', TALLKit::fileTypeIcon('xls'));
    $this->assertSame('ph:file', TALLKit::fileTypeIcon('unknown'));
});

test('the extension types are built once per request and follow the config', function () {
    $this->assertSame('unknown', TALLKit::uploadTypeOfExtension('stl'));
    $types = TALLKit::state('upload-types')['types'];

    TALLKit::uploadTypeOfExtension('png');
    $this->assertSame($types, TALLKit::state('upload-types')['types']);

    config(['tallkit.upload.file_types' => ['model' => ['stl']]]);

    $this->assertSame('model', TALLKit::uploadTypeOfExtension('stl'));
});
