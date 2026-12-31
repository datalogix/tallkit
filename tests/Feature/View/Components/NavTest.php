<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\TALLKit;

test('nav menu label is translated in the visible text', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:nav.menu label="Next page"><tk:menu.item label="A" /></tk:nav.menu>');

    $this->assertStringNotContainsString('Next page', $html);
    $this->assertStringContainsString('Próxima página', $html);
});

test('nav item data beats the item prefix', function () {
    $html = Blade::render('<tk:nav :items="[[\'label\' => \'A\', \'href\' => \'/a\'], [\'label\' => \'B\']]" item:href="/default" />');

    $this->assertStringContainsString('href="/a"', $html);
    $this->assertSame(1, substr_count($html, 'href="/default"'));
});

test('nav renders its indicator without livewire', function () {
    $installed = new \ReflectionProperty(TALLKit::class, 'livewireInstalled');
    $before = $installed->getValue();
    $installed->setValue(null, false);

    try {
        $html = Blade::render('<tk:nav :items="[[\'label\' => \'One\', \'href\' => \'/one\']]" />');
    } finally {
        $installed->setValue(null, $before);
    }

    $this->assertStringNotContainsString('@persist', $html);
    $this->assertStringContainsString('x-data="navIndicator(', $html);
});

test('nav persists its indicator with livewire unless persist is false', function () {
    $items = '[[\'label\' => \'One\', \'href\' => \'/one\']]';

    $this->assertStringContainsString('x-persist=', Blade::render('<tk:nav id="main" :items="'.$items.'" />'));

    $html = Blade::render('<tk:nav id="main" :items="'.$items.'" :persist="false" />');

    $this->assertStringNotContainsString('x-persist=', $html);
    $this->assertStringContainsString('x-data="navIndicator(', $html);
});

test('nav item hover background is fainter when the current item has a background', function () {
    $faint = 'hover:bg-zinc-800/5';

    $this->assertStringContainsString($faint, Blade::render('<tk:nav><tk:nav.item href="/a">A</tk:nav.item></tk:nav>'));
    $this->assertStringContainsString($faint, Blade::render('<tk:nav :indicator="false"><tk:nav.item href="/a">A</tk:nav.item></tk:nav>'));

    $html = Blade::render('<tk:nav indicator="line-bottom"><tk:nav.item href="/a">A</tk:nav.item></tk:nav>');

    $this->assertStringNotContainsString($faint, $html);
    $this->assertStringContainsString('hover:bg-zinc-800/10', $html);
});

test('nav group with a label shows a heading above its items', function () {
    $html = tags(Blade::render('<tk:nav><tk:nav.group label="Team"><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>'));

    $this->assertMatchesRegularExpression('/<div> <p '.app(TALLKit::class)->dataKey('heading').'="[^"]*" >Team<\/p> <div[^>]*><a[^>]*href="\/a"/', $html);
});

test('nav group without a label only wraps its items', function () {
    $html = tags(Blade::render('<tk:nav><tk:nav.group><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>'));

    $this->assertMatchesRegularExpression('/<div><a[^>]*href="\/a"/', $html);
    $this->assertStringNotContainsString(app(TALLKit::class)->dataKey('heading'), $html);
});

test('nav group stacks its items one per line', function (string $group) {
    $html = Blade::render('<tk:nav list>'.$group.'<tk:nav.item label="A" href="/a" /><tk:nav.item label="B" href="/b" /></tk:nav.group></tk:nav>');

    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*\\bflex-col\\b[^"]*"[^>]*>\\s*(<div[^>]*><\\/div>\\s*)?<a[^>]*href="\\/a"/', $html);
})->with([
    'plain' => '<tk:nav.group>',
    'labeled' => '<tk:nav.group label="Team">',
    'expandable' => '<tk:nav.group label="Team" expandable>',
]);

test('expandable nav group is an open disclosure with a trigger', function () {
    $html = Blade::render('<tk:nav><tk:nav.group label="Team" expandable collapse><tk:nav.item label="A" href="/a" /></tk:nav.group></tk:nav>');

    $this->assertMatchesRegularExpression('/x-data="disclosure"[^>]*data-open/', $html);
    $this->assertMatchesRegularExpression('/<button(?:[^>"]|"[^"]*")*>.*>Team<\/span><\/button>/s', $html);
    $this->assertStringNotContainsString('aria-label="Team"', $html);
    $this->assertStringContainsString('x-collapse', $html);
    $this->assertStringContainsString('href="/a"', $html);
    $this->assertStringNotContainsString('data-open', Blade::render('<tk:nav><tk:nav.group label="Team" expandable :expanded="false" /></tk:nav>'));
});

test('nav translates a caller aria-label once', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE'], 'en');

    $html = Blade::render('<tk:nav aria-label="A"><tk:nav.item label="Home" href="/" /></tk:nav>');

    $this->assertStringContainsString('aria-label="B"', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('nav color accent is the accent variant', function () {
    $nav = fn (string $attributes) => Blade::render('<tk:nav '.$attributes.' :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>');

    $this->assertSame($nav('variant="accent"'), $nav('color="accent"'));
    $this->assertStringContainsString('data-current:text-[var(--color-accent-content)]', $nav('color="accent"'));
});

test('nav color colors the current item and the indicator in its palette', function () {
    $html = Blade::render('<tk:nav color="inverse" :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>');

    $this->assertStringContainsString('tallkit-color-inverse data-current:text-(--tallkit-on-soft)', $html);
    $this->assertStringContainsString('tallkit-color-inverse bg-(--tallkit-soft)', $html);

    $lines = Blade::render('<tk:nav color="red" indicator="line-bottom" :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>');
    $this->assertStringContainsString('tallkit-color-red bg-(--tallkit-text)', $lines);
    $this->assertStringContainsString('[.tallkit-frame_&]:bg-current', $lines);

    $plain = Blade::render('<tk:nav color="red" :indicator="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>');
    $this->assertStringContainsString('data-current:bg-(--tallkit-soft)', $plain);
    $this->assertStringContainsString('[.tallkit-frame_&]:data-current:bg-current/20', $plain);
    $this->assertStringNotContainsString('tallkit-color-', Blade::render('<tk:nav color="unknown" :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>'));
});

test('nav items take their variant and color from their nav only', function () {
    $current = 'data-current:text-[var(--color-accent-content)]';
    $item = '<tk:nav :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>';

    $red = Blade::render('<tk:card color="red">'.$item.'</tk:card>');
    $this->assertStringNotContainsString('tallkit-color-red data-current', $red);
    $this->assertStringNotContainsString('tallkit-color-red bg-(--tallkit-soft)', $red);
    $this->assertStringNotContainsString($current, Blade::render('<tk:card color="accent">'.$item.'</tk:card>'));

    $inCard = Blade::render('<tk:card color="red"><tk:nav color="inverse" :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav></tk:card>');
    $this->assertStringContainsString('tallkit-color-inverse data-current:text-(--tallkit-on-soft)', $inCard);
    $this->assertStringContainsString($current, Blade::render('<tk:card color="red"><tk:nav variant="accent" :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav></tk:card>'));
});

test('nav defaults reach its items', function () {
    config(['tallkit.defaults' => ['nav' => ['variant' => 'accent']]]);

    $current = 'data-current:text-[var(--color-accent-content)]';
    $this->assertStringContainsString($current, Blade::render('<tk:card color="red"><tk:nav :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav></tk:card>'));
    $this->assertStringContainsString($current, Blade::render('<tk:nav :persist="false" :items="[[\'label\' => \'A\', \'href\' => \'/a\', \'current\' => true]]" />'));

    config(['tallkit.defaults' => ['nav' => ['color' => 'red']]]);
    // The defaults are read once per request.
    app()->forgetScopedInstances();
    $this->assertStringContainsString('tallkit-color-red data-current', Blade::render('<tk:nav :persist="false"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>'));
});

test('a colored current nav item takes the text shade made for soft backgrounds', function () {
    $html = Blade::render('<tk:nav color="orange"><tk:nav.item href="/a" current>A</tk:nav.item></tk:nav>');

    $this->assertStringContainsString('data-current:text-(--tallkit-on-soft)', $html);
    $this->assertStringNotContainsString('data-current:text-(--tallkit-text)', $html);
});

test('an expandable nav group points its chevron along the reading direction', function () {
    $html = Blade::render('<tk:nav list><tk:nav.group expandable label="G"><tk:nav.item href="/a">A</tk:nav.item></tk:nav.group></tk:nav>');

    $this->assertStringContainsString('rtl:-scale-x-100 group-data-[open]/disclosure:rotate-90 rtl:group-data-[open]/disclosure:-rotate-90', $html);
});
