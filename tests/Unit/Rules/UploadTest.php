<?php

namespace TALLKit\Tests\Unit\Rules;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use TALLKit\Rules\Upload;

beforeEach(function () {
    Storage::fake('public');
});

function rule(mixed $original = null, ?string $type = null, ?int $maxSize = null, ?string $disk = null): Upload
{
    return new Upload(['file', 'mimes:jpg,png,pdf'], $original, $disk, $type, $maxSize);
}

function errors(array $data, array $rules, array $messages = [], array $attributes = []): array
{
    return Validator::make($data, $rules, $messages, $attributes)->errors()->toArray();
}

test('passes a valid uploaded file', function () {
    $this->assertSame([], errors(['photo' => UploadedFile::fake()->image('a.png')], ['photo' => [rule()]]));
});

test('fails with the inner rules message', function () {
    $file = UploadedFile::fake()->create('a.txt', 1, 'text/plain');

    $this->assertSame(
        ['photo' => ['The photo field must be a file of type: jpg, png, pdf.']],
        errors(['photo' => $file], ['photo' => [rule()]]),
    );
});

test('limits the size by the detected kind', function () {
    $this->assertSame(
        ['photo' => ['The photo field must not be greater than 5120 kilobytes.']],
        errors(['photo' => UploadedFile::fake()->image('a.png')->size(5121)], ['photo' => [rule()]]),
    );

    $this->assertSame([], errors(['doc' => UploadedFile::fake()->create('a.pdf', 6000, 'application/pdf')], ['doc' => [rule()]]));
});

test('limits the size by the given type and max size', function () {
    $pdf = UploadedFile::fake()->create('a.pdf', 6000, 'application/pdf');

    $this->assertArrayHasKey('doc', errors(['doc' => $pdf], ['doc' => [rule(type: 'image')]]));

    $this->assertSame(
        ['doc' => ['The doc field must not be greater than 100 kilobytes.']],
        errors(['doc' => UploadedFile::fake()->create('b.pdf', 101, 'application/pdf')], ['doc' => [rule(maxSize: 100)]]),
    );
});

test('fails a value that is not a file', function () {
    foreach ([123, ['a']] as $value) {
        $this->assertSame(
            ['photo' => ['The photo field must be a file.']],
            errors(['photo' => $value], ['photo' => [rule()]]),
        );
    }
});

test('passes a path that is already stored', function () {
    Storage::disk('public')->put('tallkit-uploads/a.png', 'x');

    $this->assertSame([], errors(['photo' => 'tallkit-uploads/a.png'], ['photo' => [rule('tallkit-uploads/a.png')]]));
    $this->assertSame([], errors(['photo' => 'tallkit-uploads/a.png'], ['photo' => [rule(['tallkit-uploads/a.png'], disk: 'public')]]));
});

test('fails a path that is not stored', function () {
    $this->assertSame(
        ['photo' => ['The photo field must be a file.']],
        errors(['photo' => '../../.env'], ['photo' => [rule('tallkit-uploads/a.png')]]),
    );

    $this->assertSame(
        ['photo' => ['The photo field must be a file.']],
        errors(['photo' => 'tallkit-uploads/a.png'], ['photo' => [rule()]]),
    );
});

test('names array items by their field', function () {
    $data = ['photos' => ['x'], 'post' => ['cover_images' => [1]], 'form' => ['coverImages' => [1]]];
    $rules = ['photos.*' => [rule()], 'post.cover_images.*' => [rule()], 'form.coverImages.*' => [rule()]];

    $this->assertSame([
        'photos.0' => ['The photos field must be a file.'],
        'post.cover_images.0' => ['The cover images field must be a file.'],
        'form.coverImages.0' => ['The cover images field must be a file.'],
    ], errors($data, $rules));
});

test('names array items of uploaded files by their field', function () {
    $file = UploadedFile::fake()->create('a.txt', 1, 'text/plain');

    $this->assertSame(
        ['photos.0' => ['The photos field must be a file of type: jpg, png, pdf.']],
        errors(['photos' => [$file]], ['photos.*' => [rule()]]),
    );
});

test('uses custom attribute names', function () {
    $this->assertSame(
        ['photos.0' => ['The gallery picture field must be a file.']],
        errors(['photos' => ['x']], ['photos.*' => [rule()]], attributes: ['photos.*' => 'gallery picture']),
    );

    $this->assertSame(
        ['user_photo' => ['The avatar field must be a file.']],
        errors(['user_photo' => 1], ['user_photo' => [rule()]], attributes: ['user_photo' => 'avatar']),
    );

    $this->assertSame(
        ['userPhoto' => ['The user photo field must be a file.']],
        errors(['userPhoto' => 1], ['userPhoto' => [rule()]]),
    );
});

test('uses the custom messages of the validator', function () {
    $file = UploadedFile::fake()->image('a.png')->size(6000);

    $this->assertSame(
        ['photo' => ['Too big: photo.']],
        errors(['photo' => $file], ['photo' => [rule()]], ['photo.max' => 'Too big: :attribute.']),
    );
});

test('works without a validator', function () {
    $messages = [];

    rule()->validate('post.photos.0', 'x', function ($message) use (&$messages) {
        $messages[] = $message;
    });

    rule()->validate('photo', '', function ($message) use (&$messages) {
        $messages[] = $message;
    });

    rule()->validate('photo', UploadedFile::fake()->image('a.png'), function ($message) use (&$messages) {
        $messages[] = $message;
    });

    $this->assertSame(['The photos field must be a file.', 'The photo field must be a file.'], $messages);
});

test('limits the size by the content not the client extension', function () {
    config(['tallkit.upload.max_size' => ['default' => 100, 'pdf' => 5000]]);

    $zip = UploadedFile::fake()->create('a.pdf', 3000, 'application/zip');

    $this->assertSame(
        ['doc' => ['The doc field must not be greater than 100 kilobytes.']],
        errors(['doc' => $zip], ['doc' => [new Upload(['file', 'mimes:pdf,zip'])]]),
    );
});

test('uses the custom messages for a value that is not a file', function () {
    foreach (['x', 5] as $value) {
        $this->assertSame(
            ['photo' => ['Send a file.']],
            errors(['photo' => $value], ['photo' => [rule()]], ['photo.file' => 'Send a file.']),
        );
    }
});

test('translates the field name of array items', function () {
    // Loads the group first: addLines() alone would stand for the whole file.
    __('validation.file');
    app('translator')->addLines(['validation.attributes.photos' => 'fotos'], 'en');

    $this->assertSame(
        ['photos.0' => ['The fotos field must be a file.']],
        errors(['photos' => ['x']], ['photos.*' => [rule()]]),
    );
});

test('uses the custom messages for an empty value', function () {
    $this->assertSame(
        ['photo' => ['Send a file.']],
        errors(['photo' => null], ['photo' => [rule()]], ['photo.file' => 'Send a file.']),
    );

    $this->assertSame(
        ['photos.0' => ['Send each file.']],
        errors(['photos' => [null]], ['photos.*' => [rule()]], ['photos.*.file' => 'Send each file.']),
    );
});

test('an empty value passes when nullable', function () {
    $this->assertSame([], errors(['photo' => null], ['photo' => ['nullable', rule()]]));
});

test('uses the name given to the nested parent', function () {
    $this->assertSame(
        ['post.cover_images.0' => ['The capas field must be a file.']],
        errors(['post' => ['cover_images' => ['x']]], ['post.cover_images.*' => [rule()]], attributes: ['post.cover_images' => 'capas']),
    );

    __('validation.file');
    app('translator')->addLines(['validation.attributes.post.cover_images' => 'imagens'], 'en');

    $this->assertSame(
        ['post.cover_images.0' => ['The imagens field must be a file.']],
        errors(['post' => ['cover_images' => ['x']]], ['post.cover_images.*' => [rule()]]),
    );
});

test('passes an original path sent as the disk url', function () {
    $this->assertSame([], errors(['photo' => Storage::disk('public')->url('a.png')], ['photo' => [rule(['a.png'], disk: 'public')]]));
    $this->assertNotSame([], errors(['photo' => 'https://other.test/storage/a.png'], ['photo' => [rule(['a.png'], disk: 'public')]]));
});

test('array items mix original forged and uploaded files', function () {
    $data = ['photos' => ['tallkit-uploads/a.png', 'tallkit-uploads/forged.png', UploadedFile::fake()->image('b.png')]];

    $this->assertSame(
        ['photos.1' => ['The photos field must be a file.']],
        errors($data, ['photos.*' => [rule(['tallkit-uploads/a.png'], disk: 'public')]]),
    );
});

test('a failed php upload says it failed', function () {
    $file = new UploadedFile(tempnam(sys_get_temp_dir(), 'tk'), 'a.png', null, UPLOAD_ERR_INI_SIZE, true);

    $this->assertSame(['photo' => ['The photo failed to upload.']], errors(['photo' => $file], ['photo' => [rule()]]));
});

test('refuses a boolean original', function () {
    $this->expectException(\InvalidArgumentException::class);

    rule(true);
});

test('needs a mimes rule', function () {
    $this->expectException(\InvalidArgumentException::class);

    new Upload(['file']);
});

test('accepts a mimetypes rule', function () {
    $this->assertSame([], errors(['photo' => UploadedFile::fake()->image('a.png')], ['photo' => [new Upload(['file', 'mimetypes:image/png'])]]));
});

test('set validator returns the rule', function () {
    $rule = rule();

    $this->assertSame($rule, $rule->setValidator(Validator::make([], [])));
});
