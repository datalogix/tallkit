<?php

namespace TALLKit\Tests\Feature\View\Components;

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

test('old input does not overwrite checkbox and radio values', function () {
    withOldInput(['roles' => ['admin', 'editor'], 'plan' => 'free']);

    $checkbox = withoutClasses(Blade::render('<tk:input type="checkbox" name="roles[]" value="viewer" />'));
    $radios = withoutClasses(Blade::render('<tk:input type="radio" name="plan" value="pro" /><tk:input type="radio" name="plan" value="free" />'));

    $this->assertStringContainsString('value="viewer"', $checkbox);
    $this->assertStringContainsString('value="pro"', $radios);
    $this->assertStringContainsString('value="free"', $radios);
});

test('zero is content', function () {
    $this->assertStringContainsString('placeholder="0"', Blade::render('<tk:input name="q" placeholder="0" />'));
    $this->assertStringContainsString('placeholder="0"', Blade::render('<tk:textarea name="q" placeholder="0" />'));
    $this->assertStringNotContainsString('aria-label="Toggle"', Blade::render('<tk:toggle label="0" />'));
});

test('input and textarea keep a static value inside livewire without wire:model', function () {
    Livewire::test(new class extends Component
    {
        public string $apiKey = 'pk_bound';

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:input name="api_key" value="pk_live_51HxQ2a8Kd" copyable />
                    <tk:input name="token">pk_slot_token</tk:input>
                    <tk:textarea name="notes" value="Static notes" />
                    <tk:input wire:model="apiKey" value="pk_ignored" />
                </div>
            BLADE;
        }
    })
        ->assertSeeHtml('value="pk_live_51HxQ2a8Kd"')
        ->assertSeeHtml('value="pk_slot_token"')
        ->assertSeeHtml('>Static notes</textarea>')
        ->assertDontSeeHtml('value="pk_ignored"');
});

test('input translates its label and placeholder once and keeps a translated one', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render(<<<'BLADE'
        <tk:input name="x" :label="TALLKit::translated('Tom\'s & co')" :placeholder="TALLKit::translated('A')" />
        BLADE);

    $this->assertStringContainsString('>Tom&#039;s &amp; co<', $html);
    $this->assertStringNotContainsString('&amp;#039;', $html);
    $this->assertStringContainsString('placeholder="A"', $html);

    $html = Blade::render('<tk:input name="y" label="A" placeholder="A" />');

    $this->assertStringContainsString('placeholder="B"', $html);
    $this->assertStringContainsString('>B<', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('textarea translates a caller aria-label and keeps a translated placeholder', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render(<<<'BLADE'
        <tk:textarea name="t" aria-label="A" :placeholder="TALLKit::translated('A')" />
        BLADE);

    $this->assertStringContainsString('aria-label="B"', $html);
    $this->assertStringContainsString('placeholder="A"', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('a labeled input renders its tk:error only when it has a message', function () {
    TALLKit::partialMock()->shouldReceive('errorMessage')->never();

    $this->assertStringNotContainsString('email-error', Blade::render('<tk:input name="email" id="email" label="Email" />'));
});

test('a labeled input with an error renders its tk:error', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['email' => ['Bad email']])));
    TALLKit::partialMock()->shouldReceive('errorMessage')->once()->passthru();

    $this->assertStringContainsString('id="email-error"', Blade::render('<tk:input name="email" id="email" label="Email" />'));
    $this->assertStringContainsString('id="custom-error"', Blade::render('<tk:input name="custom" id="custom" label="Custom" error:message="Custom" />'));
});

test('a prefix and a suffix render the group row around the control, with its size and classes', function () {
    $html = Blade::render('<tk:input name="price" prefix="$" suffix="USD" size="xl" group:class="xx-group" prefix:class="xx-prefix" />');

    expect($html)->toContain('<div class="tallkit-field-group [--tallkit-group-radius:var(--radius-xl)] xx-group">')
        ->toMatch('/<span\s+class="[^"]*xx-prefix"\s+data-tallkit-input-group-prefix/')
        ->not->toContain('role="group"')
        ->and(tags($html))->toMatch('/<\/label> <div> <span data-tallkit-input-group-prefix="[^"]*" ><span >\$<\/span><\/span> <input [^>]*name="price"[^>]*> <span data-tallkit-input-group-suffix="[^"]*" ><span >USD<\/span><\/span> <\/div> <\/div>/');

    $slot = Blade::render('<tk:input name="phone" size="sm"><x-slot:prefix><b>+55</b></x-slot:prefix></tk:input>');

    expect($slot)->toContain('[--tallkit-group-radius:var(--radius-md)]')
        ->and(tags($slot))->toContain('data-tallkit-input-group-prefix="data-tallkit-input-group-prefix" ><span ><b>+55</b></span></span>')
        ->and(Blade::render('<tk:input name="x" prefix="<i>a</i>" />'))->toContain('&lt;i&gt;a&lt;/i&gt;');
});

test('a translated clearable or copyable text is the button label', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:input name="q" :clearable="TALLKit::translated('Limpar busca')" :copyable="TALLKit::translated('Copiar &amp; colar')" />
    BLADE);

    $this->assertMatchesRegularExpression('/x-data="clearable\(null\)"(?:[^>"]|"[^"]*")*>.*Limpar busca<\/button>/s', $html);
    $this->assertMatchesRegularExpression('/x-data="copyable\([^"]*"(?:[^>"]|"[^"]*")*>.*Copiar &amp;amp; colar<\/span>/s', $html);
    $this->assertStringNotContainsString('aria-label="Limpar busca"', $html);
});

test('input stepper adds decrease and increase buttons to a number input', function () {
    $html = Blade::render('<tk:input name="quantity" stepper min="0" max="10" step="0.5" value="2" />');

    $this->assertMatchesRegularExpression('/<input[^>]*type="number"[^>]*min="0"[^>]*max="10"[^>]*step="0.5"/', $html);
    $this->assertStringContainsString('[&::-webkit-inner-spin-button]:appearance-none', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*x-data="inputStepper\(\)"[^>]*'.TALLKit::dataKey('input-stepper').'/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Decrease"[^>]*tabindex="-1"[^>]*'.TALLKit::dataKey('input-decrease').'.*<button[^>]*aria-label="Increase"[^>]*tabindex="-1"[^>]*'.TALLKit::dataKey('input-increase').'/s', $html);
    $this->assertStringContainsString('data-tallkit-field-control-append', $html);

    $this->assertStringNotContainsString('inputStepper', Blade::render('<tk:input name="quantity" type="number" />'));
    $this->assertStringNotContainsString('appearance-none', Blade::render('<tk:input name="quantity" type="number" />'));
});

test('input stepper makes the input a number unless a type is given', function () {
    $this->assertMatchesRegularExpression('/<input[^>]*type="number"/', Blade::render('<tk:input name="email" stepper />'));
    $this->assertMatchesRegularExpression('/<input[^>]*type="text"[^>]*inputmode/', Blade::render('<tk:input name="code" type="text" inputmode="decimal" stepper />'));
});

test('input stepper buttons take the stepper prefixes and translate their labels', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:input name="quantity" stepper size="lg" stepper:class="gap-2" stepper:increase:class="increase-class" stepper:decrease:data-test="down" />');

    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*gap-2/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*increase-class[^>]*aria-label="Aumentar"/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Diminuir"[^>]*data-test="down"/', $html);
    $this->assertStringNotContainsString('stepper:', $html);
    $this->assertStringNotContainsString('increase:', $html);
});

test('input stepper keeps the other extras and the livewire binding', function () {
    Livewire::component('input-stepper-test', new class extends Component
    {
        public int $quantity = 3;

        public function render()
        {
            return '<div><tk:input wire:model.live="quantity" stepper clearable /></div>';
        }
    });

    Livewire::test('input-stepper-test')
        ->assertSeeHtml('wire:model.live="quantity"')
        ->assertSeeHtml('x-data="clearable(')
        ->assertSeeHtml('x-data="inputStepper()"')
        ->set('quantity', 4)
        ->assertSet('quantity', 4);
});

test('an empty aria-label keeps the label from the name and does not render', function () {
    $html = Blade::render('<tk:input name="email" aria-label="" />');

    $this->assertStringContainsString('>Email<', withoutClasses($html));
    $this->assertStringNotContainsString('aria-label=""', $html);
});
