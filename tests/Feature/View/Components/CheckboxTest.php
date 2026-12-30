<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use TALLKit\Facades\TALLKit;

test('controls fall back to the label with a markers only slot', function () {
    foreach (['checkbox', 'radio', 'switch'] as $control) {
        $this->assertStringContainsString('Accept', Blade::render("<tk:{$control} label=\"Accept\">".MARKERS."</tk:{$control}>"), $control);
    }

    $this->assertStringContainsString('No records found', Blade::render('<tk:table.row.no-records>'.MARKERS.'</tk:table.row.no-records>'));
});

test('option labels are escaped', function () {
    $html = Blade::render('<tk:checkbox.group name="x" :options="[\'a\' => \'<script>x</script>\']" />');

    $this->assertStringNotContainsString('<script>x', $html);
});

test('groups mark their boxes invalid from their bag', function () {
    View::share('errors', (new ViewErrorBag)->put('login', new MessageBag(['perms' => ['Pick one']])));

    $html = Blade::render('<tk:checkbox.group name="perms" bag="login" :options="[\'a\' => \'A\']" />');

    $this->assertStringContainsString('Pick one', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*aria-invalid="true"/', withoutClasses($html));
});

test('checkbox indeterminate init is a default', function () {
    $html = Blade::render('<tk:checkbox indeterminate x-init="mine()" />');

    $this->assertSame(1, substr_count($html, 'x-init='));
    $this->assertStringContainsString('x-init="mine()"', $html);
});

test('checkbox all is an indeterminate checkbox bound to its group', function () {
    $html = Blade::render('<tk:checkbox.all group="roles" />');

    $this->assertMatchesRegularExpression('/<div\s+x-data="checkboxAll\(JSON.parse\(\'\{\\\\u0022group\\\\u0022:\\\\u0022roles\\\\u0022\}\'\)\)"\s+'.TALLKit::dataKey('check-all').'/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*x-init="\$el.indeterminate = true"/', withoutClasses($html));
    $this->assertStringContainsString('Mark all', $html);
});

test('checkbox group cards variant wraps the options in bordered tiles', function () {
    $options = ['options' => ['a' => 'Alpha', 'b' => 'Beta']];

    $cards = Blade::render('<tk:checkbox.group label="L" variant="cards" :$options />', $options);
    $this->assertStringContainsString('[&_[data-tallkit-field]:has(:checked)]:border-zinc-800', $cards);
    $this->assertSame(2, substr_count($cards, 'type="checkbox"'));
    $this->assertStringNotContainsString('variant=', $cards);

    $this->assertStringNotContainsString('[&_[data-tallkit-field]]:mb-0!', Blade::render('<tk:checkbox.group label="L" variant="other" :$options />', $options));
});

test('checkbox group segmented variant puts native checkboxes on a track, several checked', function () {
    $html = Blade::render('<tk:checkbox.group name="days" label="L" variant="segmented" :value="[\'a\', \'b\']" :$options />', ['options' => ['a' => 'Alpha', 'b' => 'Beta', 'c' => 'Gamma']]);

    $this->assertStringContainsString('inline-flex flex-wrap gap-1 p-1 rounded-lg', $html);
    $this->assertStringContainsString('[&_[data-tallkit-control]]:sr-only', $html);
    $this->assertStringContainsString('[&_[data-tallkit-field]:has(:checked)>[data-tallkit-label]]:bg-white', $html);
    $this->assertSame(3, substr_count($html, 'type="checkbox"'));
    $this->assertSame(3, substr_count($html, 'name="days[]"'));
    $this->assertSame(2, preg_match_all('/<input\s+checked\s/', $html));
    $this->assertStringNotContainsString('variant=', $html);
});

test('checkbox group cards wrap each option group, its heading outside', function () {
    $grouped = ['options' => ['Fruits' => ['apple' => 'Apple'], 'Vegetables' => ['kale' => 'Kale']]];
    $html = Blade::render('<tk:checkbox.group label="L" variant="cards" :$options><tk:checkbox label="Any" value="any" /></tk:checkbox.group>', $grouped);

    $this->assertSame(3, substr_count($html, '<div class="grid gap-2'));
    $this->assertMatchesRegularExpression('/Any.*<\/div>.*Fruits.*<div class="grid gap-2[^"]*">.*Apple.*<\/div>.*Vegetables.*<div class="grid gap-2[^"]*">.*Kale/s', $html);
});

test('an aria-labelledby replaces the label from the name and the fallback name', function () {
    $html = Blade::render('<tk:checkbox name="terms" aria-labelledby="heading" />');

    $this->assertStringContainsString('aria-labelledby="heading"', $html);
    $this->assertStringNotContainsString('aria-label="Checkbox"', $html);
    $this->assertStringNotContainsString('>Terms<', withoutClasses($html));
});

test('an empty aria-labelledby keeps the label from the name', function () {
    $html = Blade::render('<tk:checkbox name="terms" :aria-labelledby="null" />');

    $this->assertStringContainsString('>Terms<', withoutClasses($html));
});
