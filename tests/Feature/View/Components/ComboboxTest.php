<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

test('a creatable combobox renders the create button', function () {
    $html = Blade::render('<tk:combobox name="tags" multiple trigger="input" creatable :options="[\'a\' => \'A\']" />');

    $this->assertStringContainsString('data-tallkit-combobox-create', $html);
    $this->assertStringContainsString('\u0022creatable\u0022:true', $html);
    $this->assertStringNotContainsString('data-tallkit-combobox-create', Blade::render('<tk:combobox name="t" :options="[\'a\' => \'A\']" />'));
});

test('disabled multiple combobox does not submit or remove', function () {
    $html = tags(Blade::render('<tk:combobox name="t[]" multiple disabled trigger="input" :options="[\'a\' => \'A\']" />'));

    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="hidden")(?=[^>]*name="t\[\]")(?=[^>]*\sdisabled)/', $html);
    $this->assertMatchesRegularExpression('/:disabled="true"|\sdisabled="disabled"/', $html);
});

test('removing or clearing keeps the focus on the combobox', function () {
    $multiple = Blade::render('<tk:combobox name="t[]" multiple :options="[\'a\' => \'A\']" />');
    $single = Blade::render('<tk:combobox name="s" clearable :options="[\'a\' => \'A\']" />');

    $this->assertMatchesRegularExpression('/remove\(chosen\);\s*combobox\.focus\(\)/', $multiple);
    $this->assertMatchesRegularExpression('/clearValue\(\);\s*combobox\.focus\(\)/', $single);
});

test('combobox label zero names it and class stays off the hidden input', function () {
    $html = tags(Blade::render('<tk:combobox name="f" id="f" label="0" class="xx-box" :options="[\'a\' => \'A\']" />'));

    $this->assertStringContainsString('aria-labelledby="f-label"', $html);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="hidden"[^>]*xx-box/', Blade::render('<tk:combobox name="f" class="xx-box" :options="[\'a\' => \'A\']" />'));
});

test('combobox renders its options whatever the precompiler order', function () {
    $html = Blade::render('<tk:combobox name="f" :options="[\'a\' => \'A\', \'b\' => \'B\']" />');

    $this->assertStringNotContainsString('<tk:', $html);
    $this->assertSame(2, substr_count($html, 'role="option"'));
});

test('two comboboxes with the same values have distinct option ids', function () {
    Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:combobox name="a" :options="[1 => 'One', 2 => 'Two']" />
                    <tk:combobox name="b" :options="[1 => 'One', 2 => 'Two']" />
                </div>
            BLADE;
        }
    })->tap(function ($test) {
        preg_match_all('/<li(?=[^>]*role="option")[^>]*\sid="([^"]+)"/', $test->html(), $ids);
        preg_match_all('/<li(?=[^>]*role="option")[^>]*\swire:key="([^"]+)"/', $test->html(), $keys);

        $this->assertCount(4, $ids[1]);
        $this->assertCount(4, array_unique($ids[1]));
        $this->assertSame($ids[1], $keys[1]);
    });
});

test('combobox search box takes an id from the field, the same on every render', function () {
    $html = Blade::render('<tk:combobox name="country" :options="[\'br\' => \'Brazil\']" />');

    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="search")[^>]*\sid="tallkit-field-country-search"/', $html);
    $this->assertMatchesRegularExpression('/<input(?=[^>]*type="search")[^>]*\sid="box-search"/', Blade::render('<tk:combobox id="box" name="country" :options="[\'br\' => \'Brazil\']" />'));
});

test('combobox aria attributes name the combobox, not the hidden input', function (string $trigger) {
    $html = tags(Blade::render('<tk:combobox name="f" id="f" '.$trigger.' aria-label="Search" aria-describedby="f-extra" :options="[\'a\' => \'A\']" />'));

    $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*type="hidden")[^>]*aria-/', $html);
    $this->assertMatchesRegularExpression('/<(div|input)(?=[^>]*role="combobox")(?=[^>]*aria-label="Search")(?![^>]*aria-labelledby)(?=[^>]*aria-describedby="f-extra")/', $html);
})->with(['default' => '', 'input' => 'trigger="input"']);

test('combobox aria-labelledby beats the label id', function () {
    $html = tags(Blade::render('<tk:combobox name="f" id="f" label="Name" aria-labelledby="other" :options="[\'a\' => \'A\']" />'));

    $this->assertMatchesRegularExpression('/<div(?=[^>]*role="combobox")(?=[^>]*aria-labelledby="other")/', $html);
    $this->assertSame(1, substr_count($html, 'aria-labelledby="other"'));
});

test('a required combobox moves the check to the combobox', function () {
    $html = withoutClasses(Blade::render('<tk:combobox name="c" required :options="[\'a\' => \'Apple\']" />'));

    $this->assertDoesNotMatchRegularExpression('/type="hidden"[^>]*data-tallkit-required-message/', $html);
    $this->assertMatchesRegularExpression('/role="combobox"(?=[^>]*aria-required="true")(?=[^>]*data-tallkit-required-message="Fill in this field.")/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*data-tallkit-required-proxy[^>]*disabled/', withoutClasses(Blade::render('<tk:combobox name="c" :options="[\'a\' => \'Apple\']" />')));
    $this->assertStringContainsString('data-tallkit-required-proxy', $html);

    $input = withoutClasses(Blade::render('<tk:combobox name="c" required trigger="input" :options="[\'a\' => \'Apple\']" />'));

    $this->assertMatchesRegularExpression('/role="combobox"(?=[^>]*aria-required="true")(?=[^>]*data-tallkit-required-message)/s', $input);
    $this->assertStringNotContainsString('data-tallkit-required-proxy', $input);
});

test('combobox placeholder text uses the field placeholder colors', function () {
    foreach (['<tk:combobox :options="[1]" />', '<tk:combobox multiple :options="[1]" />'] as $tag) {
        $this->assertStringContainsString('tallkit-placeholder-text', Blade::render($tag));
    }
});

test('a single combobox sends null when cleared to a property that takes null', function () {
    Livewire::component('combobox-nullable-test', new class extends Component
    {
        public ?string $nullable = null;

        public string $text = '';

        public $untyped;

        public array $tags = [];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:combobox wire:model="nullable" :options="['a' => 'A']" />
                    <tk:combobox wire:model="text" :options="['a' => 'A']" />
                    <tk:combobox wire:model="untyped" :options="['a' => 'A']" />
                    <tk:combobox wire:model="tags" multiple :options="['a' => 'A']" />
                    <tk:combobox wire:model="missing" :options="['a' => 'A']" />
                </div>
                BLADE;
        }
    });

    $html = Livewire::test('combobox-nullable-test')->html();

    preg_match_all('/\\\\u0022nullable\\\\u0022:(true|false)/', $html, $flags);
    $this->assertSame(['true', 'false', 'true', 'false', 'false'], $flags[1]);
    $this->assertStringContainsString('\u0022nullable\u0022:false', Blade::render('<tk:combobox name="c" :options="[\'a\' => \'A\']" />'));
});

test('the disabled state follows the control in the browser, since the root is ignored by Livewire', function (string $trigger) {
    $html = Blade::render('<tk:combobox name="fruit" :trigger="$trigger" :options="[\'a\' => \'A\']" />', ['trigger' => $trigger ?: null]);

    $this->assertStringContainsString('aria-disabled:pointer-events-none', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-combobox-field[^>]*x-bind:disabled="disabled"|x-bind:disabled="disabled"[^>]*data-tallkit-combobox-field/s', $html);
    $this->assertMatchesRegularExpression('/x-bind:aria-disabled="disabled \? &#039;true&#039; : null"|:aria-disabled="disabled \? \'true\' : null"/', $html);
})->with(['button' => [''], 'input' => ['input']]);

test('the search inside the popup is expanded only while it is open, so the field with an icon has no ring at rest', function () {
    $html = Blade::render('<tk:combobox name="fruit" icon="mdi:fruit-cherries" :options="[\'a\' => \'A\']" />');

    $this->assertMatchesRegularExpression('/<input[^>]*x-bind:aria-expanded="opened \? &#039;true&#039; : &#039;false&#039;"[^>]*id="tallkit-field-fruit-search"|<input[^>]*id="tallkit-field-fruit-search"[^>]*x-bind:aria-expanded="opened/s', $html);
});

test('grouped options are exposed as groups named by their heading', function () {
    $html = Blade::render('<tk:combobox name="fruit" :options="[\'Red\' => [\'apple\' => \'Apple\'], \'Yellow\' => [\'banana\' => \'Banana\']]" />');

    preg_match_all('/<ul[^>]*role="group"[^>]*aria-labelledby="([^"]+)"|<ul[^>]*aria-labelledby="([^"]+)"[^>]*role="group"/s', $html, $groups);
    $ids = array_values(array_filter([...$groups[1], ...$groups[2]]));

    $this->assertCount(2, $ids);
    $this->assertMatchesRegularExpression('/<p[^>]*id="'.preg_quote($ids[0], '/').'"[^>]*>.*Red/sU', $html);
    $this->assertSame(2, substr_count($html, 'role="presentation"'));
    $this->assertDoesNotMatchRegularExpression('/role="listbox"[^>]*>\s*(<!--[^>]*-->\s*)*<p/s', $html);
});

test('the label of the button-like combobox is a span, since a label for can only point at a form control', function () {
    $this->assertMatchesRegularExpression('/<span[^>]*id="fruit-label"/', Blade::render('<tk:combobox name="fruit" id="fruit" label="Fruit" :options="[\'a\' => \'A\']" />'));
    $this->assertStringNotContainsString('for="fruit"', Blade::render('<tk:combobox name="fruit" id="fruit" label="Fruit" :options="[\'a\' => \'A\']" />'));
    $this->assertMatchesRegularExpression('/<label[^>]*for="fruit"/', Blade::render('<tk:combobox name="fruit" id="fruit" label="Fruit" trigger="input" :options="[\'a\' => \'A\']" />'));
});
