<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use TALLKit\Facades\TALLKit;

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

test('field group suffix renders after the control', function () {
    $html = Blade::render('<tk:field.group suffix=".com" suffix:class="xx-suffix"><tk:input name="domain" /></tk:field.group>');

    $this->assertMatchesRegularExpression('/<input[^>]*name="domain".*<span '.TALLKit::dataKey('input-group-suffix').'="[^"]*" ><span >\.com<\/span><\/span>/', tags($html));
    $this->assertMatchesRegularExpression('/<span\s+class="[^"]*xx-suffix[^"]*"\s+'.TALLKit::dataKey('input-group-suffix').'/', $html);
    $this->assertStringContainsString('rounded-e-lg border-e', $html);
});

test('inline field marks its alignment for the layout', function () {
    $this->assertStringContainsString('data-tallkit-field-inline="justify-right"', Blade::render('<tk:field inline align="justify-right">x</tk:field>'));
    $this->assertStringContainsString('data-tallkit-field-inline=""', Blade::render('<tk:field inline>x</tk:field>'));
    $this->assertStringNotContainsString('data-tallkit-field-inline', Blade::render('<tk:field>x</tk:field>'));
});

test('field group errors stay with the nearest group, also from a field in its prefix slot', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['a' => ['Bad a'], 'b' => ['Bad b'], 'c' => ['Bad c']])));

    $html = Blade::render(<<<'BLADE'
        <tk:field.group>
            <x-slot:prefix><tk:input name="c" id="c" :label="false" /></x-slot:prefix>
            <tk:input name="a" id="a" :label="false" />
            <tk:field.group suffix="!"><tk:input name="b" id="b" :label="false" /></tk:field.group>
        </tk:field.group>
        BLADE);

    foreach (['a', 'b', 'c'] as $name) {
        $this->assertSame(1, substr_count($html, 'id="'.$name.'-error"'));
    }

    // The inner group's error comes right after the inner row, the outer ones after the outer row.
    $this->assertMatchesRegularExpression('/>!<\/span><\/span>\s*<\/div>\s*<div[^>]*id="b-error".*id="c-error".*id="a-error"/s', $html);
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('field group size reaches a button in it', function () {
    $group = Blade::render('<tk:field.group size="lg"><tk:input name="q" /><tk:button>Go</tk:button></tk:field.group>');
    $button = Blade::render('<tk:button size="lg">Go</tk:button>');

    preg_match('/<button\s+class="([^"]*)"/', $group, $inGroup);
    preg_match('/<button\s+class="([^"]*)"/', $button, $alone);
    $this->assertSame($alone[1], $inGroup[1]);
});

test('field group takes the errors of its direct children only', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['phone' => ['Bad phone'], 'note' => ['Bad note']])));

    $html = Blade::render(<<<'BLADE'
        <tk:field.group label="Contact">
            <tk:input name="phone" id="phone" :label="false" />
            <tk:dropdown>
                <tk:input name="note" id="note" :label="false" />
            </tk:dropdown>
        </tk:field.group>
        BLADE);

    $this->assertSame(1, substr_count($html, 'id="note-error"'));
    // The note's error stays in the dropdown, inside the row; the phone's goes under the row.
    $this->assertMatchesRegularExpression('/id="note-error".*id="phone-error"/s', $html);
    $this->assertStringContainsString('aria-describedby="note-error"', $html);
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('field group takes the errors of its direct children only, also through an included view or an app component', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['a' => ['Bad a'], 'b' => ['Bad b']])));
    View::addLocation(__DIR__.'/../views');
    Blade::anonymousComponentPath(__DIR__.'/../views', 'tkviewtest');

    foreach (["@include('field-group-dropdown')", '<x-tkviewtest::field-group-dropdown />'] as $part) {
        $html = Blade::render('<tk:field.group>'.$part.'<tk:input name="b" id="b" :label="false" /></tk:field.group>');

        // a stays in the dropdown, before b's control; b's error goes under the row.
        $this->assertMatchesRegularExpression('/id="a-error".*name="b".*id="b-error"/s', $html, $part);
        $this->assertSame(1, substr_count($html, 'id="a-error"'), $part);
    }

    foreach (["@include('field-group-input')", '<x-tkviewtest::field-group-input />', '<x-tkviewtest::wrapper><tk:input name="b" id="b" :label="false" /></x-tkviewtest::wrapper>'] as $part) {
        $html = Blade::render('<tk:field.group>'.$part.'<tk:input name="a" id="a" :label="false" /></tk:field.group>');

        // An included view and the view of a direct child give the group their errors; a component's slot doesn't.
        $deferred = ! str_contains($part, 'wrapper');
        $this->assertMatchesRegularExpression($deferred ? '/name="a".*id="b-error"/s' : '/id="b-error".*name="a"/s', $html, $part);
    }

    // A field whose own view or slot holds components still gives the group its error.
    $html = Blade::render('<tk:field.group><tk:select name="a" id="a" :label="false"><option>1</option><tk:select.option value="2" /></tk:select><tk:input type="checkbox" name="b" id="b" :label="false" /><tk:button>Go</tk:button></tk:field.group>');
    $this->assertMatchesRegularExpression('/<\/button>.*id="a-error".*id="b-error"/s', $html);

    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('field group inside a component inside a field group keeps its own scope', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['a' => ['Bad a'], 'b' => ['Bad b']])));

    $html = Blade::render(<<<'BLADE'
        <tk:field.group>
            <tk:input name="a" id="a" :label="false" />
            <tk:dropdown>
                <tk:field.group suffix="!"><tk:input name="b" id="b" :label="false" /></tk:field.group>
            </tk:dropdown>
        </tk:field.group>
        BLADE);

    $this->assertMatchesRegularExpression('/>!<\/span><\/span>\s*<\/div>\s*<div[^>]*id="b-error".*id="a-error"/s', $html);
    $this->assertSame(1, substr_count($html, 'id="a-error"'));
});

test('a field group that failed to render leaves its children errors behind', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['a' => ['Bad a']])));

    try {
        Blade::render('<tk:field.group><tk:input name="a" id="a" :label="false" />@php throw new \Exception("boom") @endphp</tk:field.group>');
    } catch (\Exception) {
    }

    $html = Blade::render('<tk:field.group><tk:input name="b" id="b" :label="false" /></tk:field.group>');

    $this->assertStringNotContainsString('a-error', $html);
});

test('field group defers the errors of its children after a self-closing tag ending in an unquoted value', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['a' => ['Bad a']])));

    $html = Blade::render('<tk:field.group><x-dynamic-component component=tallkit::badge/><tk:input name="a" id="a" :label="false" /><tk:button>Go</tk:button></tk:field.group>');

    $this->assertMatchesRegularExpression('/<\/button>.*id="a-error"/s', $html);
});
