<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\Livewire;

test('element prints its content against its tags, so whitespace-pre-line shows no line break of its markup', function () {
    $html = Blade::render('<tk:text class="whitespace-pre-line">'."\n    One\n    two\n".'</tk:text>');

    $this->assertMatchesRegularExpression('/"\s*>One\n    two<\/p>/', $html);
    $this->assertMatchesRegularExpression('/>Save<\/button>/', Blade::render('<tk:button>  Save  </tk:button>'));
    $this->assertStringContainsString('</a>', Blade::render('<tk:link href="/x" as="a">Go</tk:link>'));
});

test('element joins its parts with one space, so whitespace-pre-line shows no line break between them', function () {
    $bare = fn (string $html) => preg_replace('/<(\w+)(?:"[^"]*"|[^>"])*>/', '<$1>', $html);

    $this->assertSame("<p>Hello <span><span>New</span></span> <kbd>K</kbd></p>\n", $bare(Blade::render('<tk:text class="whitespace-pre-line" badge="New" kbd="K">Hello</tk:text>')));
    $this->assertSame("<p><span><span><b>i</b></span> <span><span>3</span></span></span> Inbox</p>\n", $bare(Blade::render('<tk:text label="Inbox" icon-dot="3" :icon="new \Illuminate\Support\HtmlString(\'<b>i</b>\')" />')));
});

test('element trims its parts across the morph markers of livewire, keeping the markers and the slot', function () {
    $component = Livewire::test(new class extends Component
    {
        public bool $show = true;

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:text class="whitespace-pre-line" badge="New">Hello @if ($show) <b>you</b> @endif</tk:text>
                </div>
            BLADE;
        }
    });

    $p = fn () => preg_replace('/<(\w+)(?:"[^"]*"|[^>"])*>/', '<$1>', str($component->html())->after('-->')->beforeLast('<!--')->trim()->toString());

    $this->assertStringContainsString('<!--[if BLOCK]><![endif]-->Hello <!--[if BLOCK]><![endif]--> <b>you</b><!--[if ENDBLOCK]>', $p());
    $this->assertSame(substr_count($p(), '<!--[if BLOCK]>'), substr_count($p(), '<!--[if ENDBLOCK]>'));
    $this->assertSame('<p>Hello  <b>you</b> <span><span>New</span></span></p>', trim(preg_replace('/<!--\[if (END)?BLOCK\]><!\[endif\]-->/', '', $p())));

    $component->set('show', false);

    $this->assertSame('<p>Hello <span><span>New</span></span></p>', trim(preg_replace('/<!--\[if (END)?BLOCK\]><!\[endif\]-->/', '', $p())));
});

test('element keeps livewire off the current state of its wire:navigate links and gives the rule to follow when persisted', function () {
    $link = fn (string $blade) => str(Blade::render($blade))->match('/<a[^>]*>/')->toString();

    $auto = $link('<tk:link href="/users?tab=a" exact :match-query="false">Users</tk:link>');
    $this->assertStringContainsString('wire:current.ignore=""', $auto);
    $this->assertStringContainsString('data-tallkit-current="exact path"', $auto);

    $explicit = $link('<tk:link href="/users" current="step">Users</tk:link>');
    $this->assertStringContainsString('wire:current.ignore=""', $explicit);
    $this->assertStringNotContainsString('data-tallkit-current', $explicit);
    $this->assertStringContainsString('aria-current="step"', $explicit);

    $own = $link('<tk:link href="/users" wire:current="font-bold">Users</tk:link>');
    $this->assertStringNotContainsString('wire:current.ignore', $own);
    $this->assertStringNotContainsString('data-tallkit-current', $own);

    $this->assertStringNotContainsString('wire:current', $link('<tk:link href="/report.pdf">Report</tk:link>'));
    $this->assertStringNotContainsString('wire:current', $link('<tk:link href="/users" :navigate="false">Users</tk:link>'));
});

test('a link opened in a new tab gets noopener noreferrer, added to a rel of its own unless it is empty', function () {
    foreach ([
        '<tk:element href="https://example.com" external>X</tk:element>',
        '<tk:element href="https://example.com" target="_blank">X</tk:element>',
        '<tk:nav><tk:nav.item href="https://example.com" external>X</tk:nav.item></tk:nav>',
        '<tk:menu><tk:menu.item href="https://example.com" external>X</tk:menu.item></tk:menu>',
        '<tk:breadcrumb><tk:breadcrumb.item href="https://example.com" external>X</tk:breadcrumb.item></tk:breadcrumb>',
        '<tk:button href="https://example.com" target="_blank">X</tk:button>',
    ] as $tag) {
        $this->assertSame(1, substr_count(Blade::render($tag), 'rel="noopener noreferrer"'), $tag);
    }

    $this->assertStringContainsString('rel="me noopener noreferrer"', Blade::render('<tk:element href="https://example.com" external rel="me">X</tk:element>'));
    $this->assertStringContainsString('rel="noreferrer nofollow noopener"', Blade::render('<tk:element href="https://example.com" external rel="noreferrer nofollow">X</tk:element>'));
    $this->assertStringContainsString('rel="NoOpener noreferrer"', Blade::render('<tk:element href="https://example.com" external rel="NoOpener noreferrer">X</tk:element>'));
    $this->assertStringContainsString('rel="me"', Blade::render('<tk:element href="https://example.com" rel="me">X</tk:element>'));
    $this->assertStringNotContainsString('noopener', Blade::render('<tk:element href="https://example.com" external rel="">X</tk:element>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:element href="https://example.com" target="_self">X</tk:element>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:element href="/x">X</tk:element>'));
});

test('a shown label names a link or button with its badge, suffix and kbd, so it gets no aria-label', function () {
    $tag = fn (string $blade) => str(Blade::render($blade))->match('/<(?:a|button)\b(?:[^>"]|"[^"]*")*>/')->toString();

    foreach ([
        '<tk:nav><tk:nav.item label="Inbox" badge="12" href="/inbox" /></tk:nav>',
        '<tk:menu><tk:menu.item label="Copy" kbd="⌘C" /></tk:menu>',
        '<tk:button label="Save" suffix="draft" />',
        '<tk:link href="/a" label="Docs" />',
        '<tk:button label="Save" info="Saves a draft" />',
    ] as $blade) {
        $this->assertStringNotContainsString('aria-label', $tag($blade), $blade);
    }

    $this->assertStringContainsString('aria-label="Close"', $tag('<tk:button icon="x" tooltip="Close" />'));
    $this->assertStringContainsString('aria-label="Save"', $tag('<tk:button label="Save"><b>Keep</b></tk:button>'));
    $this->assertStringContainsString('aria-label="Mine"', $tag('<tk:button label="Save" badge="2" aria-label="Mine" />'));
});

test('an icon dot with a text says it to screen readers', function () {
    $html = Blade::render('<tk:nav><tk:nav.item label="Inbox" icon="inbox" icon-dot="New messages" href="/inbox" /></tk:nav>');
    $count = Blade::render('<tk:nav><tk:nav.item label="Inbox" icon="inbox" icon-dot="3" href="/inbox" /></tk:nav>');

    $this->assertMatchesRegularExpression('/>Inbox<\/span>\s*<span class="sr-only">New messages<\/span>/', $html);
    $this->assertStringNotContainsString('sr-only', $count);
    $this->assertMatchesRegularExpression('/>3<\/span>/', $count);
});

test('an icon dot text joins the name an aria-label or a tooltip gives', function () {
    $tooltip = withoutClasses(Blade::render('<tk:button icon="mdi:inbox" icon-dot="New messages" tooltip="Inbox" />'));
    $labelled = withoutClasses(Blade::render('<tk:button icon="mdi:inbox" icon-dot="New messages" aria-label="Inbox" label="Mail" />'));

    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Inbox New messages"/', $tooltip);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Inbox New messages"/', $labelled);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Inbox"/', withoutClasses(Blade::render('<tk:button icon="mdi:inbox" icon-dot="3" tooltip="Inbox" />')));
});

test('only a path to a known file type skips wire:navigate, not one with a dot in its last segment', function () {
    $link = fn (string $href) => Blade::render('<tk:link :$href>X</tk:link>', ['href' => $href]);

    foreach (['/users/john.doe', '/docs/v1.10', '/tags/node.js-tips', '/page.html', '/shop/item.v2'] as $href) {
        $this->assertStringContainsString('wire:navigate', $link($href), $href);
    }

    foreach (['/report.pdf', '/files/backup.ZIP', '/export.csv?x=1', '/img/a.webp#top', '/feed.xml', '/s/app.tar.gz'] as $href) {
        $this->assertStringNotContainsString('wire:navigate', $link($href), $href);
    }
});

test('a link with an action keeps the link, drops the action and says so in debug', function () {
    config(['app.debug' => true]);
    Log::spy();

    $html = Blade::render('<tk:button href="/users" action="save" label="Users" />');

    $this->assertStringContainsString('href="/users"', $html);
    $this->assertStringNotContainsString('wire:click', $html);
    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'action "save" is dropped') && str_contains($message, 'href "/users"'))->once();
});

test('a link opened in a new tab says so to screen readers', function () {
    app('translator')->addLines(['*.(opens in a new tab)' => '(abre em nova aba)'], 'pt_BR');
    app()->setLocale('pt_BR');

    $text = Blade::render('<tk:link href="https://example.com" external>Docs</tk:link>');
    $blank = Blade::render('<tk:button href="https://example.com" target="_blank" label="Site" />');
    $icon = Blade::render('<tk:button href="https://example.com" external icon="mdi:github" tooltip="GitHub" />');
    $card = Blade::render('<tk:card href="https://example.com" external title="Plans" />');

    $this->assertMatchesRegularExpression('/Docs\s*<span class="sr-only">\(abre em nova aba\)<\/span>/', $text);
    $this->assertStringContainsString('<span class="sr-only">(abre em nova aba)</span>', $blank);
    $this->assertStringContainsString('aria-label="GitHub (abre em nova aba)"', $icon);
    $this->assertStringContainsString('aria-label="Plans (abre em nova aba)"', $card);
    $this->assertStringNotContainsString('nova aba', Blade::render('<tk:link href="/docs">Docs</tk:link>'));
    $this->assertStringNotContainsString('nova aba', Blade::render('<tk:link href="https://example.com" target="_self">Docs</tk:link>'));
});

test('the terms links say they open in a new tab', function () {
    $html = Blade::render('<tk:terms.acceptance name="terms" terms-of-service="https://example.com/terms" />');

    $this->assertMatchesRegularExpression('/<a [^>]*target="_blank"[^>]*>Terms of Service<span class="sr-only"> \(opens in a new tab\)<\/span><\/a>/', $html);
});
