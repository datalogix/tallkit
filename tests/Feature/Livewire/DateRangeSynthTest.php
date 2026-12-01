<?php

namespace TALLKit\Tests\Feature\Livewire;

use Carbon\Carbon;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\ComponentContext;
use TALLKit\Livewire\DateRange;
use TALLKit\Livewire\DateRangePreset;
use TALLKit\Livewire\DateRangeSynth;

beforeEach(function () {
    Carbon::setTestNow('2024-05-15 10:30:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function synth(?object $component = null): DateRangeSynth
{
    return new DateRangeSynth(new ComponentContext($component ?? new class extends Component {}), 'range');
}

function dates(?DateRange $range): ?array
{
    return $range ? [$range->start()?->format('Y-m-d'), $range->end()?->format('Y-m-d'), $range->preset()?->value] : null;
}

test('match', function () {
    $this->assertTrue(DateRangeSynth::match(DateRange::today()));
    $this->assertFalse(DateRangeSynth::match(Carbon::now()));
    $this->assertTrue(DateRangeSynth::matchByType(DateRange::class));
    $this->assertFalse(DateRangeSynth::matchByType(Carbon::class));
});

test('dehydrate', function () {
    $dehydrate = fn ($range) => synth()->dehydrate($range, fn () => null);

    $this->assertSame([['start' => '2024-01-05', 'end' => '2024-01-10'], []], $dehydrate(DateRange::between('2024-01-05', '2024-01-10')));
    $this->assertSame([['start' => '2024-01-05', 'end' => null], []], $dehydrate(DateRange::between('2024-01-05')));
    $this->assertSame([['start' => '2024-05-15', 'end' => '2024-05-15', 'preset' => 'today'], []], $dehydrate(DateRange::today()));
});

test('unwrap for validation', function () {
    $this->assertSame(
        ['start' => '2024-01-05', 'end' => '2024-01-10', 'preset' => 'custom'],
        DateRangeSynth::unwrapForValidation(DateRange::custom('2024-01-05', '2024-01-10')),
    );
});

test('hydrate', function () {
    $hydrate = fn ($value) => dates(synth()->hydrate($value, []));

    $this->assertSame(['2024-01-05', '2024-01-10', null], $hydrate(['start' => '2024-01-05', 'end' => '2024-01-10']));
    $this->assertSame(['2024-01-05', null, null], $hydrate(['start' => '2024-01-05']));
    $this->assertSame(['2024-01-05', '2024-01-10', 'custom'], $hydrate(['start' => '2024-01-05', 'end' => '2024-01-10', 'preset' => 'custom']));
    $this->assertSame(['2024-05-13', '2024-05-19', 'thisWeek'], $hydrate(['start' => '1999-01-01', 'preset' => 'thisWeek']));
    $this->assertSame(['2020-01-01', '2024-05-15', 'allTime'], $hydrate(['start' => '2020-01-01', 'preset' => 'allTime']));
    $this->assertNull($hydrate(['preset' => 'allTime']));
    $this->assertSame(['2024-01-05', '2024-01-10', null], $hydrate(['start' => '2024-01-05', 'end' => '2024-01-10', 'preset' => 'unknown']));
    $this->assertNull($hydrate(['start' => 123456, 'end' => '2024-01-10']));
    $this->assertSame(['2024-01-05', '2024-01-10', null], $hydrate(['start' => '2024-01-05', 'end' => '2024-01-10', 'preset' => ['today']]));
    $this->assertNull($hydrate(123));
    $this->assertNull($hydrate([]));
});

test('hydrate from string', function () {
    $this->assertSame(['2024-01-05', '2024-01-10', null], dates(synth()->hydrate('2024-01-05/2024-01-10', [])));
    $this->assertSame(['2024-01-05', null, null], dates(DateRangeSynth::hydrateFromType(DateRange::class, '2024-01-05')));
});

test('set start and end', function () {
    $synth = synth();
    $target = DateRange::custom('2024-01-05', '2024-01-10');

    $synth->set($target, 'start', '2024-01-07');
    $this->assertSame(['2024-01-07', '2024-01-10', null], dates($target));

    $synth->set($target, 'end', '2024-01-20');
    $this->assertSame(['2024-01-07', '2024-01-20', null], dates($target));

    $synth->set($target, 'end', '');
    $this->assertSame(['2024-01-07', null, null], dates($target));
});

test('set ignores unreadable values', function () {
    $synth = synth();
    $target = $original = DateRange::between('2024-01-05', '2024-01-10');

    $synth->set($target, 'start', 'not a date');
    $synth->set($target, 'start', 20240101);
    $synth->set($target, 'end', ['2024-01-01']);
    $synth->set($target, 'other', '2024-01-01');

    $this->assertSame($original, $target);
});

test('set preset', function () {
    $synth = synth();
    $target = DateRange::between('2024-01-05', '2024-01-10');

    $synth->set($target, 'preset', 'unknown');
    $this->assertSame(['2024-01-05', '2024-01-10', null], dates($target));

    $synth->set($target, 'preset', 123);
    $this->assertSame(['2024-01-05', '2024-01-10', null], dates($target));

    $synth->set($target, 'preset', 'custom');
    $this->assertSame(['2024-01-05', '2024-01-10', 'custom'], dates($target));

    $synth->set($target, 'preset', 'yesterday');
    $this->assertSame(['2024-05-14', '2024-05-14', 'yesterday'], dates($target));

    $synth->set($target, 'preset', 'allTime');
    $this->assertSame(['2024-05-14', '2024-05-15', 'allTime'], dates($target));
});

test('set all time preset uses the component start', function () {
    $component = new class extends Component
    {
        public array $properties = [];

        public function dateRangeAllTimeStart($property)
        {
            $this->properties[] = $property;

            return '2019-06-01';
        }
    };

    $target = DateRange::between('2024-01-05', '2024-01-10');

    synth($component)->set($target, 'preset', 'allTime', 'range');

    $this->assertSame(['2019-06-01', '2024-05-15', 'allTime'], dates($target));
    $this->assertSame(['range'], $component->properties);
});

test('unset', function () {
    $synth = synth();

    $target = DateRange::custom('2024-01-05', '2024-01-10');
    $synth->unset($target, 'preset');
    $this->assertSame(['2024-01-05', '2024-01-10', null], dates($target));

    $synth->unset($target, 'other');
    $this->assertSame(['2024-01-05', '2024-01-10', null], dates($target));

    $synth->unset($target, 'end');
    $this->assertSame(['2024-01-05', null, null], dates($target));

    $synth->unset($target, 'start');
    $this->assertNull($target);
});

test('livewire round trip', function () {
    $component = Livewire::test(new class extends Component
    {
        public ?DateRange $range = null;

        public function mount()
        {
            $this->range = DateRange::custom('2024-01-05', '2024-01-10');
        }

        public function validateRange()
        {
            $this->validate(['range.start' => 'required|date', 'range.preset' => 'in:custom']);
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $this->assertSame(
        [['start' => '2024-01-05', 'end' => '2024-01-10', 'preset' => 'custom'], ['s' => 'tallkit-date-range']],
        $component->snapshot['data']['range'],
    );

    $component->call('validateRange')->assertHasNoErrors();

    $component->set('range.start', '2024-01-08');
    $this->assertSame(['2024-01-08', '2024-01-10', null], dates($component->get('range')));

    $component->set('range.preset', 'today');
    $this->assertSame(['2024-05-15', '2024-05-15', 'today'], dates($component->get('range')));

    $component->call('validateRange')->assertHasErrors(['range.preset']);

    $component->set('range', '2024-02-01/2024-02-03');
    $this->assertSame(['2024-02-01', '2024-02-03', null], dates($component->get('range')));
});

test('livewire hydrates a null property from its type', function () {
    $component = Livewire::test(new class extends Component
    {
        public ?DateRange $range = null;

        public function render()
        {
            return '<div></div>';
        }
    });

    $component->set('range', '2024-02-01/2024-02-03');

    $this->assertInstanceOf(DateRange::class, $component->get('range'));
    $this->assertSame(['2024-02-01', '2024-02-03', null], dates($component->get('range')));
});

test('preset value round trips', function () {
    $this->assertSame(DateRangePreset::Today, synth()->hydrate(['preset' => 'today'], [])->preset());
});

test('the browser dates win over a recalculated preset', function () {
    config(['app.timezone' => 'UTC']);
    Carbon::setTestNow('2024-05-16 01:00:00');

    $this->assertSame(
        ['2024-05-15', '2024-05-15', 'today'],
        dates(synth()->hydrate(['start' => '2024-05-15', 'end' => '2024-05-15', 'preset' => 'today'], [])),
    );
});

test('changed dates drop the preset', function () {
    $range = DateRange::today();
    $range->setEndDate('2030-01-01');

    $this->assertSame([['start' => '2024-05-15', 'end' => '2030-01-01'], []], synth()->dehydrate($range, fn () => null));
});

test('only a real date from the browser is read', function () {
    foreach (['@0', '+1000 years', '2024-02-30', '9999999-01-01', 'first monday of next month', '2024-5-1'] as $value) {
        $this->assertNull(synth()->hydrate(['start' => $value], []), $value);

        $range = DateRange::between('2024-01-05', '2024-01-10');
        synth()->set($range, 'start', $value);
        $this->assertSame(['2024-01-05', '2024-01-10', null], dates($range), $value);
    }
});
