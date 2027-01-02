<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('radio group cards and segmented variants wrap the options, which stay native radios', function () {
    $options = ['options' => ['a' => 'Alpha', 'b' => 'Beta']];

    $plain = Blade::render('<tk:radio.group label="L" :$options />', $options);
    $this->assertStringNotContainsString('[&_[data-tallkit-field]]:mb-0!', $plain);
    $this->assertStringNotContainsString('[&_[data-tallkit-field]]:mb-0!', Blade::render('<tk:radio.group label="L" variant="other" :$options />', $options));

    $cards = Blade::render('<tk:radio.group label="L" variant="cards" options:class="sm:grid-cols-2" :$options><tk:radio label="Gamma" value="c" /></tk:radio.group>', $options);
    $this->assertStringContainsString('[&_[data-tallkit-field]]:border', $cards);
    $this->assertStringContainsString('[&_[data-tallkit-field]:has(:checked)]:border-zinc-800', $cards);
    $this->assertStringContainsString('after:inset-0', $cards);
    $this->assertStringContainsString('sm:grid-cols-2', $cards);
    $this->assertSame(3, substr_count($cards, 'type="radio"'));
    $this->assertMatchesRegularExpression('/<div class="grid gap-2[^"]*">.*Gamma.*Alpha.*Beta.*<\/div>\s*<\/fieldset>/s', $cards);
    $this->assertStringNotContainsString('options:class', $cards);
    $this->assertStringNotContainsString('variant=', $cards);

    $segmented = Blade::render('<tk:radio.group label="L" variant="segmented" :$options />', $options);
    $this->assertStringContainsString('inline-flex flex-wrap gap-1 p-1 rounded-lg', $segmented);
    $this->assertStringContainsString('[&_[data-tallkit-control]]:sr-only', $segmented);
    $this->assertStringContainsString('[&_[data-tallkit-field]:has(:focus-visible)>[data-tallkit-label]]:outline-2', $segmented);
    $this->assertSame(2, substr_count($segmented, 'type="radio"'));
});

test('radio group variants wrap each option group, its heading outside, and the slot with the first ungrouped options', function () {
    $grouped = ['options' => ['Fruits' => ['apple' => 'Apple'], 'Vegetables' => ['kale' => 'Kale', 'leek' => 'Leek']]];

    foreach (['cards' => 'grid gap-2', 'segmented' => 'inline-flex flex-wrap'] as $variant => $wrapper) {
        $html = Blade::render('<tk:radio.group label="L" variant="'.$variant.'" :$options />', $grouped);

        $open = '<div (?:data-tallkit-segmented="data-tallkit-segmented" )?class="'.preg_quote($wrapper, '/');
        $this->assertSame(2, preg_match_all('/'.$open.'/', $html));
        $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*Fruits.*'.$open.'[^"]*">.*Apple.*<\/div>.*data-tallkit-heading[^>]*>\s*Vegetables.*'.$open.'[^"]*">.*Kale.*Leek/s', $html);
    }

    $options = ['options' => ['b' => 'Beta']];
    $this->assertSame(1, substr_count(Blade::render('<tk:radio.group label="L" variant="segmented" :$options><tk:radio label="Alpha" value="a" /></tk:radio.group>', $options), '<div data-tallkit-segmented="data-tallkit-segmented" class="inline-flex flex-wrap'));

    $slotFirst = Blade::render('<tk:radio.group label="L" variant="segmented" :$options><tk:radio label="Alpha" value="a" /></tk:radio.group>', $grouped);
    $this->assertSame(3, substr_count($slotFirst, '<div data-tallkit-segmented="data-tallkit-segmented" class="inline-flex flex-wrap'));
    $this->assertMatchesRegularExpression('/Alpha.*Fruits.*Apple/s', $slotFirst);

    $plain = Blade::render('<tk:radio.group label="L" :$options />', $grouped);
    $this->assertStringNotContainsString('<div class="grid gap-2', $plain);
    $this->assertMatchesRegularExpression('/Fruits.*Apple.*Vegetables.*Kale/s', $plain);
});

test('an aria-labelledby replaces the label from the name and the fallback name', function () {
    $html = Blade::render('<tk:radio name="plan" value="pro" aria-labelledby="heading" />');

    $this->assertStringContainsString('aria-labelledby="heading"', $html);
    $this->assertStringNotContainsString('aria-label="Radio"', $html);
});

test('an empty aria-labelledby keeps the fallback name', function () {
    $this->assertStringContainsString('aria-label="Radio"', Blade::render('<tk:radio value="pro" :aria-labelledby="false" />'));
});

test('segmented radio and checkbox groups mark their options box for forced colors', function () {
    $this->assertStringContainsString('data-tallkit-segmented', Blade::render('<tk:radio.group name="p" variant="segmented" :options="[1, 2]" />'));
    $this->assertStringContainsString('data-tallkit-segmented', Blade::render('<tk:checkbox.group name="d" variant="segmented" :options="[1, 2]" />'));
    $this->assertStringNotContainsString('data-tallkit-segmented', Blade::render('<tk:radio.group name="p" variant="cards" :options="[1, 2]" />'));
});
