<?php

namespace TALLKit\Tests\Feature\Livewire;

use Livewire\Component;
use Livewire\Livewire;
use TALLKit\TALLKit;

class IslandsForm extends Component
{
    public int $count = 0;

    public function bump(): void
    {
        $this->count++;
        $this->skipRender();
        $this->renderIsland('counter');
    }

    public function render()
    {
        return <<<'BLADE'
            <div>
                <tk:input label="Before" />
                <tk:card>
                    @island(name: 'counter')
                        <tk:input label="Inside" />
                        <span>{{ $count }}</span>
                    @endisland
                </tk:card>
            </div>
            BLADE;
    }
}

function islandFieldIds(string $html): array
{
    preg_match_all('/<input\b[^>]*\sid="(tallkit-[^"]+)"/', $html, $matches);

    return $matches[1];
}

test('a field inside an island keeps its id when only the island renders', function () {
    $component = Livewire::test(IslandsForm::class);
    $mounted = islandFieldIds($component->html());

    $component->call('bump');
    $fragment = implode('', $component->effects['islandFragments']);

    $this->assertStringContainsString('<span>1</span>', $fragment);
    $this->assertCount(2, $mounted);
    $this->assertSame([$mounted[1]], islandFieldIds($fragment));
    $this->assertSame([], TALLKit::$tagPath);
});

test('an island inside a component tag stays when the whole component renders again', function () {
    $component = Livewire::test(IslandsForm::class);

    $component->call('$refresh');
    $html = $component->html();

    $this->assertMatchesRegularExpression('/data-tallkit-card[^>]*>.*<!--\\[if FRAGMENT:[^\\]]+\\]><!\\[endif\\]-->/s', $html);
});
