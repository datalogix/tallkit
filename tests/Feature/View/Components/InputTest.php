<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;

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
