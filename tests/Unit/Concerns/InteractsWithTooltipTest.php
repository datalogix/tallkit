<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

dataset('emptyTooltips', fn () => [
    [null],
    [false],
    [true],
    [''],
    [['array']],
    [new HtmlString('<b>  </b>')],
    [new HtmlString('')],
]);

dataset('delays', fn () => [
    [100, 100],
    ['250', 250],
    ['1.5', 1.5],
    ['300ms', 300],
    [' 1.5s ', 1500],
    ['.5s', 500],
    ['soon', null],
    ['10m', 10],
    ['-5', 0],
    [true, null],
    [null, null],
]);

function tipId(string $text, ?string $kbd = null): string
{
    return 'tallkit-tip-'.substr(md5($text."\n".$kbd), 0, 10);
}

test('empty tooltip returns nothing', function (mixed $tooltip) {
    $this->assertSame(
        ['attributes' => [], 'describedBy' => null, 'html' => null],
        TALLKit::parseTooltip($tooltip, new ComponentAttributeBag(['tooltip:position' => 'bottom'])),
    );
})->with('emptyTooltips');

test('plain text tooltip describes the element', function () {
    $id = tipId('Save');

    $this->assertSame([
        'attributes' => [
            'data-tallkit-tooltip' => 'Save',
            'data-tallkit-tooltip-id' => $id,
        ],
        'describedBy' => $id,
        'html' => null,
    ], TALLKit::parseTooltip('Save', new ComponentAttributeBag));
});

test('numeric tooltip is cast to string', function () {
    $this->assertSame('42', TALLKit::parseTooltip(42, new ComponentAttributeBag)['attributes']['data-tallkit-tooltip']);
});

test('htmlable tooltip keeps html', function () {
    $result = TALLKit::parseTooltip(new HtmlString(' <b>Bold</b> &amp; more '), new ComponentAttributeBag);

    $this->assertSame('Bold & more', $result['attributes']['data-tallkit-tooltip']);
    $this->assertSame('<b>Bold</b> &amp; more', $result['html']);
    $this->assertSame(tipId('Bold & more'), $result['describedBy']);
});

test('htmlable tooltip without tags has no html', function () {
    $result = TALLKit::parseTooltip(new HtmlString('Plain'), new ComponentAttributeBag);

    $this->assertSame('Plain', $result['attributes']['data-tallkit-tooltip']);
    $this->assertNull($result['html']);
});

test('translated tooltip', function () {
    app('translator')->addLines([
        'tips.save' => 'Save <kbd>S</kbd>',
        'tips.plain' => 'Translated plain',
    ], 'en');

    $html = TALLKit::parseTooltip('tips.save', new ComponentAttributeBag);

    $this->assertSame('Save S', $html['attributes']['data-tallkit-tooltip']);
    $this->assertSame('Save <kbd>S</kbd>', $html['html']);

    $plain = TALLKit::parseTooltip('tips.plain', new ComponentAttributeBag);

    $this->assertSame('Translated plain', $plain['attributes']['data-tallkit-tooltip']);
    $this->assertNull($plain['html']);
});

test('translation returning array falls back to the key', function () {
    app('translator')->addLines(['tips.save' => 'Save'], 'en');

    $result = TALLKit::parseTooltip('tips', new ComponentAttributeBag);

    $this->assertSame('tips', $result['attributes']['data-tallkit-tooltip']);
    $this->assertNull($result['html']);
});

test('options become data attributes', function () {
    $attributes = new ComponentAttributeBag([
        'tooltip:position' => 'bottom',
        'tooltip:align' => 'start',
        'tooltip:delay' => '300',
        'tooltip:variant' => 'inverse',
        'tooltip:color' => 'red',
        'tooltip:size' => 'sm',
        'tooltip:arrow' => 'false',
        'tooltip:kbd' => 'Ctrl+S',
        'tooltip:open' => 'hover',
        'tooltip:class' => 'p-2',
        'class' => 'ignored',
    ]);

    $id = tipId('Save', 'Ctrl+S');

    $this->assertSame([
        'attributes' => [
            'data-tallkit-tooltip' => 'Save',
            'data-tallkit-tooltip-id' => $id,
            'data-tallkit-tooltip-position' => 'bottom',
            'data-tallkit-tooltip-align' => 'start',
            'data-tallkit-tooltip-delay' => 300,
            'data-tallkit-tooltip-variant' => 'inverse',
            'data-tallkit-tooltip-color' => 'red',
            'data-tallkit-tooltip-size' => 'sm',
            'data-tallkit-tooltip-arrow' => 'false',
            'data-tallkit-tooltip-kbd' => 'Ctrl+S',
            'data-tallkit-tooltip-open' => 'hover',
            'data-tallkit-tooltip-class' => 'p-2',
        ],
        'describedBy' => $id,
        'html' => null,
    ], TALLKit::parseTooltip('Save', $attributes));
});

test('arrow options', function () {
    $arrow = fn (array $options) => TALLKit::parseTooltip('Tip', new ComponentAttributeBag($options))['attributes']['data-tallkit-tooltip-arrow'] ?? null;

    $this->assertNull($arrow([]));
    $this->assertSame('true', $arrow(['tooltip:arrow' => true]));
    $this->assertSame('true', $arrow(['tooltip:arrow' => 'yes']));
    $this->assertSame('false', $arrow(['tooltip:arrow' => false]));
    $this->assertSame('false', $arrow(['tooltip:no-arrow' => true]));
    $this->assertSame('false', $arrow(['tooltip:arrow' => true, 'tooltip:no-arrow' => '1']));
    $this->assertSame('true', $arrow(['tooltip:arrow' => true, 'tooltip:no-arrow' => 'false']));
    $this->assertNull($arrow(['tooltip:no-arrow' => false]));
});

test('delay', function (mixed $delay, int|float|null $expected) {
    $attributes = TALLKit::parseTooltip('Tip', new ComponentAttributeBag(['tooltip:delay' => $delay]))['attributes'];

    $this->assertSame($expected, $attributes['data-tallkit-tooltip-delay'] ?? null);
})->with('delays');

test('kbd must be a non empty string', function () {
    $kbd = fn (mixed $value) => TALLKit::parseTooltip('Tip', new ComponentAttributeBag(['tooltip:kbd' => $value]))['attributes']['data-tallkit-tooltip-kbd'] ?? null;

    $this->assertNull($kbd(''));
    $this->assertNull($kbd(true));
    $this->assertSame('K', $kbd('K'));
});

test('an invalid kbd does not change the id', function () {
    $id = fn (mixed $value) => TALLKit::parseTooltip('Tip', new ComponentAttributeBag(['tooltip:kbd' => $value]))['describedBy'];

    $this->assertSame(tipId('Tip'), $id(true));
    $this->assertSame(tipId('Tip'), $id(['K']));
    $this->assertSame(tipId('Tip', 'K'), $id('K'));
});

test('tooltip does not describe when it repeats the name', function () {
    $result = TALLKit::parseTooltip('<b>Save</b>  File', new ComponentAttributeBag, ' save FILE ');

    $this->assertNull($result['describedBy']);
    $this->assertArrayNotHasKey('data-tallkit-tooltip-id', $result['attributes']);

    $this->assertNotNull(TALLKit::parseTooltip('Save', new ComponentAttributeBag, 'Delete')['describedBy']);
});

test('tooltip does not describe when it is the name or manual', function () {
    $this->assertNull(TALLKit::parseTooltip('Save', new ComponentAttributeBag, isName: true)['describedBy']);

    $manual = TALLKit::parseTooltip('Save', new ComponentAttributeBag(['tooltip:open' => 'manual']));

    $this->assertNull($manual['describedBy']);
    $this->assertSame('manual', $manual['attributes']['data-tallkit-tooltip-open']);
});

test('with tooltip returns same bag when there is nothing', function () {
    $attributes = new ComponentAttributeBag(['class' => 'a']);
    $tooltip = TALLKit::parseTooltip(null, $attributes);

    $this->assertSame($attributes, TALLKit::withTooltip($attributes, $tooltip));
});

test('with tooltip strips options even without tooltip', function () {
    $attributes = new ComponentAttributeBag(['class' => 'a', 'tooltip:position' => 'top']);

    $result = TALLKit::withTooltip($attributes, TALLKit::parseTooltip(null, $attributes));

    $this->assertSame(['class' => 'a'], $result->getAttributes());
});

test('with tooltip merges attributes and described by', function () {
    $attributes = new ComponentAttributeBag(['aria-describedby' => 'hint', 'tooltip:position' => 'left']);
    $tooltip = TALLKit::parseTooltip('Save', $attributes);
    $id = $tooltip['describedBy'];

    $result = TALLKit::withTooltip($attributes, $tooltip);

    $this->assertSame("hint {$id}", $result->get('aria-describedby'));
    $this->assertSame('Save', $result->get('data-tallkit-tooltip'));
    $this->assertSame('left', $result->get('data-tallkit-tooltip-position'));
    $this->assertNull($result->get('tooltip:position'));

    $undescribed = TALLKit::withTooltip($attributes, $tooltip, describe: false);

    $this->assertSame('hint', $undescribed->get('aria-describedby'));
    $this->assertSame('Save', $undescribed->get('data-tallkit-tooltip'));
});

test('with described by', function () {
    $attributes = new ComponentAttributeBag(['aria-describedby' => 'a  b', 'id' => 'x']);

    $this->assertSame($attributes, TALLKit::withDescribedBy($attributes, null));
    $this->assertSame($attributes, TALLKit::withDescribedBy($attributes, ''));
    $this->assertSame('a b c', TALLKit::withDescribedBy($attributes, 'c')->get('aria-describedby'));
    $this->assertSame('a b', TALLKit::withDescribedBy($attributes, 'b')->get('aria-describedby'));
    $this->assertSame('c', TALLKit::withDescribedBy(new ComponentAttributeBag, 'c')->get('aria-describedby'));
    $this->assertSame('x', TALLKit::withDescribedBy($attributes, 'c')->get('id'));
});

test('with described by takes several ids', function () {
    $attributes = new ComponentAttributeBag(['aria-describedby' => 'a']);

    $this->assertSame($attributes, TALLKit::withDescribedBy($attributes, null, ''));
    $this->assertSame('a b c', TALLKit::withDescribedBy($attributes, 'b', null, 'c', 'a')->get('aria-describedby'));
});

test('described by joins ids once each', function () {
    $this->assertSame('a b c', TALLKit::describedBy('a b', null, ' c ', 'b'));
    $this->assertNull(TALLKit::describedBy(null, '', ' '));
    $this->assertNull(TALLKit::describedBy());
});
