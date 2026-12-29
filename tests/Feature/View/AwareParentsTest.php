<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentAttributeBag;

// The markup inside the card: an unrelated parent's size, variant or color doesn't change it.
function insideCard(string $card, string $markup, array $data = []): array
{
    $alone = Blade::render($markup, $data);
    // A new request: the generated ids start over.
    app()->forgetScopedInstances();
    $inCard = Blade::render('<tk:card '.$card.'>'.$markup.'</tk:card>', $data);

    return [trim($alone), $inCard];
}

dataset('children of a parent that gives them its props', [
    'tabs' => ['color="red" size="lg" variant="pills" orientation="vertical"', '<tk:tab.group><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>'],
    'nav items' => ['size="lg" color="red" variant="accent" list indicator="line-left"', '<tk:nav><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>'],
    'nav labelled with a key' => ['size="lg" color="red" list', '<tk:nav aria-label="Pick a color, size or variant"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>'],
    'tabs titled with a key' => ['color="red" size="lg" variant="pills"', '<tk:tab.group title="Text size and color"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>'],
    'nav items from items' => ['size="lg" color="red" list', '<tk:nav :items="[[\'label\' => \'A\', \'href\' => \'/a\']]" />'],
    'nav forwarding attributes' => ['size="lg" color="red" list', '<tk:nav :attributes="$bag"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>'],
    'otp boxes' => ['size="lg" color="red" private', '<tk:otp name="code" format="99-99" />'],
    'otp boxes in its slot' => ['size="lg" color="red" private charset="alpha"', '<tk:otp name="code"><tk:otp.input /><tk:otp.separator /><tk:otp.input /></tk:otp>'],
    'statuses' => ['size="lg" variant="solid"', '<tk:status.group><tk:status title="A" value="1" /></tk:status.group><tk:status.group :items="[[\'title\' => \'B\', \'value\' => 2]]" />'],
]);

test('children ignore the props of an unrelated parent', function (string $card, string $markup) {
    [$alone, $inCard] = insideCard($card, $markup, ['bag' => new ComponentAttributeBag(['label' => 'Menu'])]);

    $this->assertStringContainsString($alone, $inCard);
})->with('children of a parent that gives them its props');

test('children still take their parent props and its configured defaults', function () {
    $tabs = Blade::render('<tk:tab.group color="red"><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group>');
    $this->assertStringContainsString('tallkit-color-red', $tabs);

    $nav = Blade::render('<tk:nav :attributes="$bag"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>', ['bag' => new ComponentAttributeBag(['color' => 'red'])]);
    $this->assertStringContainsString('tallkit-color-red', $nav);

    $status = Blade::render('<tk:status.group variant="solid"><tk:status title="A" value="1" color="red" /></tk:status.group>');
    $this->assertStringContainsString('bg-(--tallkit-solid)', $status);

    config(['tallkit.defaults' => ['tab.group' => ['color' => 'blue'], 'nav' => ['color' => 'green'], 'otp' => ['private' => true]]]);
    app()->forgetScopedInstances();

    $this->assertStringContainsString('tallkit-color-blue', Blade::render('<tk:card color="red"><tk:tab.group><tk:tab.tabs><tk:tab name="a" label="A" /></tk:tab.tabs></tk:tab.group></tk:card>'));
    $this->assertStringContainsString('tallkit-color-green', Blade::render('<tk:card color="red"><tk:nav><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav></tk:card>'));
    $this->assertStringContainsString('type="password"', Blade::render('<tk:otp name="code"><tk:otp.input /></tk:otp>'));
});
