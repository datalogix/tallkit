<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

enum InputComponentsStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

function withoutClasses(string $html): string
{
    return preg_replace('/\sclass="[^"]*"/', '', $html);
}

test('old input does not overwrite checkbox and radio values', function () {
    withOldInput(['roles' => ['admin', 'editor'], 'plan' => 'free']);

    $checkbox = withoutClasses(Blade::render('<tk:input type="checkbox" name="roles[]" value="viewer" />'));
    $radios = withoutClasses(Blade::render('<tk:input type="radio" name="plan" value="pro" /><tk:input type="radio" name="plan" value="free" />'));

    $this->assertStringContainsString('value="viewer"', $checkbox);
    $this->assertStringContainsString('value="pro"', $radios);
    $this->assertStringContainsString('value="free"', $radios);
});

test('enum and collection values select their options', function () {
    $options = InputComponentsStatus::class;
    $value = InputComponentsStatus::Published;

    $select = withoutClasses(Blade::render('<tk:select name="s" :$options :$value />', compact('options', 'value')));
    $multiple = withoutClasses(Blade::render('<tk:select name="t" multiple :options="[1 => \'A\', 2 => \'B\']" :value="collect([2])" />'));
    $radio = withoutClasses(Blade::render('<tk:radio.group name="r" :$options :$value />', compact('options', 'value')));
    $checkbox = withoutClasses(Blade::render('<tk:checkbox.group name="c" :$options :value="[$value]" />', compact('options', 'value')));
    Blade::render('<tk:combobox name="cb" :$options :$value />', compact('options', 'value'));

    $this->assertMatchesRegularExpression('/<option(?=[^>]*\sselected)(?=[^>]*value="published")/', $select);
    $this->assertMatchesRegularExpression('/<option(?=[^>]*\sselected)(?=[^>]*value="2")/', $multiple);
    $this->assertMatchesRegularExpression('/<input(?=[^>]*\schecked)(?=[^>]*value="published")/', $radio);
    $this->assertMatchesRegularExpression('/<input(?=[^>]*\schecked)(?=[^>]*value="published")/', $checkbox);
});

test('option labels are escaped', function () {
    $html = Blade::render('<tk:checkbox.group name="x" :options="[\'a\' => \'<script>x</script>\']" />');

    $this->assertStringNotContainsString('<script>x', $html);
});

test('composer slot is escaped once and required reaches the textarea', function () {
    $html = Blade::render('<tk:composer name="m" required>{{ $d }}</tk:composer>', ['d' => 'a & b "q"']);

    $this->assertStringNotContainsString('&amp;amp;', $html);
    $this->assertMatchesRegularExpression('/<textarea[^>]*\srequired/', withoutClasses($html));
    $this->assertDoesNotMatchRegularExpression('/role="group"[^>]*\srequired/', withoutClasses($html));
});

test('password takes its name from wire model', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['form.password' => ['Wrong']])));

    $html = Blade::render('<tk:password wire:model="form.password" />');

    $this->assertStringContainsString('aria-invalid="true"', $html);
    $this->assertStringContainsString('Wrong', $html);
});

test('classes go where the docs say', function () {
    $otp = Blade::render('<tk:otp class="xx-row" />');
    $slider = Blade::render('<tk:slider class="xx-box" name="v" />');
    $toggle = Blade::render('<tk:toggle class="xx-button" label="B" />');

    $this->assertSame(1, substr_count($otp, 'xx-row'));
    $this->assertSame(1, substr_count($slider, 'xx-box'));
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="range"[^>]*xx-box/', $slider);
    $this->assertMatchesRegularExpression('/<label[^>]*xx-button/', $toggle);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*xx-button/', $toggle);
});

test('groups mark their boxes invalid from their bag', function () {
    View::share('errors', (new ViewErrorBag)->put('login', new MessageBag(['perms' => ['Pick one']])));

    $html = Blade::render('<tk:checkbox.group name="perms" bag="login" :options="[\'a\' => \'A\']" />');

    $this->assertStringContainsString('Pick one', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*aria-invalid="true"/', withoutClasses($html));
});

test('zero is content', function () {
    $this->assertStringContainsString('placeholder="0"', Blade::render('<tk:input name="q" placeholder="0" />'));
    $this->assertStringContainsString('placeholder="0"', Blade::render('<tk:textarea name="q" placeholder="0" />'));
    $this->assertStringNotContainsString('aria-label="Toggle"', Blade::render('<tk:toggle label="0" />'));
});

test('otp is labelled by its label and custom boxes are numeric', function () {
    $html = Blade::render('<tk:otp name="code" id="c" label="Code" />');
    $custom = Blade::render('<tk:otp name="code"><tk:otp.input /><tk:otp.input /></tk:otp>');

    $this->assertStringContainsString('aria-labelledby="c-label"', $html);
    $this->assertStringContainsString('id="c-label"', $html);
    $this->assertStringNotContainsString('alphanumeric', $custom);
});

test('otp gives autofocus to its first box only', function () {
    $html = Blade::render('<tk:otp name="code" autofocus />');
    $grouped = Blade::render('<tk:otp name="code" format="999-999" autofocus />');

    $this->assertSame(1, substr_count($html, 'autofocus='));
    $this->assertSame(1, substr_count($grouped, 'autofocus='));
    $this->assertMatchesRegularExpression('/<input(?=[^>]*autofocus=)(?=[^>]*aria-label="Digit 1 of 6")[^>]*>/', withoutClasses($html));
});

test('checkbox indeterminate init is a default', function () {
    $html = Blade::render('<tk:checkbox indeterminate x-init="mine()" />');

    $this->assertSame(1, substr_count($html, 'x-init='));
    $this->assertStringContainsString('x-init="mine()"', $html);
});

test('state labels are hidden and the name stays', function () {
    $switch = Blade::render('<tk:switch label="Notify" label-on="On" label-off="Off" />');
    $toggle = Blade::render('<tk:toggle label="Favorite" label-on="Favorited" label-off="Favorite" />');

    $this->assertStringContainsString('aria-label="Notify"', $switch);
    $this->assertMatchesRegularExpression('/<label[^>]*aria-hidden="true"/', withoutClasses($switch));
    $this->assertStringContainsString('aria-label="Favorite"', $toggle);
    $this->assertSame(2, substr_count(withoutClasses($toggle), 'aria-hidden="true"') - substr_count(withoutClasses(Blade::render('<tk:toggle label="Favorite" />')), 'aria-hidden="true"'));
});

test('a switch with state labels names itself from the text of a label slot', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:switch label-on="On" label-off="Off">
            <x-slot:label>Notify <b>me</b></x-slot:label>
        </tk:switch>
        BLADE);

    $this->assertStringContainsString('aria-label="Notify me"', $html);
});

test('money picks the currency of the locale written with a hyphen or an underscore', function (string $locale, string $symbol) {
    app()->setLocale($locale);

    $this->assertStringContainsString($symbol, Blade::render('<tk:money name="price" />'));
})->with([
    ['pt_BR', 'R$'],
    ['pt-BR', 'R$'],
    ['en-US', '$'],
    ['en_GB', '£'],
    ['ja', '¥'],
]);

test('checkbox all is an indeterminate checkbox bound to its group', function () {
    $html = Blade::render('<tk:checkbox.all group="roles" />');

    $this->assertMatchesRegularExpression('/<div\s+x-data="checkboxAll\(JSON.parse\(\'\{\\\\u0022group\\\\u0022:\\\\u0022roles\\\\u0022\}\'\)\)"\s+'.TALLKit::dataKey('check-all').'/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*x-init="\$el.indeterminate = true"/', withoutClasses($html));
    $this->assertStringContainsString('Mark all', $html);
});

test('switch all is a switch bound to its group', function () {
    $html = Blade::render('<tk:switch.all group="perms" label="Everything" />');

    $this->assertMatchesRegularExpression('/<div\s+x-data="switchAll\(JSON.parse\(\'\{\\\\u0022group\\\\u0022:\\\\u0022perms\\\\u0022\}\'\)\)"\s+'.TALLKit::dataKey('check-all').'/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*role="switch"/', withoutClasses($html));
    $this->assertStringContainsString('Everything', $html);
    $this->assertStringNotContainsString('Mark all', $html);
});

test('otp groups and separator split the inputs', function () {
    $html = withoutClasses(Blade::render('<tk:otp name="code"><tk:otp.group><tk:otp.input /><tk:otp.input /></tk:otp.group><tk:otp.separator /><tk:otp.group><tk:otp.input /></tk:otp.group></tk:otp>'));

    $this->assertSame(3, substr_count($html, 'maxlength="1"'));
    $this->assertMatchesRegularExpression('/<div[^>]*>\s*<input[^>]*maxlength="1"[^>]*>\s*<input[^>]*maxlength="1"[^>]*>\s*<\/div>\s*<p[^>]*aria-hidden="true"[^>]*>\s*—\s*<\/p>\s*<div[^>]*>\s*<input/', $html);
});

test('otp separator takes a custom label', function () {
    $html = withoutClasses(Blade::render('<tk:otp name="code"><tk:otp.input /><tk:otp.separator label="-" /><tk:otp.input /></tk:otp>'));

    $this->assertMatchesRegularExpression('/<p[^>]*aria-hidden="true"[^>]*>\s*-\s*<\/p>/', $html);
    $this->assertStringNotContainsString('—', $html);
});

test('slider ticks carry their value and a mark without a label', function () {
    $html = withoutClasses(Blade::render('<tk:slider name="v"><tk:slider.tick value="0" label="Min" /><tk:slider.tick value="50" /></tk:slider>'));

    $this->assertMatchesRegularExpression('/data-value="0" '.TALLKit::dataKey('slider-tick').'[^>]*>\s*Min\s*</', $html);
    $this->assertMatchesRegularExpression('/data-value="50" '.TALLKit::dataKey('slider-tick').'[^>]*>\s*<span><\/span>/', $html);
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
