<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

test('input describes itself with existing ids and marks the error', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['email' => ['Bad email']])));

    $html = Blade::render('<tk:input name="email" id="e" label="Email" description="Work" help="We never share it" />');

    $this->assertStringContainsString('for="e"', $html);
    $this->assertStringContainsString('aria-invalid="true"', $html);
    preg_match('/aria-describedby="([^"]+)"/', $html, $match);

    foreach (explode(' ', $match[1]) as $id) {
        $this->assertStringContainsString('id="'.$id.'"', $html);
    }

    $this->assertStringContainsString('e-error', $match[1]);
    $this->assertStringContainsString('Bad email', $html);
});

test('a forced invalid points aria-describedby at the error only when it has a message', function () {
    $html = Blade::render('<tk:input name="a" id="a" invalid help="Hint" />');

    $this->assertStringContainsString('aria-invalid="true"', $html);
    $this->assertStringContainsString('aria-describedby="a-help"', $html);
    $this->assertStringNotContainsString('a-error', $html);

    $html = Blade::render('<tk:input name="b" id="b" invalid error:message="Custom" />');

    $this->assertStringContainsString('aria-describedby="b-error"', $html);
    $this->assertStringContainsString('id="b-error"', $html);
    $this->assertStringContainsString('Custom', $html);
});

test('field group is described by its help', function () {
    $html = Blade::render('<tk:field.group label="Phone" help="Include the area code"><tk:input name="ddd" /></tk:field.group>');
    $helpOnly = Blade::render('<tk:field.group help="Include the area code"><tk:input name="ddd" /></tk:field.group>');

    foreach ([$html, $helpOnly] as $group) {
        $this->assertStringContainsString('role="group"', $group);
        preg_match('/aria-describedby="([^"]+-help)"/', $group, $match);
        $this->assertNotEmpty($match);
        $this->assertStringContainsString('id="'.$match[1].'"', $group);
    }

    $this->assertStringContainsString('role="group"', Blade::render('<tk:field.group label="0"><tk:input name="x" /></tk:field.group>'));
});

test('field group renders the errors of unlabeled children below its row', function () {
    View::share('errors', (new ViewErrorBag)
        ->put('default', new MessageBag(['email' => ['Bad email']]))
        ->put('login', new MessageBag(['code' => ['Bad code']])));

    $html = Blade::render('<tk:field.group prefix="https://"><tk:input name="email" id="e" :label="false" /><tk:input name="code" bag="login" id="c" :label="false" /><tk:button>Go</tk:button></tk:field.group>');

    preg_match('/<div[^>]*tallkit-field-group[^>]*>(.*?)<\/button>\s*<\/div>(.*)$/s', $html, $parts);
    $this->assertCount(3, $parts);
    $this->assertStringNotContainsString('data-tallkit-error', $parts[1]);
    $this->assertMatchesRegularExpression('/id="e-error".*Bad email.*id="c-error".*Bad code/s', $parts[2]);
    $this->assertStringContainsString('aria-describedby="e-error"', $parts[1]);
    $this->assertStringContainsString('aria-describedby="c-error"', $parts[1]);

    $alone = Blade::render('<tk:input name="email" id="e3" :label="false" />');
    $this->assertStringContainsString('id="e3-error"', $alone);
    $this->assertStringContainsString('aria-describedby="e3-error"', $alone);
});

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

test('terms drop unsafe urls', function () {
    $html = Blade::render('<tk:terms.acceptance name="terms" terms-of-service="javascript:alert(1)" privacy-policy="/privacy" />');

    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringContainsString('href="/privacy"', $html);
});

test('clearable label zero has no tooltip', function () {
    $this->assertStringNotContainsString('Clear input', Blade::render('<tk:clearable label="0" />'));
});

test('error announces itself when inserted later', function () {
    $html = Blade::render('<tk:error message="Required" />');

    $this->assertStringContainsString('$tk.announce($el.textContent.trim())', $html);
});

test('display renders the value in an output labelled by the field', function () {
    $html = Blade::render('<tk:display label="Total" value="A & B" id="total" display:class="xx-output" />');

    $this->assertMatchesRegularExpression('/<label[^>]*for="total"[^>]*>\s*<span[^>]*>\s*Total/', $html);
    $this->assertMatchesRegularExpression('/<output\s+tabindex="0"\s+id="total"[^>]*'.TALLKit::dataKey('display').'[^>]*class="[^"]*xx-output[^"]*"[^>]*>A &amp; B<\/output>/', $html);
});

test('display falls back to the slot without a value', function () {
    $this->assertMatchesRegularExpression('/<output[^>]*>Slot<\/output>/', Blade::render('<tk:display label="Status">Slot</tk:display>'));
});

test('display with a class moves the box to a wrapper', function () {
    $html = Blade::render('<tk:display value="1" class="xx-box" />');

    $this->assertMatchesRegularExpression('/<div[^>]*xx-box[^>]*>.*<output[^>]*>1<\/output>/s', $html);
    $this->assertDoesNotMatchRegularExpression('/<output[^>]*xx-box/', $html);
});

test('field group suffix renders after the control', function () {
    $html = Blade::render('<tk:field.group suffix=".com" suffix:class="xx-suffix"><tk:input name="domain" /></tk:field.group>');

    $this->assertMatchesRegularExpression('/<input[^>]*name="domain".*<span '.TALLKit::dataKey('input-group-suffix').'="[^"]*" > <span > \.com <\/span> <\/span>/', tags($html));
    $this->assertMatchesRegularExpression('/<span\s+class="[^"]*xx-suffix[^"]*"\s+'.TALLKit::dataKey('input-group-suffix').'/', $html);
    $this->assertStringContainsString('rounded-e-lg border-e', $html);
});

test('error group lists the errors of a bag in a danger alert', function () {
    View::share('errors', (new ViewErrorBag)
        ->put('default', new MessageBag(['name' => ['Name is required'], 'email' => ['Email <b>bad</b>']]))
        ->put('login', new MessageBag(['user' => ['Login failed']])));

    $html = Blade::render('<tk:error.group title="Fix these" />');

    $this->assertMatchesRegularExpression('/role="alert"/', $html);
    $this->assertMatchesRegularExpression('/Fix these.*<li[^>]*>.*Name is required.*<li[^>]*>.*Email &lt;b&gt;bad&lt;\/b&gt;/s', $html);
    $this->assertStringNotContainsString('Login failed', $html);
    $this->assertStringContainsString('Login failed', Blade::render('<tk:error.group bag="login" />'));
});

test('error group renders nothing without errors', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['name' => ['Required']])));

    $this->assertSame('', trim(Blade::render('<tk:error.group bag="other" />')));
});

test('inline field marks its alignment for the layout', function () {
    $this->assertStringContainsString('data-tallkit-field-inline="justify-right"', Blade::render('<tk:field inline align="justify-right">x</tk:field>'));
    $this->assertStringContainsString('data-tallkit-field-inline=""', Blade::render('<tk:field inline>x</tk:field>'));
    $this->assertStringNotContainsString('data-tallkit-field-inline', Blade::render('<tk:field>x</tk:field>'));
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

test('a range binds each end to its own key', function () {
    $html = Blade::render('<tk:range wire:model.live="price" label="Price" min="0" />');

    $this->assertStringContainsString('wire:model.live="price.from"', $html);
    $this->assertStringContainsString('wire:model.live="price.to"', $html);
    $this->assertSame(2, substr_count($html, 'min="0"'));
    $this->assertMatchesRegularExpression('/<legend[^>]*>\s*Price\s*<\/legend>/', $html);

    $plain = Blade::render('<tk:range name="age" :value="[\'from\' => 18]" to:max="120" />');
    $this->assertMatchesRegularExpression('/name="age\[from\]"[^>]*value="18"/', $plain);
    $this->assertMatchesRegularExpression('/name="age\[to\]"[^>]*max="120"/', $plain);
    $this->assertStringContainsString('x-data="money(', Blade::render('<tk:range wire:model="price" type="money" />'));
});

test('a rating is a group of radios, one per star', function () {
    $html = Blade::render('<tk:rating name="score" label="Score" value="3" clearable />');

    $this->assertSame(5, substr_count($html, 'type="radio"'));
    $this->assertMatchesRegularExpression('/value="3"[^>]*checked|checked[^>]*value="3"/', $html);
    $this->assertStringContainsString('aria-label="1 of 5"', $html);
    $this->assertStringContainsString('rating(', $html);
    $this->assertStringContainsString('tallkit-color-yellow text-(--tallkit-400)', $html);
    $this->assertSame(5, preg_match_all('/<input[^>]*type="radio"[^>]*required/', Blade::render('<tk:rating name="s" required />')));

    $readonly = Blade::render('<tk:rating :value="3.5" readonly />');
    $this->assertStringContainsString('role="img"', $readonly);
    $this->assertStringContainsString('aria-label="3.5 of 5"', $readonly);
    $this->assertStringNotContainsString('type="radio"', $readonly);
});

test('the inline and document upload variants render their own layouts', function () {
    $inline = Blade::render('<tk:upload name="file" variant="inline" label="File" />');
    $this->assertStringContainsString('No file selected', $inline);
    $this->assertStringContainsString('tallkit-control-surface', $inline);

    $document = Blade::render('<tk:upload name="doc" variant="document" label="Contract" />');
    $this->assertMatchesRegularExpression('/<label[^>]*class="[^"]*sr-only[^"]*"[^>]*>|<label[^>]*sr-only/', $document);
    $this->assertStringContainsString('Pending', $document);
    $this->assertStringContainsString('Replace', $document);
});

test('a phone field has a country select and a tel input bound through its own model', function () {
    $html = Blade::render('<tk:phone wire:model="phone" label="Phone" country="br" :countries="[\'br\', \'pt\']" />');

    $this->assertStringContainsString('x-modelable="value"', $html);
    $this->assertStringContainsString('wire:model="phone"', $html);
    $this->assertStringContainsString('type="tel"', $html);
    $this->assertSame(2, preg_match_all('/<option\s/', $html));
    $this->assertMatchesRegularExpression('/<option\s+value="br"\s+selected/', $html);
    $this->assertStringContainsString('aria-label="Country"', $html);
    $this->assertMatchesRegularExpression('/<select[^>]*\sdisabled[\s>]/', Blade::render('<tk:phone name="p" readonly />'));
    $this->assertDoesNotMatchRegularExpression('/<select[^>]*\sdisabled[\s>]/', $html);
});

test('a datetime picker joins a date picker and a time picker', function () {
    $html = Blade::render('<tk:datetime-picker name="at" label="Starts at" value="2026-12-01 09:30" />');

    $this->assertStringContainsString('x-data="datetimePicker(', $html);
    $this->assertStringContainsString('2026-12-01 09:30', $html);
    $this->assertStringContainsString('data-tallkit-date-picker', $html);
    $this->assertStringContainsString('data-tallkit-time-picker', $html);
    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+name="at"/', $html);

    $range = Blade::render('<tk:datetime-picker name="stay" range value="2026-12-01 14:00/2026-12-05 11:00" />');
    $this->assertStringContainsString('\u0022range\u0022:true', $range);
    $this->assertSame(2, substr_count($range, 'data-tallkit-time-picker="data-tallkit-time-picker"'));
    $this->assertStringContainsString('2026-12-01 14:00', $range);
    $this->assertStringContainsString('2026-12-05 11:00', $range);

    $readonly = preg_replace('/class="[^"]*"/', '', Blade::render('<tk:datetime-picker name="at" readonly />'));
    $this->assertSame(2, preg_match_all('/<input[^>]*\sreadonly[\s>=]/', $readonly));
    $this->assertDoesNotMatchRegularExpression('/<fieldset[^>]*\sreadonly/', $readonly);
});

test('a creatable combobox renders the create button', function () {
    $html = Blade::render('<tk:combobox name="tags" multiple trigger="input" creatable :options="[\'a\' => \'A\']" />');

    $this->assertStringContainsString('data-tallkit-combobox-create', $html);
    $this->assertStringContainsString('\u0022creatable\u0022:true', $html);
    $this->assertStringNotContainsString('data-tallkit-combobox-create', Blade::render('<tk:combobox name="t" :options="[\'a\' => \'A\']" />'));
});

test('form actions ends the form with its submit button, the cancel link and the slot, sticky by default', function () {
    $html = Blade::render('<tk:form action="/x"><tk:input name="a" /><tk:form.actions label="Save" icon="check" cancel="/back" submit:class="save" cancel:label="Back"><tk:button>Draft</tk:button></tk:form.actions></tk:form>');

    $this->assertMatchesRegularExpression('/<div\s+x-data="formActions"\s+wire:ignore.self=""\s+data-tallkit-form-actions="data-tallkit-form-actions"\s+class="sticky -bottom-px\b[^"]*data-stuck:bg-white[^"]*dark:data-stuck:bg-zinc-900/', $html);
    $this->assertMatchesRegularExpression('/Draft.*<a[^>]*aria-label="Back"[^>]*href="\/back".*<button[^>]*class="[^"]*\bsave"[^>]*aria-label="Save"[^>]*type="submit"[^>]*data-tallkit-button-loading/s', $html);
    $this->assertStringContainsString('data-tallkit-icon', $html);
    $this->assertSame(1, substr_count($html, 'type="submit"'));
});

test('form actions with a bare cancel closes the modal it sits in and stacks on small screens', function () {
    $html = Blade::render('<tk:form.actions cancel label="Save" cancel:label="Back" />');

    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Back"[^>]*data-tallkit-modal-close/s', $html);
    $this->assertStringNotContainsString('<a', $html);
    $this->assertStringContainsString('max-sm:flex-col-reverse', $html);
    $this->assertStringNotContainsString('max-sm:flex-col-reverse', Blade::render('<tk:form.actions cancel="/back" />'));
});

test('form actions without a cancel url or sticky has only the submit button in a plain row', function () {
    $html = Blade::render('<tk:form.actions :sticky="false" />');

    $this->assertStringNotContainsString('x-data', $html);
    $this->assertStringNotContainsString('sticky', $html);
    $this->assertStringNotContainsString('<a', $html);
    $this->assertStringContainsString('aria-label="Send"', $html);
});
