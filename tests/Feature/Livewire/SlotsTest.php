<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentSlot;
use Livewire\Component;
use Livewire\Features\SupportSlots\PlaceholderSlot;
use Livewire\Features\SupportSlots\Slot;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;
use TALLKit\TALLKit;

class SlotsChildButton extends Component
{
    public function render()
    {
        return <<<'BLADE'
            <div>
                <tk:button icon="pencil" tooltip="Edit">{{ $slot }}</tk:button>
                <tk:button icon="plus" tooltip="More" :label="$slots['label']" />
            </div>
            BLADE;
    }
}

class SlotsIsland extends Component
{
    public bool $show = false;

    public function render()
    {
        return <<<'BLADE'
            <div>
                <tk:button label="Save">@island(name: 'saved')@if ($show)<span>Saved</span>@endif @endisland</tk:button>
                <tk:section>@island(name: 'body')@if ($show)<p>Body</p>@endif @endisland</tk:section>
            </div>
            BLADE;
    }
}

class SlotsParent extends Component
{
    public function render()
    {
        return <<<'BLADE'
            <div>
                <livewire:tallkit.tests.feature.livewire.slots-child-button />
                <livewire:tallkit.tests.feature.livewire.slots-child-button>Save</livewire:tallkit.tests.feature.livewire.slots-child-button>
            </div>
            BLADE;
    }
}

test('an empty livewire slot is no content, a skipped one is', function () {
    $tallkit = app(TALLKit::class);

    $this->assertFalse($tallkit->hasContent(new ComponentSlot((new Slot('default', '', 'abc'))->toHtml())));
    $this->assertFalse($tallkit->hasContent(new ComponentSlot((new Slot('default', " \n<!-- c -->", 'abc', 'def'))->toHtml())));
    $this->assertFalse($tallkit->hasContent(new Slot('icon', '', 'abc')));
    $this->assertTrue($tallkit->hasContent(new ComponentSlot((new Slot('default', 'Save', 'abc'))->toHtml())));
    $this->assertTrue($tallkit->hasContent(new Slot('icon', 'Save', 'abc')));
    $this->assertTrue($tallkit->hasContent(new ComponentSlot((new PlaceholderSlot('default', 'abc'))->toHtml())));
    $this->assertTrue($tallkit->hasContent(new PlaceholderSlot('default', 'abc')));
});

test('an icon-only button in a livewire child without a slot keeps its tooltip as name', function () {
    Livewire::component('tallkit.tests.feature.livewire.slots-child-button', SlotsChildButton::class);

    $html = Livewire::test(SlotsParent::class)->html();

    preg_match_all('/<button\b(?:[^>"]|"[^"]*")*>/', $html, $buttons);

    $this->assertCount(4, $buttons[0]);
    $this->assertStringContainsString('aria-label="Edit"', $buttons[0][0]);
    $this->assertStringContainsString('aria-label="More"', $buttons[0][1]);
    $this->assertStringNotContainsString('aria-label="Edit"', $buttons[0][2]);
    $this->assertMatchesRegularExpression('/\bw-10\b/', $buttons[0][0]);
    $this->assertMatchesRegularExpression('/\bw-10\b/', $buttons[0][1]);
    $this->assertDoesNotMatchRegularExpression('/\bw-10\b/', $buttons[0][2]);
});

test('an empty livewire slot keeps its fragment markers where the label replaces it', function () {
    Livewire::component('tallkit.tests.feature.livewire.slots-child-button', SlotsChildButton::class);

    $html = Livewire::test(SlotsParent::class)->html();

    preg_match('/<button\b(?:[^>"]|"[^"]*")*>([\s\S]*?)<\/button>/', $html, $first);

    $this->assertSame(1, substr_count($first[1], '[if FRAGMENT:name=default|type=slot'));
    $this->assertSame(1, substr_count($first[1], '[if ENDFRAGMENT:name=default|type=slot'));
});

test('an empty island keeps its fragment markers, so a later render of it has where to go', function () {
    $html = Livewire::test(SlotsIsland::class)->html();

    preg_match('/<button\b((?:[^>"]|"[^"]*")*)>([\s\S]*?)<\/button>/', $html, $button);

    // The label sits between the markers: the island replaces it when it fills, a render that skips the island keeps it.
    $this->assertStringNotContainsString('aria-label', $button[1]);
    $this->assertMatchesRegularExpression('/\[if FRAGMENT:type=island\|name=saved[^>]*><!\[endif\]-->(?:\s|<!--\[if (?:END)?BLOCK\]><!\[endif\]-->)*Save(?:\s|<!--\[if (?:END)?BLOCK\]><!\[endif\]-->)*<!--\[if ENDFRAGMENT:type=island\|name=saved/', $button[2]);
    // A wrapper shown only with content shows for the empty island, where the render that skips it puts its markers.
    $this->assertMatchesRegularExpression('/data-tallkit-section-content[^>]*>\s*<!--\[if FRAGMENT:type=island\|name=body/', $html);
});

test('a time keeps an empty livewire slot around its text', function () {
    $markers = (new Slot('default', '', 'abc'))->toHtml();

    $html = Blade::render('<tk:time value="2026-12-01 10:00:00">'.$markers.'</tk:time>');

    $this->assertMatchesRegularExpression('/\[if FRAGMENT:name=default[^>]*><!\[endif\]-->[^<]+<!--\[if ENDFRAGMENT:name=default/', $html);
});

dataset('views with a default slot', function () {
    $directory = realpath(__DIR__.'/../../../resources/views');
    // Slots they never show empty: a session alert without a message, a banner without a tag, a trigger, a colgroup
    // without resizable columns, a time without a date, an upload's previews, an otp's boxes; the pagination parts need a
    // paginator, and a preview and an appearance view print their slot more than once.
    $skip = ['alert.session', 'cookie-banner', 'modal.confirm', 'table.colgroup', 'time', 'upload', 'otp', 'layout.auth', 'preview', 'appearance.view'];

    foreach (Finder::create()->files()->in($directory)->name('*.blade.php')->sortByName() as $file) {
        $parts = explode('/', substr($file->getRelativePathname(), 0, -10));

        if (count($parts) > 1 && end($parts) === $parts[count($parts) - 2]) {
            array_pop($parts);
        }

        $tag = implode('.', $parts);

        if (str_contains($file->getContents(), '$slot') && ! in_array($tag, $skip, true) && ! str_starts_with($tag, 'pagination')) {
            yield $tag => [$tag];
        }
    }
});

test('a view that drops an empty livewire slot still prints its fragment markers', function (string $tag) {
    $markers = (new Slot('default', '', 'abc'))->toHtml();

    foreach (['', ' label="Label"'] as $label) {
        $html = Blade::render('<tk:'.$tag.$label.'>'.$markers.'</tk:'.$tag.'>');

        $this->assertSame(1, substr_count($html, '[if FRAGMENT:name=default'), $tag.$label);
        $this->assertSame(1, substr_count($html, '[if ENDFRAGMENT:name=default'), $tag.$label);
    }
})->with('views with a default slot');
