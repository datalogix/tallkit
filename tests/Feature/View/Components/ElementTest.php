<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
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

test('a link opened in a new tab gets noopener noreferrer unless it has a rel of its own', function () {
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

    $this->assertStringContainsString('rel="me"', Blade::render('<tk:element href="https://example.com" external rel="me">X</tk:element>'));
    $this->assertStringNotContainsString('noopener', Blade::render('<tk:element href="https://example.com" external rel="">X</tk:element>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:element href="https://example.com" target="_self">X</tk:element>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:element href="/x">X</tk:element>'));
});
