<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

test('form keeps an explicit enctype and spoofs methods', function () {
    $this->assertStringContainsString('enctype="text/plain"', Blade::render('<tk:form enctype="text/plain" action="/x" />'));
    $this->assertStringContainsString('enctype="multipart/form-data"', Blade::render('<tk:form action="/x"><input type="file" name="f"></tk:form>'));

    $put = Blade::render('<tk:form method="put" action="/x" />');
    $this->assertStringContainsString('name="_method" value="PUT"', $put);
    $this->assertStringContainsString('name="_token"', $put);

    $this->assertStringNotContainsString('name="_token"', Blade::render('<tk:form method="get" action="/x" />'));
});

test('form in livewire posts, so a submit before livewire keeps its fields out of the url', function () {
    Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
                <div><tk:form><input name="password"></tk:form></div>
            BLADE;
        }
    })
        ->assertSeeHtml('method="POST"')
        ->assertSeeHtml('wire:submit="submit"');
});

test('form alert false and true', function () {
    $this->startSession();
    session()->flash('status', 'Saved');

    $this->assertStringNotContainsString('Saved', Blade::render('<tk:form.card :alert="false" />'));
    $this->assertStringNotContainsString('Saved', Blade::render('<tk:form.section :alert="false" />'));

    $html = Blade::render('<tk:form :alert="true" />');
    $this->assertStringContainsString('Saved', $html);
    $this->assertDoesNotMatchRegularExpression('/>\s*1\s*</', $html);
});

test('an inline form lays the fields side by side and the added submit is not full width', function () {
    $html = Blade::render('<tk:form inline action="/x"><tk:input name="q" /></tk:form>');

    $this->assertMatchesRegularExpression('/<form[^>]*class="[^"]*\bflex flex-wrap items-end\b/', $html);
    $this->assertStringNotContainsString('space-y-6', $html);
    $this->assertDoesNotMatchRegularExpression('/<button[^>]*type="submit"[^>]*class="[^"]*\bw-full\b/', $html);
});

test('a readonly form locks its fields in a disabled fieldset and adds no submit button', function () {
    $html = Blade::render('<tk:form readonly action="/x"><tk:input name="a" /></tk:form>');

    $this->assertMatchesRegularExpression('/<fieldset\s+disabled\s+class="[^"]*\[--opacity-disabled:100%\]/', $html);
    $this->assertStringNotContainsString('type="submit"', $html);
    $this->assertDoesNotMatchRegularExpression('/<form[^>]*class="[^"]*space-y-6/', $html);
});

test('form actions ends the form with its submit button, the cancel link and the slot, sticky by default', function () {
    $html = Blade::render('<tk:form action="/x"><tk:input name="a" /><tk:form.actions label="Save" icon="check" cancel="/back" submit:class="save" cancel:label="Back"><tk:button>Draft</tk:button></tk:form.actions></tk:form>');

    $this->assertMatchesRegularExpression('/<div\s+x-data="formActions"\s+wire:ignore.self=""\s+data-tallkit-form-actions="data-tallkit-form-actions"\s+class="sticky -bottom-px\b[^"]*data-stuck:bg-white[^"]*dark:data-stuck:bg-zinc-900/', $html);
    $this->assertMatchesRegularExpression('/Draft.*<a(?:[^>"]|"[^"]*")*\bhref="\/back"(?:[^>"]|"[^"]*")*>Back<\/a>.*<button(?:[^>"]|"[^"]*")*\bclass="[^"]*\bsave"(?:[^>"]|"[^"]*")*\btype="submit"(?:[^>"]|"[^"]*")*\bdata-tallkit-button-loading(?:[^>"]|"[^"]*")*>.*Save<\/span><\/button>/s', $html);
    $this->assertStringNotContainsString('aria-label="Save"', $html);
    $this->assertStringNotContainsString('aria-label="Back"', $html);
    $this->assertStringContainsString('data-tallkit-icon', $html);
    $this->assertSame(1, substr_count($html, 'type="submit"'));
});

test('form actions with a bare cancel closes the modal it sits in and stacks on small screens', function () {
    $html = Blade::render('<tk:form.actions cancel label="Save" cancel:label="Back" />');

    $this->assertMatchesRegularExpression('/<button(?:[^>"]|"[^"]*")*\bdata-tallkit-modal-close(?:[^>"]|"[^"]*")*>Back<\/button>/s', $html);
    $this->assertStringNotContainsString('<a', $html);
    $this->assertStringContainsString('max-sm:flex-col-reverse', $html);
    $this->assertStringNotContainsString('max-sm:flex-col-reverse', Blade::render('<tk:form.actions cancel="/back" />'));
});

test('form actions without a cancel url or sticky has only the submit button in a plain row', function () {
    $html = Blade::render('<tk:form.actions :sticky="false" />');

    $this->assertStringNotContainsString('x-data', $html);
    $this->assertStringNotContainsString('sticky', $html);
    $this->assertStringNotContainsString('<a', $html);
    $this->assertMatchesRegularExpression('/<button(?:[^>"]|"[^"]*")*\btype="submit"(?:[^>"]|"[^"]*")*>.*Send<\/span><\/button>/s', $html);
    $this->assertStringNotContainsString('aria-label="Send"', $html);
});

test('form actions disables its submit button, not the row', function () {
    $html = withoutClasses(Blade::render('<tk:form.actions label="Save" disabled><tk:button>Draft</tk:button></tk:form.actions>'));

    $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*\sdisabled/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*data-tallkit-form-actions[^>]*\sdisabled/', $html);
    $this->assertDoesNotMatchRegularExpression('/<button(?![^>]*type="submit")[^>]*\sdisabled/', $html);
    $this->assertDoesNotMatchRegularExpression('/\sdisabled/', withoutClasses(Blade::render('<tk:form.actions label="Save" :disabled="false" />')));
});
