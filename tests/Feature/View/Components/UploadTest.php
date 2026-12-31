<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Form;
use Livewire\Livewire;
use Livewire\WithFileUploads;
use TALLKit\Facades\TALLKit;

class UploadRulesForm extends Form
{
    #[Validate('nullable|image|max:3072')]
    public $photo;

    public $photos = [];

    public $cover;

    public function rules()
    {
        return ['photos' => 'array|max:2', 'photos.*' => ['image', 'max:1024']];
    }
}

class UploadRulesFormComponent extends Component
{
    use WithFileUploads;

    public UploadRulesForm $form;

    public $other;

    protected $rules = ['form.cover' => 'image|max:2048'];

    public function render()
    {
        return '<div>'
            .'<tk:upload wire:model="form.photo" accept="image/*" label="Photo" />'
            .'<tk:upload wire:model="form.photos" accept="image/*" multiple label="Photos" />'
            .'<tk:upload wire:model="form.cover" accept="image/*" label="Cover" />'
            .'</div>';
    }
}

test('the inline and document upload variants render their own layouts', function () {
    $inline = Blade::render('<tk:upload name="file" variant="inline" label="File" />');
    $this->assertStringContainsString('No file selected', $inline);
    $this->assertStringContainsString('tallkit-control-surface', $inline);

    $document = Blade::render('<tk:upload name="doc" variant="document" label="Contract" />');
    $this->assertMatchesRegularExpression('/<label[^>]*class="[^"]*sr-only[^"]*"[^>]*>|<label[^>]*sr-only/', $document);
    $this->assertStringContainsString('Pending', $document);
    $this->assertStringContainsString('Replace', $document);
});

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

test('previews render only the branches of the accepted types', function () {
    expect(TALLKit::uploadPreviewTypes(null))->toBe(TALLKit::fileIconTypes())
        ->and(TALLKit::uploadPreviewTypes('image/*'))->toBe(['image'])
        ->and(TALLKit::uploadPreviewTypes('.PDF, image/png,video/mp4'))->toBe(['image', 'video', 'pdf'])
        ->and(TALLKit::uploadPreviewTypes('application/pdf,application/zip,text/csv'))->toBe(['pdf', 'archive', 'csv'])
        ->and(TALLKit::uploadPreviewTypes('image/*,.svg'))->toBe(TALLKit::fileIconTypes())
        ->and(TALLKit::uploadPreviewTypes('image/*,application/*'))->toBe(TALLKit::fileIconTypes())
        ->and(TALLKit::uploadPreviewTypes('application/x-unknown-thing'))->toBe(TALLKit::fileIconTypes());

    $images = html_entity_decode(Blade::render('<tk:upload name="p" accept="image/*" />'));

    $this->assertStringContainsString("file.type === 'image' && file.url", $images);
    $this->assertStringNotContainsString('<video', $images);
    $this->assertStringNotContainsString('<audio', $images);
    $this->assertStringNotContainsString('<iframe', $images);
    $this->assertStringNotContainsString("type === 'doc'", $images);
    $this->assertStringContainsString("!['image'].includes(file.type)", $images);
    $this->assertStringContainsString("!['image'].includes(previewFile().type)", $images);

    $pdfs = html_entity_decode(Blade::render('<tk:upload name="p" variant="list" accept=".pdf" />'));

    $this->assertStringContainsString("file.type === 'pdf'", $pdfs);
    $this->assertStringContainsString("!['pdf'].includes(file.type)", $pdfs);
    $this->assertStringNotContainsString("file.type === 'image'", $pdfs);

    $any = html_entity_decode(Blade::render('<tk:upload name="p" />'));

    foreach (['<video', '<audio', '<iframe', "type === 'code'"] as $branch) {
        $this->assertStringContainsString($branch, $any);
    }
});

test('the avatar and logo variants have no preview modal', function () {
    foreach (['avatar', 'logo'] as $variant) {
        $html = Blade::render('<tk:upload name="p" variant="'.$variant.'" />');

        $this->assertStringNotContainsString('previewFile()', $html, $variant);
        $this->assertStringContainsString('previewName\\u0022:null', $html, $variant);
    }

    $this->assertStringContainsString('previewFile()', Blade::render('<tk:upload name="p" variant="gallery" />'));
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

test('upload bound to livewire takes its size limit from the field rule', function () {
    Livewire::test(new class extends Component
    {
        public $photo;

        protected $rules = ['photo' => 'nullable|image|max:5120'];

        public function render()
        {
            return '<div><tk:upload wire:model="photo" accept="image/*" /></div>';
        }
    })
        ->assertSee('Max 5 MB')
        ->assertSeeHtml('\u0022maxSize\u0022:5120');
});

test('upload bound to livewire reads #[Validate], array rules and the files limit of multiple', function () {
    Livewire::test(new class extends Component
    {
        #[Validate(['photos' => 'array|max:3', 'photos.*' => ['image', 'max:1024']])]
        public $photos = [];

        public function render()
        {
            return '<div><tk:upload wire:model="photos" accept="image/*" multiple /></div>';
        }
    })
        ->assertSee('Up to 3 files · max 1 MB each');
});

test('upload bound to livewire reads the limit of a File rule, under the configured ceiling', function () {
    config(['tallkit.upload.max_size' => 2048]);

    Livewire::test(new class extends Component
    {
        public $document;

        public function rules()
        {
            return ['document' => ['required', File::types(['pdf'])->max('10mb')]];
        }

        public function render()
        {
            return '<div><tk:upload wire:model="document" accept=".pdf" /></div>';
        }
    })
        ->assertSee('Max 2 MB')
        ->assertDontSee('Max 10 MB');

    config(['tallkit.upload.max_size' => 20480]);

    Livewire::test(new class extends Component
    {
        public $document;

        public function rules()
        {
            return ['document' => [File::types(['pdf'])->max(5120)]];
        }

        public function render()
        {
            return '<div><tk:upload wire:model="document" accept=".pdf" /></div>';
        }
    })->assertSee('Max 5 MB');
});

test('the limits on the tag win over the livewire rules', function () {
    Livewire::test(new class extends Component
    {
        public $photos = [];

        protected $rules = ['photos' => 'array|max:3', 'photos.*' => 'image|max:5120'];

        public function render()
        {
            return '<div><tk:upload wire:model="photos" accept="image/*" multiple max-size="1024" max-files="2" /></div>';
        }
    })
        ->assertSee('Up to 2 files · max 1 MB each')
        ->assertDontSee('Up to 3 files');
});

test('upload rule limits ignore fields without a max and outside livewire', function () {
    expect(TALLKit::uploadRuleLimits('photo'))->toBe(['maxSize' => null, 'maxFiles' => null]);

    Livewire::test(new class extends Component
    {
        public $photo;

        public $photos = [];

        protected $rules = ['photo' => 'required|image', 'photos' => 'array'];

        public function render()
        {
            return '<div>'
                .'<tk:upload wire:model="photo" accept="image/*" />'
                .'<tk:upload wire:model="photos" accept="image/*" multiple />'
                .'</div>';
        }
    })
        ->assertSee('Max 5 MB · Images')
        ->assertDontSee('Up to');
});

test('upload bound to a livewire form object reads the rules of the form', function () {
    Livewire::test(UploadRulesFormComponent::class)
        ->assertSee('Max 3 MB · Images')
        ->assertSee('Up to 2 files · max 1 MB each')
        ->assertSee('Max 2 MB · Images');
});

test('upload does not run the livewire rules when the tag gives the limits', function () {
    Livewire::test(new class extends Component
    {
        public $photo;

        public $photos = [];

        public function rules(): never
        {
            throw new RuntimeException('rules() should not run at render');
        }

        public function render()
        {
            return '<div>'
                .'<tk:upload wire:model="photo" accept="image/*" max-size="1024" />'
                .'<tk:upload wire:model="photos" accept="image/*" multiple max-size="1024" max-files="2" />'
                .'</div>';
        }
    })
        ->assertSee('Max 1 MB · Images')
        ->assertSee('Up to 2 files · max 1 MB each');
});

test('upload bound to an array item reads the wildcard rule', function () {
    Livewire::test(new class extends Component
    {
        public $documents = [null];

        public $items = [['photo' => null, 'gallery' => []]];

        public function rules()
        {
            return [
                'documents.*' => 'file|max:3072',
                'items.*.photo' => 'image|max:2048',
                'items.*.gallery' => 'array|max:3',
                'items.*.gallery.*' => 'image|max:1024',
            ];
        }

        public function render()
        {
            return '<div>'
                .'<tk:upload wire:model="documents.0" label="Document" />'
                .'<tk:upload wire:model="items.0.photo" accept="image/*" label="Photo" />'
                .'<tk:upload wire:model="items.0.gallery" accept="image/*" multiple label="Gallery" />'
                .'</div>';
        }
    })
        ->assertSee('Max 3 MB')
        ->assertSee('Max 2 MB · Images')
        ->assertSee('Up to 3 files · max 1 MB each');
});

test('the exact rule of an array item wins over the wildcard rule', function () {
    Livewire::test(new class extends Component
    {
        public $documents = [null, null];

        protected $rules = ['documents.*' => 'file|max:3072', 'documents.1' => 'file|max:1024'];

        public function render()
        {
            return '<div><tk:upload wire:model="documents.1" label="Document" /></div>';
        }
    })
        ->assertSee('Max 1 MB')
        ->assertDontSee('Max 3 MB');
});

test('the hint built from the limits is translated once', function () {
    app('translator')->addLines(['*.max :size' => 'até :size', '*.Até 5 MB' => 'TWICE'], 'en');

    $this->assertStringContainsString('Até 5 MB', Blade::render('<tk:upload name="p" accept="image/*" max-size="5120" :multiple="false" />'));
    $this->assertStringNotContainsString('TWICE', Blade::render('<tk:upload name="p" accept="image/*" max-size="5120" :multiple="false" />'));

    $hint = Blade::render('<tk:upload.hint accept="image/*" max-size="5120" :multiple="false" />');

    $this->assertStringContainsString('Até 5 MB', $hint);
    $this->assertStringNotContainsString('TWICE', $hint);
    $this->assertStringContainsString('Own hint', Blade::render('<tk:upload.hint label="Own hint" />'));
});

test('button upload keeps its button and files at their own width, the list stretches them', function () {
    expect(Blade::render('<tk:upload name="files" variant="button" multiple />'))->toContain('flex flex-col items-start gap-2 w-full')
        ->and(Blade::render('<tk:upload name="files" variant="list" multiple />'))->toContain('flex flex-col gap-2 w-full')
        ->not->toContain('items-start gap-2 w-full');
});
