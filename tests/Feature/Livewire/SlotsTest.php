<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\View\ComponentSlot;
use Livewire\Component;
use Livewire\Features\SupportSlots\PlaceholderSlot;
use Livewire\Features\SupportSlots\Slot;
use Livewire\Livewire;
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
