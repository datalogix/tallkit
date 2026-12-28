<?php

namespace TALLKit\Tests\Unit\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Form;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;
use TALLKit\TALLKit as TALLKitClass;

enum InteractsWithLivewireStatus: string
{
    case Active = 'active';
}

class InteractsWithLivewireForm extends Form
{
    public ?Carbon $date = null;
}

class InteractsWithLivewireProbe extends Component
{
    public static ?string $referer = null;

    public static array $captured = [];

    public InteractsWithLivewireForm $form;

    public ?Carbon $date = null;

    public string|Carbon|null $when = null;

    public int $count = 0;

    public $untyped;

    #[Url]
    public string $search = 'bob';

    #[Url(as: 'st')]
    public ?InteractsWithLivewireStatus $status = InteractsWithLivewireStatus::Active;

    #[Url]
    public array $tags = [];

    #[Url]
    public string $uninitialized;

    public string $plain = 'plain';

    public function render()
    {
        if (static::$referer !== null) {
            request()->headers->set('referer', static::$referer);
        }

        return <<<'BLADE'
        <div>@php(\TALLKit\Tests\Unit\Concerns\InteractsWithLivewireProbe::capture())</div>
        BLADE;
    }

    public static function capture(): void
    {
        static::$captured[] = [
            'rendering' => TALLKit::isRenderingLivewire(),
            'component' => TALLKit::livewireComponent()?->getId(),
            'livewire-request' => request()->hasHeader('X-Livewire'),
            'sort-state' => TALLKit::tableSortState(),
            'sort-href' => TALLKit::tableSortHref('id', 'asc'),
            'is' => [
                'date' => TALLKit::isLivewirePropertyOfType('date', \DateTimeInterface::class),
                'when' => TALLKit::isLivewirePropertyOfType('when', \DateTimeInterface::class),
                'count' => TALLKit::isLivewirePropertyOfType('count', \DateTimeInterface::class),
                'untyped' => TALLKit::isLivewirePropertyOfType('untyped', \DateTimeInterface::class),
                'missing' => TALLKit::isLivewirePropertyOfType('missing', \DateTimeInterface::class),
                'form.date' => TALLKit::isLivewirePropertyOfType('form.date', \DateTimeInterface::class),
                'form.missing' => TALLKit::isLivewirePropertyOfType('form.missing', \DateTimeInterface::class),
                'nothing.date' => TALLKit::isLivewirePropertyOfType('nothing.date', \DateTimeInterface::class),
            ],
        ];
    }
}

class InteractsWithLivewireUrlForm extends Form
{
    #[Url]
    public string $q = '';

    #[Locked]
    public int $id = 1;

    public array $data = [];
}

class InteractsWithLivewireUrlProbe extends Component
{
    public static array $captured = [];

    public InteractsWithLivewireUrlForm $filters;

    #[Url(except: 'all')]
    public string $kind = 'all';

    #[Url(keep: true)]
    public string $tab = '';

    public function render()
    {
        request()->headers->set('referer', 'http://localhost/posts');

        return <<<'BLADE'
        <div>@php(\TALLKit\Tests\Unit\Concerns\InteractsWithLivewireUrlProbe::capture())</div>
        BLADE;
    }

    public static function capture(): void
    {
        static::$captured[] = [
            'query' => (fn () => $this->currentQuery())->call(app('tallkit')),
            'wire' => collect(['filters.q', 'filters.id', 'filters.missing', 'filters.data.name', 'kind', 'missing'])
                ->mapWithKeys(fn ($name) => [$name => TALLKit::fieldContext(new ComponentAttributeBag(['name' => $name]))[5]])
                ->all(),
        ];
    }
}

class InteractsWithLivewireMountProbe extends Component
{
    public static array $captured = [];

    #[Url]
    public string $status = '';

    public function mount()
    {
        $this->status = 'active';
    }

    public function render()
    {
        request()->headers->set('referer', 'http://localhost/orders?status=active');

        return <<<'BLADE'
        <div>@php(\TALLKit\Tests\Unit\Concerns\InteractsWithLivewireMountProbe::$captured[] = (fn () => $this->currentQuery())->call(app('tallkit')))</div>
        BLADE;
    }
}

beforeEach(function () {
    app('livewire')->flushState();
    InteractsWithLivewireProbe::$captured = [];
    InteractsWithLivewireProbe::$referer = null;
});

function setInstalled(?bool $installed): void
{
    (new \ReflectionProperty(TALLKitClass::class, 'livewireInstalled'))->setValue(null, $installed);
}

test('outside a component', function () {
    $this->assertTrue(TALLKit::isLivewireInstalled());
    $this->assertFalse(TALLKit::isRenderingLivewire());
    $this->assertNull(TALLKit::livewireComponent());
    $this->assertFalse(TALLKit::hasRenderedLivewireComponent());
    $this->assertFalse(TALLKit::isLivewirePropertyOfType('date', \DateTimeInterface::class));
});

test('inside a component', function () {
    $component = Livewire::test(InteractsWithLivewireProbe::class);
    $captured = InteractsWithLivewireProbe::$captured[0];

    $this->assertTrue($captured['rendering']);
    $this->assertSame($component->id(), $captured['component']);
    $this->assertSame([
        'date' => true,
        'when' => true,
        'count' => false,
        'untyped' => false,
        'missing' => false,
        'form.date' => true,
        'form.missing' => false,
        'nothing.date' => false,
    ], $captured['is']);
    $this->assertFalse(TALLKit::isRenderingLivewire());
});

test('component rendered', function () {
    $this->assertFalse(TALLKit::hasRenderedLivewireComponent());

    Livewire::component('interacts-with-livewire-probe', InteractsWithLivewireProbe::class);
    Blade::render('<livewire:interacts-with-livewire-probe />');

    $this->assertTrue(TALLKit::hasRenderedLivewireComponent());
});

test('query of the first render comes from the request', function () {
    $component = Livewire::withQueryParams(['sortBy' => 'name', 'sortDirection' => 'desc', 'page' => 2])
        ->test(InteractsWithLivewireProbe::class);
    $captured = InteractsWithLivewireProbe::$captured[0];

    $this->assertFalse($captured['livewire-request']);
    $this->assertSame(['name', 'desc'], $captured['sort-state']);
    $this->assertStringEndsWith('?sortBy=id&sortDirection=asc', $captured['sort-href']);
    $this->assertStringNotContainsString('page=', $captured['sort-href']);
});

test('query of a livewire update comes from the referer and url properties', function () {
    InteractsWithLivewireProbe::$referer = 'http://localhost/users?sortBy=name&sortDirection=desc&tags=old&st=old&page=4&keep=1';

    $component = Livewire::test(InteractsWithLivewireProbe::class)->call('$refresh');
    $captured = end(InteractsWithLivewireProbe::$captured);

    $this->assertTrue($captured['livewire-request']);
    $this->assertSame(['name', 'desc'], $captured['sort-state']);
    $this->assertSame(
        url($component->snapshot['memo']['path']).'?sortBy=id&sortDirection=asc&st=active&keep=1&search=bob',
        $captured['sort-href'],
    );
});

test('query of a livewire update follows url except keep and forms', function () {
    InteractsWithLivewireUrlProbe::$captured = [];

    $component = Livewire::test(InteractsWithLivewireUrlProbe::class)->set('kind', 'news')->set('filters.q', 'x');

    $this->assertSame(['kind' => 'news', 'tab' => '', 'q' => 'x'], end(InteractsWithLivewireUrlProbe::$captured)['query']);

    $component->set('kind', 'all');

    $this->assertSame(['tab' => '', 'q' => 'x'], end(InteractsWithLivewireUrlProbe::$captured)['query']);
});

test('query of a livewire update keeps a url property set in mount back at its default', function () {
    InteractsWithLivewireMountProbe::$captured = [];

    Livewire::test(InteractsWithLivewireMountProbe::class)->set('status', '');

    $this->assertSame(['status' => ''], end(InteractsWithLivewireMountProbe::$captured));
});

test('auto wire model checks every segment on forms', function () {
    InteractsWithLivewireUrlProbe::$captured = [];

    Livewire::test(InteractsWithLivewireUrlProbe::class);

    $this->assertSame([
        'filters.q' => 'filters.q',
        'filters.id' => false,
        'filters.missing' => false,
        'filters.data.name' => 'filters.data.name',
        'kind' => 'kind',
        'missing' => false,
    ], InteractsWithLivewireUrlProbe::$captured[0]['wire']);
});

test('livewire property without a current component', function () {
    $this->assertFalse((fn () => $this->isLivewirePropertyBindable('count'))->call(app('tallkit')));
});

test('query of a livewire request without component', function () {
    $this->app->instance('request', Request::create(
        '/livewire/update',
        'POST',
        ['components' => [['snapshot' => json_encode(['memo' => ['path' => 'users']])]]],
        server: ['HTTP_X_LIVEWIRE' => '1', 'HTTP_REFERER' => 'http://localhost/users?q=a&sortBy=email&page=2'],
    ));

    $this->assertSame(['email', 'asc'], TALLKit::tableSortState());
    $this->assertSame('http://localhost/users?q=a&sortBy=name&sortDirection=desc', TALLKit::tableSortHref('name', 'desc'));
});

test('live model', function () {
    $this->assertSame('search', TALLKit::livewireLiveModel(new ComponentAttributeBag(['wire:model.live.debounce' => 'search'])));
    $this->assertNull(TALLKit::livewireLiveModel(new ComponentAttributeBag(['wire:model' => 'search'])));
    $this->assertNull(TALLKit::livewireLiveModel(new ComponentAttributeBag(['wire:model.blur' => 'search'])));
    $this->assertNull(TALLKit::livewireLiveModel(new ComponentAttributeBag));
});

test('without livewire installed', function () {
    setInstalled(false);

    try {
        $this->app->instance('request', Request::create('/users?sortBy=name', server: ['HTTP_X_LIVEWIRE' => '1']));

        $this->assertFalse(TALLKit::isLivewireInstalled());
        $this->assertFalse(TALLKit::isRenderingLivewire());
        $this->assertNull(TALLKit::livewireComponent());
        $this->assertFalse(TALLKit::hasRenderedLivewireComponent());
        $this->assertNull(TALLKit::livewireLiveModel(new ComponentAttributeBag(['wire:model.live' => 'search'])));
        $this->assertSame(['name', 'asc'], TALLKit::tableSortState());
        $this->assertSame('http://localhost/users?sortBy=id&sortDirection=asc', TALLKit::tableSortHref('id', 'asc'));
    } finally {
        setInstalled(null);
    }
});
