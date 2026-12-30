<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\TALLKit;

class StableIdsForm extends Component
{
    public bool $show = false;

    public function render()
    {
        return <<<'BLADE'
            <div>
                @if ($show)
                    <tk:input label="Extra" data-extra />
                @endif
                <tk:input label="A" />
                <tk:card><tk:textarea label="B" /><tk:select label="C" :options="['a' => 'A']" /></tk:card>
                @foreach ([1, 2] as $row)
                    <tk:input label="Row" />
                @endforeach
                <tk:tab.group><tk:tab.tabs><tk:tab label="One" /></tk:tab.tabs></tk:tab.group>
            </div>
            BLADE;
    }
}

class StableIdsChild extends Component
{
    public function render()
    {
        return '<div><tk:input label="Child" /></div>';
    }
}

function stableFieldIds(string $html): array
{
    preg_match_all('/<(?:input|textarea|select|button)\b(?![^>]*data-extra)[^>]*\sid="(tallkit-[^"]+)"/', $html, $matches);

    return $matches[1];
}

test('a field without a name keeps its id inside livewire when one above it comes and goes', function () {
    $component = Livewire::test(StableIdsForm::class);
    $before = stableFieldIds($component->html());

    $component->set('show', true);
    $shown = $component->html();

    $component->set('show', false);

    $this->assertCount(6, $before);
    $this->assertSame($before, array_unique($before));
    $this->assertSame($before, stableFieldIds($shown));
    $this->assertSame($before, stableFieldIds($component->html()));
    $this->assertMatchesRegularExpression('/<input(?=[^>]*data-extra)[^>]*id="tallkit-field-/', $shown);
});

test('a livewire component gives its fields the ids it gives them alone, wherever it is rendered', function () {
    Livewire::component('stable-ids-child', StableIdsChild::class);

    $nested = Blade::render('<tk:card><tk:input label="Outside" /><livewire:stable-ids-child /></tk:card>');
    $alone = Livewire::test(StableIdsChild::class)->html();
    $place = fn (string $html) => preg_replace('/^tallkit-field-[a-z0-9]+-/', '', stableFieldIds(preg_replace('/^.*wire:id/s', '', $html))[0]);

    $this->assertSame($place($alone), $place($nested));
    $this->assertSame([], TALLKit::$tagPath);
});
