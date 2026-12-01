<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

test('separator label can be a slot', function () {
    $html = Blade::render('<tk:separator><x-slot:label class="text-red-600"><b>or</b></x-slot:label></tk:separator>');

    $this->assertStringContainsString('<b>or</b>', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*text-red-600/', $html);
});

test('separator label is translated and htmlable', function () {
    app()->setLocale('pt_BR');
    app('translator')->addLines(['*.or' => 'ou'], 'pt_BR');

    $this->assertStringContainsString('ou', Blade::render('<tk:separator label="or" />'));
    $this->assertStringContainsString('<i>x</i>', Blade::render('<tk:separator :label="$l" />', ['l' => new HtmlString('<i>x</i>')]));
});

test('separator with a label puts attributes on the separator once', function () {
    $html = Blade::render('<tk:separator id="s1" class="my-4" label="or" />');

    $this->assertSame(1, substr_count($html, 'id="s1"'));
    $this->assertSame(2, substr_count($html, 'my-4'));
    $this->assertMatchesRegularExpression('/role="separator"[^>]*id="s1"|id="s1"[^>]*role="separator"/s', $html);
});

test('vertical separator with a label stacks', function () {
    $html = Blade::render('<tk:separator vertical label="or" />');

    $this->assertStringContainsString('aria-orientation="vertical"', $html);
    $this->assertStringContainsString('flex-col', $html);
    $this->assertSame(2, substr_count($html, 'w-px'));
    $this->assertStringNotContainsString('h-full', $html);
});

test('button with an empty badge stays square', function () {
    foreach (['false', "''", 'null'] as $badge) {
        $html = Blade::render('<tk:button icon="bell" :badge="'.$badge.'" tooltip="Alerts" />');

        $this->assertStringContainsString('w-10', $html, $badge);
    }

    $this->assertStringNotContainsString('w-10', Blade::render('<tk:button icon="bell" badge="3" tooltip="Alerts" />'));
});

test('button loading indicator is phrasing content', function () {
    $html = Blade::render('<tk:button type="submit">Save</tk:button>');

    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-button-loading-indicator/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*data-tallkit-button-loading-indicator/', $html);
});

test('external link gets rel', function () {
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link external href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link target="_blank" href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="me"', Blade::render('<tk:link external rel="me" href="https://example.com">X</tk:link>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:link href="/x">X</tk:link>'));
});

test('unsafe link href is dropped', function () {
    $html = Blade::render('<tk:link href="javascript:alert(1)">X</tk:link>');

    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringNotContainsString('<a', $html);
});

test('decorative and labelled icons', function () {
    $decorative = Blade::render('<tk:icon name="check" />');
    $labelled = Blade::render('<tk:icon name="check" tooltip="Done" />');

    $this->assertStringContainsString('aria-hidden="true"', $decorative);
    $this->assertStringNotContainsString('aria-hidden="true"', $labelled);
    $this->assertStringContainsString('role="img"', $labelled);
});

test('empty text kbd and heading render nothing', function () {
    foreach (['<tk:kbd />', '<tk:heading />', '<tk:text />'] as $tag) {
        $this->assertSame('', trim(Blade::render($tag)), $tag);
    }

    $this->assertStringContainsString('>K<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="K" />')));
});

test('html sets the direction from the locale', function () {
    app()->setLocale('ar');

    $this->assertStringContainsString('dir="rtl"', Blade::render('<tk:html>x</tk:html>'));
});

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

test('heading anchor gives the heading an id and a link to it', function () {
    $html = Blade::render('<tk:heading level="2" label="Billing & Payments" anchor />');

    $this->assertMatchesRegularExpression('/<h2[^>]*id="billing-payments"/', $html);
    $this->assertStringContainsString('scroll-mt-24', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*href="#billing-payments"[^>]*aria-label="Link to this section: Billing &amp; Payments"[^>]*>#<\/a>/', $html);
    $this->assertStringContainsString('focus-visible:opacity-100', $html);
});

test('heading anchor takes its id from the slot, a string or the id attribute', function () {
    $slot = Blade::render('<tk:heading level="3" anchor anchor:class="anchor-x">Getting <b>started</b></tk:heading>');

    $this->assertStringContainsString('id="getting-started"', $slot);
    $this->assertStringContainsString('aria-label="Link to this section: Getting started"', $slot);
    $this->assertMatchesRegularExpression('/<a[^>]*class="[^"]*anchor-x/', $slot);
    $this->assertStringNotContainsString('anchor:class', $slot);

    $this->assertStringContainsString('href="#intro"', Blade::render('<tk:heading level="2" anchor="intro" label="Introduction" />'));

    $id = Blade::render('<tk:heading level="2" id="mine" anchor label="Introduction" class="scroll-mt-40" />');

    $this->assertSame(1, substr_count($id, 'id="mine"'));
    $this->assertStringContainsString('href="#mine"', $id);
    $this->assertStringContainsString('scroll-mt-40', $id);
});

test('heading anchor is translated and absent without anchor or text', function () {
    app()->setLocale('pt_BR');

    $this->assertStringContainsString('Link para esta seção: Faturas', Blade::render('<tk:heading level="2" label="Faturas" anchor />'));
    $this->assertStringNotContainsString('<a', Blade::render('<tk:heading level="2" label="Faturas" />'));
    $this->assertStringNotContainsString('id=', Blade::render('<tk:heading level="2" label="Faturas" />'));
    $this->assertSame('', trim(Blade::render('<tk:heading anchor />')));
});
