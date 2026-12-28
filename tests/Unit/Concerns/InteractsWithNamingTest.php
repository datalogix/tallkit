<?php

namespace TALLKit\Tests\Unit\Concerns;

use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;

class InteractsWithNamingCapture
{
    public static array $captured = [];
}

test('data key and event name use the prefix', function () {
    $this->assertSame('data-tallkit-field', TALLKit::dataKey('field'));
    $this->assertSame('tallkit:open', TALLKit::eventName('open'));
    $this->assertSame('__tallkitToastQueue', TALLKit::globalKey('ToastQueue'));
});

test('data selector with and without value', function () {
    $this->assertSame('[data-tallkit-tab]', TALLKit::dataSelector('tab'));
    $this->assertSame('[data-tallkit-tab]', TALLKit::dataSelector('tab', ''));
    $this->assertSame('[data-tallkit-tab="0"]', TALLKit::dataSelector('tab', 0));
    $this->assertSame('[data-tallkit-tab="a\"b\\\\c"]', TALLKit::dataSelector('tab', 'a"b\\c'));
});

test('storage key joins parts', function () {
    $this->assertSame('tallkit', TALLKit::storageKey());
    $this->assertSame('tallkit.table.columns', TALLKit::storageKey('table', 'columns'));
    $this->assertNull(TALLKit::storageKey('a', ''));
});

test('element id slugs parts and skips empty ones', function () {
    $this->assertSame('tallkit-my-prefix-name-my-suffix', TALLKit::elementId('My Prefix', 'name', 'My Suffix'));
    $this->assertSame('tallkit-name', TALLKit::elementId(null, 'name'));
    $this->assertSame('tallkit-modal-user-email', TALLKit::elementId('modal', 'user.email'));
    $this->assertSame(TALLKit::elementId('modal', 'a'), TALLKit::elementId('modal', 'a'));
});

test('random id is new on every call', function () {
    $this->assertMatchesRegularExpression('/^tallkit-modal-[a-z0-9]{8}$/', TALLKit::randomId('modal'));
    $this->assertMatchesRegularExpression('/^tallkit-[a-z0-9]{8}$/', TALLKit::randomId());
    $this->assertNotSame(TALLKit::randomId(), TALLKit::randomId());
    $this->assertMatchesRegularExpression('/^tallkit-disclosure-[a-z0-9]{8}-trigger$/', TALLKit::randomId('disclosure', 'trigger'));
});

test('id part keeps slugs and hashes anything else', function () {
    $this->assertSame('email', TALLKit::idPart('email'));
    $this->assertSame('42', TALLKit::idPart(42));
    $this->assertSame('user-name-'.TALLKit::shortHash('User Name'), TALLKit::idPart('User Name'));
    $this->assertSame('user-email', TALLKit::idPart('user.email'));
    $this->assertSame('items-0-name', TALLKit::idPart('items.0..name'));
    $this->assertSame('items-0', TALLKit::idPart('items[0]'));
    $this->assertSame('tallkit-0', TALLKit::elementId(null, 0));
});

test('short hash is a fixed-width fnv-1a in base 36', function () {
    $this->assertSame(str_pad(base_convert(hash('fnv1a32', 'abc'), 16, 36), 7, '0', STR_PAD_LEFT), TALLKit::shortHash('abc'));
    $this->assertMatchesRegularExpression('/^[a-z0-9]{7}$/', TALLKit::shortHash('a'));
});

test('naming matches the script on the shared fixture', function () {
    $fixture = json_decode(file_get_contents(__DIR__.'/../../fixtures/naming.json'), true);

    foreach ($fixture['shortHash'] as [$value, $expected]) {
        $this->assertSame($expected, TALLKit::shortHash($value), $value);
    }

    foreach ($fixture['idPart'] as [$value, $expected]) {
        $this->assertSame($expected, TALLKit::idPart($value), $value);
    }

    foreach ($fixture['elementId'] as [$arguments, $expected]) {
        $this->assertSame($expected, TALLKit::elementId(...$arguments));
    }
});

test('stable id counts per name and normalizes dots and brackets', function () {
    $this->assertSame('tallkit-field-user-email', TALLKit::stableId('field', 'user.email'));
    $this->assertSame('tallkit-field-user-email-2', TALLKit::stableId('field', 'user[email]'));
    $this->assertSame('tallkit-field-user-email-label', TALLKit::stableId('field', 'user.email', 'label'));
});

test('stable id without name uses a counter', function () {
    $this->assertSame('tallkit-field-1', TALLKit::stableId('field'));
    $this->assertSame('tallkit-field-2', TALLKit::stableId('field', '...'));
    $this->assertSame('tallkit-modal-1', TALLKit::stableId('modal'));
});

test('stable id skips ids already taken', function () {
    $this->assertSame('tallkit-field-1', TALLKit::stableId('field'));
    $this->assertSame('tallkit-field-1-2', TALLKit::stableId('field', '1'));
    $this->assertTrue(isset(app('tallkit')->state('ids')['#tallkit-field-1-2']));
});

test('stable id is scoped by the livewire component', function () {
    InteractsWithNamingCapture::$captured = [];

    $component = Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
            <div>@php(\TALLKit\Tests\Unit\Concerns\InteractsWithNamingCapture::$captured[] = TALLKit::stableId('field', 'email'))</div>
            BLADE;
        }
    });

    $id = strtolower($component->id());

    $this->assertSame(["tallkit-field-{$id}-email"], InteractsWithNamingCapture::$captured);
});
