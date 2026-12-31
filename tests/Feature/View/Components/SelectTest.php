<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

enum InputComponentsStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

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

test('select option and placeholder keep a translated label and translate a key once', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render(<<<'BLADE'
        <tk:select name="s" :placeholder="TALLKit::translated('Tom\'s & co')">
            <tk:select.option :label="TALLKit::translated('A')" value="1" />
            <tk:select.option label="A" value="2" />
        </tk:select>
        BLADE);

    $this->assertStringContainsString('Tom&#039;s &amp; co', $html);
    $this->assertStringNotContainsString('&amp;#039;', $html);
    $this->assertStringNotContainsString('{}', $html);
    $this->assertMatchesRegularExpression('/value="1"[^>]*>\s*A\s*</', $html);
    $this->assertMatchesRegularExpression('/value="2"[^>]*>\s*B\s*</', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('radio translates a caller aria-label once', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render('<tk:radio name="r" aria-label="A" />');

    $this->assertStringContainsString('aria-label="B"', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('select placeholder uses the field placeholder colors', function () {
    $html = Blade::render('<tk:select :options="[1]" />');

    $this->assertStringContainsString('has-[option.placeholder:checked]:tallkit-placeholder-text', $html);
});
