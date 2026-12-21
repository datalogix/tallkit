<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

test('default slot replaces the drop area text', function () {
    $html = Blade::render('<tk:upload name="cv">Drop your CV here</tk:upload>');

    $this->assertStringContainsString('Drop your CV here', $html);
    $this->assertStringNotContainsString('Drag or click to select', $html);
});

test('custom hint and single upload hint', function () {
    $this->assertStringContainsString('Square images look best', Blade::render('<tk:upload name="p" hint="Square images look best" />'));
    $this->assertStringContainsString('>0<', str_replace([' ', "\n"], '', Blade::render('<tk:upload name="p" hint="0" />')));

    $single = Blade::render('<tk:upload name="p" accept="image/*" max-size="5120" />');

    $this->assertStringContainsString('Max 5 MB', $single);
    $this->assertStringNotContainsString('each', $single);
    $this->assertDoesNotMatchRegularExpression('/id="[^"]*-hint"/', Blade::render('<tk:upload name="p" accept="image/*" :hint="false" />'));
    $this->assertStringContainsString('Images up to 5 MB, videos up to 50 MB, other files up to 20 MB', Blade::render('<tk:upload name="p" />'));
    $this->assertDoesNotMatchRegularExpression('/id="[^"]*-hint"/', Blade::render('<tk:upload name="p" :hint="false" />'));
});

test('hint sits as close to the area as the help text of a field', function () {
    foreach (['dropzone', 'inline', 'avatar'] as $variant) {
        $html = Blade::render('<tk:upload name="p" variant="'.$variant.'" accept="image/*" />');

        $this->assertMatchesRegularExpression('/class="flex flex-col gap-2 [^"]*" data-tallkit-control/', $html);
    }

    $this->assertMatchesRegularExpression('/class="flex flex-col [^"]*gap-4[^"]*" data-tallkit-control/', Blade::render('<tk:upload name="p" class="gap-4" />'));
});

test('class goes to the visible area not the file input', function () {
    $html = Blade::render('<tk:upload name="p" class="max-w-lg" />');

    $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*type="file")[^>]*max-w-lg/', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*max-w-lg/', $html);
});

test('file input is described and marked invalid', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['p' => ['Too big']])));

    $html = tags(Blade::render('<tk:upload name="p" id="p" hint="Info" />'));

    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="file")(?=[^>]*aria-invalid="true")(?=[^>]*aria-describedby="[^"]*p-hint[^"]*p-error)/', $html);
    $this->assertStringContainsString('id="p-error"', $html);
    $this->assertStringContainsString('disabled', Blade::render('<tk:upload name="p" disabled />'));
});

test('items are marked and their buttons named with the file', function () {
    foreach (['list', 'button', 'gallery'] as $variant) {
        $html = Blade::render("<tk:upload name=\"p\" multiple variant=\"{$variant}\" tile:remove:tooltip=\"Delete\" />");

        $this->assertStringContainsString('x-bind:'.TALLKit::dataKey('upload-item').'="file.id"', $html, $variant);
        $this->assertStringContainsString('Remove :name', html_entity_decode($html), $variant);
        $this->assertStringContainsString('Delete', $html, $variant);
    }
});

test('type icon passes its classes and the pdf preview is titled', function () {
    $this->assertStringContainsString('shrink-0', Blade::render('<tk:upload.type-icon class="shrink-0" />'));

    $preview = Blade::render('<tk:upload.preview />');

    $this->assertStringContainsString(':title="file.name"', $preview);
    $this->assertStringNotContainsString('<iframe', Blade::render('<tk:upload.preview :embed-pdf="false" />'));
});

test('preview modal is named by the file', function () {
    $this->assertStringContainsString('x-bind:aria-label="previewFile()?.name"', Blade::render('<tk:upload name="p" />'));
});

test('upload stored null or array means no directory check', function () {
    Storage::fake(TALLKit::uploadDisk());
    Storage::disk(TALLKit::uploadDisk())->put('uploads/a.png', 'x');

    foreach (['false', 'null', "['old/a.png']"] as $stored) {
        $html = Blade::render('<tk:upload name="f" :value="[\'uploads/a.png\']" :stored="'.$stored.'" />');

        $this->assertStringContainsString('a.png', $html);
    }
});

test('upload bound to livewire filters the bound value when stored is not a directory', function () {
    TALLKit::partialMock()->shouldReceive('uploadServerValue')->once()->andReturn(null);

    Livewire::test(new class extends Component
    {
        public $file = 'secret/invoice.pdf';

        public function render()
        {
            return '<div><tk:upload wire:model="file" :stored="[\'old/a.png\']" /></div>';
        }
    });
});

test('the logo variant is a square that shows the whole image, the current logo and the initials of a name', function () {
    Storage::fake(TALLKit::uploadDisk());
    Storage::disk(TALLKit::uploadDisk())->put('logos/acme.png', 'x');

    $html = Blade::render('<tk:upload name="logo" variant="logo" multiple initials="Acme Corp" value="logos/acme.png" />');

    $this->assertStringContainsString('acme.png', $html);
    $this->assertStringContainsString('object-contain p-0.5', $html);
    $this->assertStringContainsString('bg-white border border-zinc-200', $html);
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('upload-dropzone').'="[^"]*" class="[^"]*rounded-md"/', $html);
    $this->assertMatchesRegularExpression('/aria-label="Upload logo"[^>]*x-show="files.length === 0"/', $html);
    $this->assertMatchesRegularExpression('/>\s*AC\s*</', $html);
    $this->assertStringNotContainsString('mdi:image-outline', $html);
    $this->assertStringContainsString('Upload logo', $html);
    $this->assertStringContainsString('Change logo', $html);
    $this->assertStringContainsString('Remove logo', $html);
    $this->assertStringContainsString('\\u0022multiple\\u0022:false', $html);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*initials/', $html);

    $action = Blade::render('<tk:upload name="logo" variant="logo" dropzone:remove:wire:click="removeLogo" />');
    $this->assertMatchesRegularExpression('/aria-label="Remove logo"[^>]*wire:click="removeLogo"|wire:click="removeLogo"[^>]*aria-label="Remove logo"/', $action);

    $empty = Blade::render('<tk:upload name="logo" variant="logo" />');
    $this->assertDoesNotMatchRegularExpression('/>\s*AC\s*</', $empty);

    $avatar = Blade::render('<tk:upload name="photo" variant="avatar" initials="Jane Doe" />');
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('upload-dropzone').'="[^"]*" class="[^"]*rounded-full"/', $avatar);
    $this->assertMatchesRegularExpression('/>\s*JD\s*</', $avatar);
    $this->assertStringContainsString('Remove photo', $avatar);
});
