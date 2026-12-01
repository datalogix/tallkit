<?php

namespace TALLKit\Tests\Feature\Console;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use TALLKit\Console\IconsCommand;
use TALLKit\Facades\TALLKit;
use TALLKit\TALLKit as TALLKitClass;

beforeEach(function () {
    $this->missing = [];

    $this->temporary = sys_get_temp_dir().'/tallkit-icons-'.Str::random(8);
    File::ensureDirectoryExists($this->temporary.'/views');
    $this->app->useStoragePath($this->temporary.'/storage');

    Http::preventStrayRequests();
});

afterEach(function () {
    File::deleteDirectory($this->temporary);

    (new \ReflectionProperty(TALLKitClass::class, 'iconManifest'))->setValue(null, null);
    (new \ReflectionProperty(TALLKitClass::class, 'iconBundled'))->setValue(null, null);
});

function fakeIconify(array $collections = [], bool $down = false, bool $licensesDown = false): void
{
    Http::fake(function (Request $request) use ($collections, $down, $licensesDown) {
        if ($down) {
            return Http::response('', 503);
        }

        if (parse_url($request->url(), PHP_URL_HOST) === 'raw.githubusercontent.com') {
            return $licensesDown ? Http::response('', 404) : Http::response('License of '.parse_url($request->url(), PHP_URL_PATH));
        }

        $path = parse_url($request->url(), PHP_URL_PATH);

        if ($path === '/collections') {
            return Http::response($collections);
        }

        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $icons = [];

        foreach (explode(',', $query['icons'] ?? '') as $icon) {
            if (! in_array($icon, test()->missing, true)) {
                $icons[$icon] = ['body' => '<path d="M0 0"/>'];
            }
        }

        return Http::response(['prefix' => trim($path, '/'), 'icons' => $icons, 'width' => 24, 'height' => 24]);
    });
}

function writeView(string $name, string $contents): void
{
    File::put(test()->temporary.'/views/'.$name, $contents);
}

function bundleInto(string $directory): void
{
    app()->instance(TALLKitClass::class, new class($directory) extends TALLKitClass
    {
        public function __construct(protected string $directory) {}

        public function iconBundledPath(): string
        {
            return $this->directory.'/icons.php';
        }
    });

    TALLKit::clearResolvedInstance('tallkit');
}

test('fetches the icons of the views and the arguments', function () {
    fakeIconify();
    writeView('page.blade.php', implode("\n", [
        '<tk:button icon="ph:house-one" icon-trailing="mdi:arrow-one" iconOff="mdi:eye-one">x</tk:button>',
        '<tk:icon class="a" name="mdi:star-one" />',
        '<x-tallkit::icon data-x=\'>\' name="Mdi:Star-Two" />',
        '<tk:button :icon="$open ? \'mdi:open-one\' : \'mdi:close-one\'" :icon-on="$a[\'key\'] ?? \'mdi:on-one\'" />',
        '<tk:button :icon="$icons[\'skip\']" :iconOff="match($x) { \'a\' => \'mdi:match-one\' }" />',
        '@php $iconTrailing ??= \'mdi:default-one\'; @endphp',
        '@php $items = [[\'icon\' => \'mdi:array-one\'], [\'iconOn\' => $item[\'x\'] ?? \'mdi:array-two\']]; @endphp',
        '<div x-data="{ icon: \'mdi:alpine-one\' }"></div>',
        '<tk:button icon="{{ $dynamic }}" data-icon="mdi:not-an-attribute" />',
    ]));
    writeView('notes.txt', '<tk:icon name="mdi:not-a-view" />');

    $this->artisan('tallkit:icons', ['icons' => ['mdi:argument-one', 'bad name!'], '--path' => [$this->temporary.'/views']])
        ->expectsOutputToContain('mdi:argument-one')
        ->assertSuccessful();

    foreach ([
        'ph:house-one', 'mdi:arrow-one', 'mdi:eye-one', 'mdi:star-one', 'mdi:star-two', 'mdi:open-one', 'mdi:close-one',
        'mdi:on-one', 'mdi:match-one', 'mdi:default-one', 'mdi:array-one', 'mdi:array-two', 'mdi:alpine-one', 'mdi:argument-one',
    ] as $icon) {
        $this->assertArrayHasKey($icon, TALLKit::iconManifest(fresh: true), $icon);
    }

    foreach (['mdi:not-an-attribute', 'mdi:not-a-view', 'a', 'key', 'skip', 'bad name!'] as $icon) {
        $this->assertArrayNotHasKey($icon, TALLKit::iconManifest(), $icon);
    }

    $this->assertFileExists(storage_path('app/tallkit/icons/mdi/argument-one.svg'));
});

test('finds prefixed bound and named icon props', function () {
    fakeIconify();
    writeView('page.blade.php', implode("\n", [
        '<tk:dropdown item:icon="mdi:item-one" trigger:icon="mdi:trigger-one" />',
        '<tk:alert :close:icon="\'mdi:close-two\'" />',
        '<tk:stepper icon-completed="mdi:done-one" iconIndeterminate="mdi:dash-one" iconActive="mdi:active-one" />',
        '<tk:icon :name="\'mdi:bound-name\'" />',
        "<tk:button icon='mdi:single-one' />",
        '@php $items = [["icon" => "mdi:double-one"], [\'iconActive\' => \'mdi:array-active\']]; @endphp',
        '<div data-icon="mdi:not-one"></div>',
    ]));

    $this->artisan('tallkit:icons', ['--path' => [$this->temporary.'/views']])->assertSuccessful();

    foreach (['mdi:item-one', 'mdi:trigger-one', 'mdi:close-two', 'mdi:done-one', 'mdi:dash-one', 'mdi:active-one',
        'mdi:bound-name', 'mdi:single-one', 'mdi:double-one', 'mdi:array-active'] as $icon) {
        $this->assertArrayHasKey($icon, TALLKit::iconManifest(fresh: true), $icon);
    }

    $this->assertArrayNotHasKey('mdi:not-one', TALLKit::iconManifest());
});

test('warns about skipped names and folders', function () {
    fakeIconify();

    $this->artisan('tallkit:icons', ['icons' => ['mdi:ok-one', 'mdi:has space'], '--path' => ['/no/such/folder']])
        ->expectsOutputToContain('Skipped, not an icon name: mdi:has space')
        ->expectsOutputToContain('Skipped, no such folder: /no/such/folder')
        ->assertSuccessful();
});

test('missing prints only the names', function () {
    fakeIconify();
    $this->missing = ['gone-one'];

    Artisan::call('tallkit:icons', ['icons' => ['mdi:found-one', 'mdi:gone-one'], '--missing' => true]);

    $this->assertSame("mdi:gone-one\n", Artisan::output());
});

test('an exception fails the command instead of throwing', function () {
    fakeIconify();
    File::ensureDirectoryExists(storage_path('app'));
    chmod(storage_path('app'), 0555);

    try {
        $this->artisan('tallkit:icons', ['icons' => ['mdi:found-one']])
            ->expectsOutputToContain('Icons not fetched:')
            ->assertFailed();
    } finally {
        chmod(storage_path('app'), 0755);
    }
});

test('scans the app folder', function () {
    fakeIconify();
    $this->app->useAppPath($this->temporary.'/app');
    File::ensureDirectoryExists(app_path('Livewire'));
    File::put(app_path('Livewire/Menu.php'), "<?php\n\$items = [['label' => 'Home', 'icon' => 'mdi:app-one']];");

    $this->artisan('tallkit:icons')->assertSuccessful();

    $this->assertArrayHasKey('mdi:app-one', TALLKit::iconManifest(fresh: true));
});

test('does not scan the package views', function () {
    fakeIconify();

    $this->artisan('tallkit:icons')->expectsOutputToContain('No icons found.')->assertSuccessful();
});

test('prints the status of each icon', function () {
    fakeIconify();
    $this->missing = ['gone-one'];

    $this->assertSame(0, Artisan::call('tallkit:icons', ['icons' => ['mdi:found-one', 'mdi:gone-one']]));

    $output = Artisan::output();
    $this->assertMatchesRegularExpression('/mdi:found-one \.+ ok *\n/', $output);
    $this->assertMatchesRegularExpression('/mdi:gone-one \.+ not found *\n/', $output);
    $this->assertMatchesRegularExpression('/\d+ icons, 1 not found\. 1 in .+manifest\.php\./', $output);
});

test('summary counts the icons', function () {
    fakeIconify();
    $this->missing = ['gone-one'];

    Artisan::call('tallkit:icons', ['icons' => ['mdi:found-one', 'mdi:gone-one', 'mdi:found-two']]);

    $this->assertSame(0, Artisan::call('tallkit:icons', ['icons' => ['mdi:found-one', 'mdi:gone-one']]));
    $this->assertStringContainsString('1 not found. 2 in ', Artisan::output());
});

test('missing warns when iconify does not answer', function () {
    fakeIconify(down: true);

    $this->artisan('tallkit:icons', ['icons' => ['mdi:offline-one'], '--missing' => true])
        ->expectsOutputToContain('1 icons could not be checked: iconify did not answer.')
        ->assertFailed();
});

test('missing lists only the missing icons and fails', function () {
    fakeIconify();
    $this->missing = ['gone-one'];

    $this->artisan('tallkit:icons', ['icons' => ['mdi:found-one', 'mdi:gone-one'], '--missing' => true])
        ->expectsOutput('mdi:gone-one')
        ->doesntExpectOutputToContain('mdi:found-one')
        ->assertFailed();
});

test('missing succeeds when every icon is found', function () {
    fakeIconify();

    $this->artisan('tallkit:icons', ['icons' => ['mdi:found-one'], '--missing' => true])
        ->doesntExpectOutputToContain('mdi:found-one')
        ->assertSuccessful();
});

test('fails when iconify does not answer', function () {
    fakeIconify(down: true);

    $this->assertSame(1, Artisan::call('tallkit:icons', ['icons' => ['mdi:offline-one']]));

    $output = Artisan::output();
    $this->assertMatchesRegularExpression('/mdi:offline-one \.+ iconify did not answer *\n/', $output);
    $this->assertStringContainsString('1 icons could not be checked: iconify did not answer. Run the command again in a while.', $output);
});

test('reports when no icons are found', function () {
    File::partialMock()->shouldReceive('allFiles')->andReturn([]);

    $this->artisan('tallkit:icons')
        ->expectsOutputToContain('No icons found.')
        ->assertSuccessful();

    Http::assertNothingSent();
});

test('bundle writes the icons and their licenses', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify([
        'mdi' => ['name' => 'Material Design Icons', 'author' => ['name' => 'Pictogrammers', 'url' => 'https://a.test'], 'license' => ['title' => 'Apache 2.0', 'url' => 'https://github.com/a/mdi/blob/main/LICENSE']],
        'ph' => ['name' => 'Phosphor', 'license' => ['url' => 'https://github.com/a/ph/blob/main/LICENSE']],
        ...array_fill_keys(['heroicons', 'material-symbols', 'tabler'], ['license' => ['url' => 'https://github.com/a/other/blob/main/LICENSE']]),
    ]);

    $this->artisan('tallkit:icons', ['--bundle' => true])
        ->expectsOutputToContain('collections in '.$directory)
        ->assertSuccessful();

    $icons = include $directory.'/icons.php';

    $this->assertArrayHasKey('ph:file', $icons);
    $this->assertArrayHasKey('ph:file-pdf', $icons);
    $this->assertArrayHasKey('ph:file-image', $icons);
    $this->assertSame('<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"><path d="M0 0"/></svg>', $icons['ph:file']);
    $this->assertStringContainsString("// `php artisan tallkit:icons --bundle` from iconify: don't edit it", file_get_contents($directory.'/icons.php'));

    $licenses = file_get_contents($directory.'/LICENSES.md');

    $this->assertStringStartsWith("# Icon licenses\n\nThe icons in `icons.php`", $licenses);
    $this->assertStringContainsString("## Material Design Icons (`mdi`)\n\n- Author: [Pictogrammers](https://a.test)\n- License: [Apache 2.0](https://github.com/a/mdi/blob/main/LICENSE)\n- Icons: `", $licenses);
    $this->assertStringContainsString("## Phosphor (`ph`)\n\n- Author: [?]()\n- License: [?](https://github.com/a/ph/blob/main/LICENSE)\n- Icons: ", $licenses);
    $this->assertStringContainsString("```text\nLicense of /a/mdi/main/LICENSE\n```", $licenses);
    $this->assertStringContainsString('`ph:file`, `ph:file-archive`', $licenses);
    $this->assertLessThan(strpos($licenses, '(`ph`)'), strpos($licenses, '(`mdi`)'));
    $this->assertStringEndsWith("```\n", $licenses);
});

test('bundle refuses to write into vendor', function () {
    $directory = $this->temporary.'/vendor/datalogix/tallkit/resources/icons';
    bundleInto($directory);
    Http::fake();

    $this->artisan('tallkit:icons', ['--bundle' => true])
        ->expectsOutputToContain('--bundle is for the package itself')
        ->assertFailed();

    $this->assertFileDoesNotExist($directory.'/icons.php');
    Http::assertNothingSent();
});

test('bundle finds prefixed names of known collections', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify([
        'mdi' => ['name' => 'MDI', 'license' => ['url' => 'https://github.com/a/mdi/blob/main/LICENSE']],
        'ph' => ['name' => 'Phosphor', 'license' => ['url' => 'https://github.com/a/ph/blob/main/LICENSE']],
        ...array_fill_keys(['heroicons', 'material-symbols', 'tabler'], ['license' => ['url' => 'https://github.com/a/other/blob/main/LICENSE']]),
    ]);

    $this->artisan('tallkit:icons', ['--bundle' => true])->assertSuccessful();

    $bundled = include __DIR__.'/../../../resources/icons/icons.php';
    $icons = include $directory.'/icons.php';

    $prefixed = array_filter(array_keys($bundled), fn ($name) => str_starts_with($name, 'ph:') || str_starts_with($name, 'mdi:'));
    $this->assertNotEmpty($prefixed);

    foreach ($prefixed as $name) {
        $this->assertArrayHasKey($name, $icons, $name);
    }
});

test('bundle keys a name without a collection by the collection it came from', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify(['mdi' => ['name' => 'MDI', 'license' => ['url' => 'https://github.com/a/mdi/blob/main/LICENSE']]]);
    config(['tallkit.icon.collections' => ['mdi']]);
    $this->app->instance(IconsCommand::class, new class extends IconsCommand
    {
        protected function bundleNames(array $collections = []): array
        {
            return ['star', 'mdi:home'];
        }
    });

    $this->artisan('tallkit:icons', ['--bundle' => true])->assertSuccessful();

    $this->assertSame(['mdi:home', 'mdi:star'], array_keys(include $directory.'/icons.php'));
    $this->assertStringContainsString('- Icons: `mdi:home`, `mdi:star`', file_get_contents($directory.'/LICENSES.md'));
});

test('bundle writes nothing when iconify does not answer', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify(down: true);

    $this->artisan('tallkit:icons', ['--bundle' => true])
        ->expectsOutputToContain('Not written, iconify did not answer: ')
        ->assertFailed();

    $this->assertDirectoryDoesNotExist($directory);
});

test('bundle writes nothing when an icon is missing', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify(['ph' => ['name' => 'Phosphor']]);
    $this->missing = ['file-pdf'];

    $this->assertSame(1, Artisan::call('tallkit:icons', ['--bundle' => true]));
    $this->assertStringContainsString('Not written, these could not be fetched: ph:file-pdf.', Artisan::output());

    $this->assertDirectoryDoesNotExist($directory);
});

test('bundle writes nothing when a license text cannot be fetched', function () {
    $directory = $this->temporary.'/bundle';
    bundleInto($directory);
    fakeIconify(['mdi' => ['name' => 'MDI', 'license' => ['url' => 'https://github.com/a/mdi/blob/main/LICENSE']], 'ph' => ['name' => 'Phosphor', 'license' => ['url' => 'https://example.com/license']]], licensesDown: true);

    $this->assertSame(1, Artisan::call('tallkit:icons', ['--bundle' => true]));
    $this->assertStringContainsString('Not written, the license text could not be fetched for: ', Artisan::output());

    $this->assertDirectoryDoesNotExist($directory);
});

test('the shipped bundle has every icon the views use and their licenses', function () {
    $bundled = array_keys(include __DIR__.'/../../../resources/icons/icons.php');
    $licenses = file_get_contents(__DIR__.'/../../../resources/icons/LICENSES.md');

    preg_match_all('/^## .+ \(`([a-z0-9-]+)`\)$/m', $licenses, $prefixes);

    $used = (fn () => $this->bundleNames(array_fill_keys($prefixes[1], [])))->call(new IconsCommand);

    $this->assertSame([], array_values(array_filter($used, fn ($name) => ! str_contains($name, ':'))), 'The views name an icon without its collection.');

    $this->assertSame([], array_values(array_diff($used, $bundled)), 'Icons missing from resources/icons: run `vendor/bin/testbench tallkit:icons --bundle`.');
    $this->assertSame([], array_values(array_diff($bundled, $used)), 'Icons no view uses any more: run `vendor/bin/testbench tallkit:icons --bundle`.');
    $this->assertSame(substr_count($licenses, "\n## "), substr_count($licenses, "```text\n"), 'A collection in LICENSES.md has no license text.');
});
