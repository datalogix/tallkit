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
