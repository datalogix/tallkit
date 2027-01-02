<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('kbd shows a shortcut for both platforms and guesses one from the request', function () {
    $html = Blade::render('<tk:kbd shortcut="mod.shift.p" />');

    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-kbd-apple[^>]*class="hidden [^"]*"[^>]*>⇧⌘P<\/span\s*>/', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-kbd-other[^>]*class="in-\[\[data-tallkit-platform=apple\]\]:hidden"[^>]*>Ctrl Shift P<\/span\s*>/', $html);

    request()->headers->set('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15');
    $mac = Blade::render('<tk:kbd shortcut="mod.k" />');

    $this->assertMatchesRegularExpression('/data-tallkit-kbd-apple[^>]*class="in-\[\[data-tallkit-platform=other\]\]:hidden"[^>]*>⌘K</', $mac);
    $this->assertMatchesRegularExpression('/data-tallkit-kbd-other[^>]*class="hidden [^"]*"[^>]*>Ctrl K</', $mac);
});

test('kbd shortcut names keys and keeps a single text when platforms agree', function () {
    $render = fn ($tag) => trim(preg_replace('/\s+/', ' ', strip_tags(Blade::render($tag))));

    $this->assertSame('/', $render('<tk:kbd shortcut="slash" />'));
    $this->assertSame('Esc', $render('<tk:kbd shortcut="escape" />'));
    $this->assertSame('⌃⌥KCtrl Alt K', $render('<tk:kbd shortcut="ctrl.alt.k" />'));
    $this->assertSame('⌘↩Meta Enter', $render('<tk:kbd shortcut="cmd.enter" />'));
    $this->assertSame('⇧/Shift /', $render('<tk:kbd shortcut="shift.slash" />'));
    $this->assertSame('F2', $render('<tk:kbd shortcut="f2" />'));
    $this->assertStringNotContainsString('<span', Blade::render('<tk:kbd shortcut="arrow-up" />'));
});

test('kbd label in shortcut syntax is a shortcut, other labels are text', function () {
    $this->assertStringContainsString('⌘K', Blade::render('<tk:kbd label="mod.k" />'));
    $this->assertStringContainsString('⌘K', Blade::render('<tk:button label="Search" kbd="mod.k" />'));
    $this->assertStringContainsString('⌘K', Blade::render('<tk:input name="q" kbd="mod.k" />'));
    $this->assertStringContainsString('>slash<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="slash" />')));
    $this->assertStringContainsString('>CtrlK<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="Ctrl K" />')));
});

test('kbd keeps its key cap in forced colors, except as text', function () {
    $this->assertStringContainsString('forced-colors:border forced-colors:border-[CanvasText]', Blade::render('<tk:kbd>Esc</tk:kbd>'));
    $this->assertStringNotContainsString('forced-colors:border', Blade::render('<tk:kbd variant="text">Esc</tk:kbd>'));
});

test('kbd keeps the keys left to right in a right-to-left page', function () {
    $this->assertMatchesRegularExpression('/<kbd[^>]*dir="ltr"/', Blade::render('<tk:kbd shortcut="mod.shift.k" />'));
    $this->assertMatchesRegularExpression('/<kbd[^>]*dir="ltr"/', Blade::render('<tk:kbd>⌘⇧K</tk:kbd>'));
    $this->assertMatchesRegularExpression('/<kbd[^>]*dir="rtl"/', Blade::render('<tk:kbd dir="rtl">⌘K</tk:kbd>'));
    $this->assertDoesNotMatchRegularExpression('/dir="ltr"/', Blade::render('<tk:kbd>مسافة</tk:kbd>'));
    $this->assertMatchesRegularExpression('/<kbd[^>]*dir="ltr"/', Blade::render('<tk:button kbd="mod.k">Search</tk:button>'));
});
