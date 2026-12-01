<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;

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

test('autocomplete list is named by the label', function () {
    $html = Blade::render('<tk:autocomplete name="city" label="City" :options="[\'Rio\', \'Recife\']" />');

    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);

    $this->assertNotEmpty($match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);
});

test('color picker input class does not leak', function () {
    $html = Blade::render('<tk:color-picker name="c" input:class="xx-in" />');

    $this->assertStringContainsString('xx-in', $html);
    $this->assertStringNotContainsString('input:class=', $html);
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

test('option labels are escaped', function () {
    $html = Blade::render('<tk:autocomplete name="x" :options="[\'<img src=x onerror=alert(1)>\']" />');

    $this->assertStringNotContainsString('<img src=x', $html);
});
