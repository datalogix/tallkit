<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;

beforeEach(function () {
    View::share('errors', new ViewErrorBag);
});

function iconPath(string $name): string
{
    preg_match('/ d="([^"]+)"/', Blade::render("<tk:icon name=\"{$name}\" />"), $match);

    return $match[1];
}

test('a forwarded prop wins over the value written on the tag', function () {
    $html = Blade::render('<tk:form action="/send" submit:label="Send it" submit:variant="danger"><tk:input name="message" /></tk:form>');

    $this->assertStringContainsString('Send it', $html);
    $this->assertStringContainsString('tallkit-color-red', $html);
});

test('a raw value keeps its entities through the wrappers', function () {
    $value = 'AT&amp;T <b>';

    $this->assertStringContainsString('AT&amp;amp;T &lt;b&gt;', Blade::render('<tk:badge :label="$v" />', ['v' => $value]));
    $this->assertStringContainsString('AT&amp;amp;T &lt;b&gt;', Blade::render('<tk:button :label="$v" />', ['v' => $value]));
    $this->assertStringContainsString('Tom &amp; Jerry', Blade::render('<tk:badge :label="$v" />', ['v' => 'Tom & Jerry']));
});

test('a value with entities reaches the child unchanged', function () {
    $value = 'Tom &amp; Jerry';
    $escaped = 'Tom &amp;amp; Jerry';

    $this->assertStringContainsString($escaped, Blade::render('<tk:badge :label="$v" />', ['v' => $value]));
    $this->assertStringContainsString($escaped, Blade::render('<tk:button :label="$v" />', ['v' => $value]));
    $this->assertStringContainsString($escaped, Blade::render('<tk:badge :attributes="$a" />', ['a' => (new ComponentAttributeBag)->merge(['label' => $value])]));
    $this->assertStringContainsString($escaped, Blade::render('<tk:form action="/send" :submit:label="$v"><tk:input name="m" /></tk:form>', ['v' => $value]));
    $this->assertStringContainsString($escaped, Blade::render('<tk:password :label="$v" />', ['v' => $value]));
    $this->assertStringContainsString('value="'.$escaped.'"', Blade::render('<tk:money name="price" :value="$v" />', ['v' => $value]));
    $this->assertStringContainsString('Tom &amp; Jerry', Blade::render('<tk:password label="Tom &amp; Jerry" />'));
});

test('a slot wins over a forwarded prop', function () {
    $html = Blade::render('<tk:stepper current="2" icon-completed="check" :items="[[\'label\' => \'A\', \'icon\' => \'user\'], [\'label\' => \'B\']]" />');

    $this->assertStringContainsString(iconPath('check'), $html);
    $this->assertStringNotContainsString(iconPath('user'), $html);
});

test('the sidebar close button shows the close icon', function () {
    $html = Blade::render('<tk:layout.sidebar :menu="[]">Content</tk:layout.sidebar>');

    $this->assertStringContainsString(iconPath('close'), $html);
});

test('defaults the docs describe can be replaced', function () {
    $dangerZone = Blade::render('<tk:danger-zone type="info" trigger:variant="ghost" />');

    $this->assertStringContainsString('tallkit-color-blue', $dangerZone);
    $this->assertSame(1, substr_count($dangerZone, 'tallkit-color-red'));
    $this->assertStringNotContainsString('data-tallkit-context', Blade::render('<tk:context open="hover"><button>Area</button><tk:menu><tk:menu.item label="Copy" /></tk:menu></tk:context>'));
    $this->assertStringContainsString(iconPath('user'), Blade::render('<tk:copyable content="x" icon="user" />'));
    $this->assertStringContainsString(iconPath('user'), Blade::render('<tk:combobox name="c"><tk:combobox.option value="1" icon="user">One</tk:combobox.option></tk:combobox>'));
});

test('values the components force are kept', function () {
    $this->assertStringNotContainsString('wire:model', Blade::render('<tk:money name="price" />'));
    $this->assertStringNotContainsString('type="button"', Blade::render('<tk:submit type="button" />'));
    $this->assertStringContainsString('type="password"', Blade::render('<tk:password type="text" />'));
});

test('labels the components render themselves are not repeated by the wrapper', function () {
    $checkbox = Blade::render('<tk:checkbox name="c" label="Prop label">Slot label</tk:checkbox>');

    $this->assertSame(1, substr_count(Blade::render('<tk:toggle name="t" label="Toggle label" />'), 'Toggle label'));
    $this->assertStringContainsString('Slot label', $checkbox);
    $this->assertStringNotContainsString('Prop label', $checkbox);
    $this->assertStringNotContainsString('Search label', Blade::render('<tk:listbox.search label="Search label" />'));
    $this->assertStringNotContainsString('Prefix text', Blade::render('<tk:slider name="s" prefix="Prefix text" />'));
});

test('the breadcrumb keeps the current page of a middle item', function () {
    $html = Blade::render('<tk:breadcrumb :items="[[\'label\' => \'Home\', \'href\' => \'http://localhost\'], [\'label\' => \'Last\']]" />');

    $this->assertSame(2, substr_count($html, 'aria-current="page"'));
});

test('an info icon is focusable only outside a link or button', function () {
    $this->assertStringContainsString('tabindex="0"', Blade::render('<tk:element info="Help">Text</tk:element>'));
    $this->assertStringNotContainsString('tabindex="0"', Blade::render('<tk:button info="Help">Save</tk:button>'));
    $this->assertStringNotContainsString('tabindex="0"', Blade::render('<tk:link href="/a" info="Help">Go</tk:link>'));
});

test('a loading variant reaches the indicator', function () {
    $dots = Blade::render('<tk:loading variant="dots" />');
    $this->assertSame(1, preg_match('/style="([^"]{200})/', $dots, $match), 'The dots indicator has no inline style to compare.');
    $this->assertStringContainsString($match[1], Blade::render('<tk:button loading="dots" wire:click="save">Save</tk:button>'));
});

test('a slide position wins over the carousel slide position', function () {
    $html = Blade::render('<tk:carousel slide:position="top" :slides="[[\'src\' => \'/a.jpg\', \'content\' => \'A\', \'position\' => \'bottom\'], [\'src\' => \'/b.jpg\', \'content\' => \'B\']]" />');

    preg_match_all('/justify-(end|start)/', $html, $matches);

    $this->assertSame(['end', 'start'], $matches[1]);
});

test('the close button content takes the place of the icon', function () {
    foreach (['alert', 'badge'] as $component) {
        $html = Blade::render("<tk:{$component}.close icon=\"user\">Dismiss</tk:{$component}.close>");

        $this->assertStringContainsString('Dismiss', $html);
        $this->assertStringNotContainsString(iconPath('user'), $html);
    }
});
