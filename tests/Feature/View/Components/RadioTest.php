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
