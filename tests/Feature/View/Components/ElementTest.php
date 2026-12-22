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
