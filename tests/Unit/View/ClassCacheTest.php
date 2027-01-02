<?php

namespace TALLKit\Tests\Unit\View;

use Illuminate\Filesystem\Filesystem;
use TALLKit\View\ClassCache;

beforeEach(function () {
    $this->directory = sys_get_temp_dir().'/tallkit-class-cache-'.bin2hex(random_bytes(4));
    mkdir($this->directory);
    config(['view.compiled' => $this->directory]);

    ClassCache::flush();
});

afterEach(function () {
    unset($_SERVER['LARAVEL_OCTANE']);
    ClassCache::flush();
    @chmod($this->directory, 0755);
    (new Filesystem)->deleteDirectory($this->directory);
});

function cacheFile(): string
{
    return test()->directory.'/tallkit-classes.php';
}

test('merge resolves tailwind conflicts', function () {
    $this->assertSame('p-4', ClassCache::merge('p-2', 'p-4'));
    $this->assertSame('text-red-500 p-4', ClassCache::merge('p-2 text-red-500', 'p-4'));
});

test('merge normalizes the added classes only on a miss', function () {
    $this->assertSame('text-red-500 p-4', ClassCache::merge(" p-2  text-red-500\n p-2 ", 'p-4'));
    $this->assertSame('text-red-500 p-4', ClassCache::merge(" p-2  text-red-500\n p-2 ", 'p-4'));
});

test('merge returns memoized value', function () {
    $first = ClassCache::merge('p-2', 'p-4');

    $this->assertSame($first, ClassCache::merge('p-2', 'p-4'));
    $this->assertCount(1, SmallClassCache::state()['merged']);
});

test('path', function () {
    $this->assertSame(cacheFile(), ClassCache::path());

    config(['view.compiled' => '']);
    $this->assertNull(ClassCache::path());

    config(['view.compiled' => null]);
    $this->assertNull(ClassCache::path());

    config(['view.compiled' => $this->directory, 'tallkit.cache_classes' => false]);
    $this->assertNull(ClassCache::path());
});

test('persist writes file and new process reads it', function () {
    $merged = ClassCache::merge('p-2', 'p-4');

    ClassCache::persist();

    $this->assertFileExists(cacheFile());
    $file = include cacheFile();
    $this->assertIsString($file['fingerprint']);
    $this->assertSame([$merged], array_values($file['classes']));
    $this->assertSame([], glob($this->directory.'/*.tmp'));

    ClassCache::flush();
    $key = array_key_first($file['classes']);
    file_put_contents(cacheFile(), '<?php return '.var_export([
        'fingerprint' => $file['fingerprint'],
        'classes' => [$key => 'from-file'],
    ], true).';');

    $this->assertSame('from-file', ClassCache::merge('p-2', 'p-4'));
});

test('persist merges with existing file', function () {
    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();
    touch(cacheFile(), time() - 60);

    ClassCache::flush();
    ClassCache::merge('m-2', 'm-4');
    ClassCache::persist();

    $file = include cacheFile();
    $this->assertCount(2, $file['classes']);
});

test('persist under octane writes at most once every ten seconds', function () {
    $_SERVER['LARAVEL_OCTANE'] = 1;

    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    ClassCache::flush();
    ClassCache::merge('m-2', 'm-4');
    ClassCache::persist();

    $file = include cacheFile();
    $this->assertCount(1, $file['classes']);
});

test('a stopping octane worker writes what the ten-second limit kept back', function () {
    $_SERVER['LARAVEL_OCTANE'] = 1;

    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    ClassCache::merge('m-2', 'm-4');
    ClassCache::persist();
    event('Laravel\\Octane\\Events\\WorkerStopping');

    $file = include cacheFile();
    $this->assertCount(2, $file['classes']);
});

test('file with other fingerprint is ignored', function () {
    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();
    $file = include cacheFile();
    $key = array_key_first($file['classes']);

    file_put_contents(cacheFile(), '<?php return '.var_export([
        'fingerprint' => 'other',
        'classes' => [$key => 'stale'],
    ], true).';');
    ClassCache::flush();

    $this->assertSame('p-4', ClassCache::merge('p-2', 'p-4'));
});

test('invalid file is ignored', function () {
    file_put_contents(cacheFile(), '<?php return "nope";');

    $this->assertSame('p-4', ClassCache::merge('p-2', 'p-4'));
});

test('persist without path drops pending', function () {
    config(['tallkit.cache_classes' => false]);

    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    $this->assertSame([], SmallClassCache::state()['pending']);
    $this->assertFileDoesNotExist(cacheFile());
});

test('persist without pending does nothing', function () {
    ClassCache::persist();

    $this->assertFileDoesNotExist(cacheFile());
});

test('persist with missing directory drops pending', function () {
    config(['view.compiled' => $this->directory.'/missing']);

    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    $this->assertSame([], SmallClassCache::state()['pending']);
    $this->assertDirectoryDoesNotExist($this->directory.'/missing');
});

test('persist skips when too many entries', function () {
    SmallClassCache::merge('p-1', 'm-1');
    SmallClassCache::merge('p-2', 'm-1');
    SmallClassCache::persist();
    $before = file_get_contents(cacheFile());
    touch(cacheFile(), time() - 60);

    SmallClassCache::flush();
    SmallClassCache::merge('p-3', 'm-1');
    SmallClassCache::persist();

    $this->assertSame([], SmallClassCache::state()['pending']);
    $this->assertSame($before, file_get_contents(cacheFile()));
});

test('persist under octane within ten seconds keeps pending for the next write', function () {
    $_SERVER['LARAVEL_OCTANE'] = 1;

    ClassCache::merge('p-1', 'm-1');
    ClassCache::persist();

    ClassCache::merge('p-2', 'm-1');
    ClassCache::persist();

    $this->assertCount(1, SmallClassCache::state()['pending']);

    touch(cacheFile(), time() - 60);
    ClassCache::persist();

    $this->assertSame([], SmallClassCache::state()['pending']);
    $this->assertCount(2, (include cacheFile())['classes']);
});

test('persist outside octane writes within ten seconds', function () {
    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    ClassCache::merge('m-2', 'm-4');
    ClassCache::persist();

    $this->assertSame([], SmallClassCache::state()['pending']);
    $this->assertCount(2, (include cacheFile())['classes']);
});

test('put resets memory when full', function () {
    foreach (['p-1', 'p-2', 'p-3', 'p-4'] as $class) {
        SmallClassCache::merge($class, 'm-1');
    }

    $this->assertCount(4, SmallClassCache::state()['merged']);

    SmallClassCache::merge('p-5', 'm-1');

    $state = SmallClassCache::state();
    $this->assertCount(1, $state['merged']);
    $this->assertFalse($state['loaded']);
    $this->assertCount(2, $state['pending']);
});

test('persist gives up when file cannot be written', function () {
    ClassCache::merge('p-2', 'p-4');
    chmod($this->directory, 0555);

    ClassCache::persist();

    chmod($this->directory, 0755);
    $this->assertFileDoesNotExist(cacheFile());
    $this->assertSame([], SmallClassCache::state()['pending']);
});

test('persist removes temporary file when rename fails', function () {
    mkdir(cacheFile());
    touch(cacheFile().'/keep');

    ClassCache::merge('p-2', 'p-4');
    ClassCache::persist();

    $this->assertDirectoryExists(cacheFile());
    $this->assertSame([], glob($this->directory.'/*.tmp'));
});

test('a truncated cache file is deleted and ignored', function () {
    file_put_contents(cacheFile(), "<?php return ['fingerprint' => 'x', 'classes' => ['a' =>");

    $this->assertSame('p-4', ClassCache::merge('p-2', 'p-4'));
    $this->assertFileDoesNotExist(cacheFile());

    ClassCache::persist();

    $this->assertIsArray(include cacheFile());
});
