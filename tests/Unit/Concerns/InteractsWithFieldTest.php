<?php

namespace TALLKit\Tests\Unit\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\Facades\TALLKit;
use TALLKit\Livewire\DateRange;

class InteractsWithFieldCapture
{
    public static array $captured = [];
}

function fieldContext(array $attributes = [], null|bool|string $label = null, ?string $id = null, array $scope = []): array
{
    return TALLKit::fieldContext(new ComponentAttributeBag($attributes), $label, $id, $scope);
}

test('field props and control props', function () {
    $this->assertSame(
        ['value', 'id', 'size', 'label', 'labelAppend', 'labelPrepend', 'description', 'help', 'badge', 'info', 'prefix', 'suffix', 'showError', 'color', 'placeholder', 'invalid', 'bag', 'wireModel'],
        array_keys(TALLKit::fieldProps()),
    );
    $this->assertSame([], array_filter(TALLKit::fieldProps(), fn ($value) => $value !== null));
    $this->assertSame(
        ['prepend' => null, 'append' => null, 'icon' => null, 'iconTrailing' => null, 'kbd' => null, 'loading' => null],
        TALLKit::fieldControlProps(),
    );
});

test('field context without attributes', function () {
    $this->assertSame([null, null, null, null, false, false, 'tallkit-field-1'], fieldContext());
});

test('field context derives field name label and id from name', function () {
    $attributes = new ComponentAttributeBag(['name' => 'user[address][street_id]', 'placeholder' => true, 'type' => 'text']);

    $this->assertSame(
        ['user[address][street_id]', 'user.address.street_id', 'Street', 'Street', false, false, 'tallkit-field-user-address-street-id'],
        TALLKit::fieldContext($attributes),
    );
    $this->assertSame(['type' => 'text'], $attributes->getAttributes());
});

test('field context label drops a camel case id', function () {
    $this->assertSame('User', TALLKit::fieldContext(new ComponentAttributeBag(['name' => 'form.userId']))[2]);
    $this->assertSame('Valid', TALLKit::fieldContext(new ComponentAttributeBag(['name' => 'valid']))[2]);
});

test('field context label skips wildcards and indexes', function () {
    $this->assertSame('Full Name', fieldContext(['name' => 'items[][full_name]'])[2]);
    $this->assertSame('items.*.full_name', fieldContext(['name' => 'items[][full_name]'])[1]);
    $this->assertSame('Tags', fieldContext(['name' => 'tags[]'])[2]);
    $this->assertSame('Email', fieldContext(['name' => 'emails.0.email'])[2]);
    $this->assertSame('0', fieldContext(['name' => '0'])[2]);
});

test('field context keeps given label and id', function () {
    $this->assertSame('Custom', fieldContext(['name' => 'email'], 'Custom')[2]);
    $this->assertFalse(fieldContext(['name' => 'email'], false)[2]);
    $this->assertSame('Email', fieldContext(['name' => 'email'], true)[2]);
    $this->assertSame('my-id', fieldContext(['name' => 'email'], id: 'my-id')[6]);
    $this->assertSame('Typed', fieldContext(['placeholder' => 'Typed'])[3]);
});

test('field context name falls back to wire model and x model', function () {
    $this->assertSame(['profile.name', 'profile.name'], array_slice(fieldContext(['wire:model.live' => 'profile.name']), 0, 2));
    $this->assertSame(['form.email', 'form.email'], array_slice(fieldContext(['x-model' => 'form.email']), 0, 2));
    $this->assertSame('real', fieldContext(['name' => 'real', 'wire:model' => 'other'])[0]);
});

test('field context invalid and bag', function () {
    app('view')->share('errors', (new ViewErrorBag)
        ->put('default', new MessageBag(['email' => ['Bad']]))
        ->put('login', new MessageBag(['password' => ['Bad']])));

    $this->assertTrue(fieldContext(['name' => 'email'])[4]);
    $this->assertFalse(fieldContext(['name' => 'password'])[4]);
    $this->assertTrue(fieldContext(['name' => 'password', 'bag' => 'login'])[4]);
    $this->assertTrue(fieldContext(['name' => 'password', 'error:bag' => 'login'])[4]);
    $this->assertTrue(fieldContext(['name' => 'password'], scope: ['bag' => 'login'])[4]);
    $this->assertSame('forced', fieldContext(['name' => 'password', 'invalid' => 'forced'])[4]);
    $this->assertFalse(fieldContext(['name' => 'email'], scope: ['invalid' => false])[4]);
});

test('field context stores the bag by id', function () {
    $id = fieldContext(['name' => 'password', 'bag' => 'login'])[6];

    $this->assertSame('login', TALLKit::fieldErrorBag($id));
    $this->assertNull(TALLKit::fieldErrorBag(fieldContext(['name' => 'email'])[6]));
    $this->assertNull(TALLKit::fieldErrorBag(null));
});

test('field context leaves out the label from the name when the tag has an accessible name', function () {
    $this->assertNull(fieldContext(['wire:model.live' => 'twoFactor', 'aria-label' => 'Two-factor authentication'])[2]);
    $this->assertNull(fieldContext(['name' => 'email', 'aria-labelledby' => 'heading'])[2]);
    $this->assertSame('Email', fieldContext(['name' => 'email', 'aria-label' => 'Mail'], true)[2]);
    $this->assertSame('Shown', fieldContext(['name' => 'email', 'aria-label' => 'Mail'], 'Shown')[2]);
    $this->assertSame('Email', fieldContext(['name' => 'email', 'aria-label' => 'Mail'], scope: ['placeholder' => true])[3]);
});

test('field context scope placeholder', function () {
    $this->assertSame('Email', fieldContext(['name' => 'email', 'placeholder' => 'x'], scope: ['placeholder' => true])[3]);
});

test('field context auto wire model inside livewire', function () {
    InteractsWithFieldCapture::$captured = [];

    Livewire::test(new class extends Component
    {
        public array $user = ['name' => ''];

        public string $email = '';

        #[Locked]
        public string $role = '';

        protected string $secret = '';

        public function render()
        {
            return <<<'BLADE'
            <div>@php
                $ctx = fn (array $attributes, array $scope = []) => TALLKit::fieldContext(new \Illuminate\View\ComponentAttributeBag($attributes), scope: $scope)[5];
                \TALLKit\Tests\Unit\Concerns\InteractsWithFieldCapture::$captured = [
                    'email' => $ctx(['name' => 'email']),
                    'nested' => $ctx(['name' => 'user[name]']),
                    'wildcard' => $ctx(['name' => 'user[][name]']),
                    'locked' => $ctx(['name' => 'role']),
                    'protected' => $ctx(['name' => 'secret']),
                    'missing' => $ctx(['name' => 'missing']),
                    'disabled' => $ctx(['name' => 'email', 'wire-model' => false]),
                    'scope-disabled' => $ctx(['name' => 'email'], ['wireModel' => false]),
                    'has-wire-model' => $ctx(['name' => 'email', 'wire:model' => 'email']),
                    'has-x-model' => $ctx(['name' => 'email', 'x-model' => 'email']),
                    'no-name' => $ctx([]),
                ];
            @endphp</div>
            BLADE;
        }
    });

    $this->assertSame([
        'email' => 'email',
        'nested' => 'user.name',
        'wildcard' => false,
        'locked' => false,
        'protected' => false,
        'missing' => false,
        'disabled' => false,
        'scope-disabled' => false,
        'has-wire-model' => false,
        'has-x-model' => false,
        'no-name' => false,
    ], InteractsWithFieldCapture::$captured);
});

test('field old value', function () {
    $this->assertSame('default', TALLKit::fieldOldValue('name', 'default'));

    withOldInput(['name' => 'Old', 'password' => 'secret', 'user' => ['email' => 'a@b.c']]);

    $this->assertSame('Old', TALLKit::fieldOldValue('name', 'default'));
    $this->assertSame('a@b.c', TALLKit::fieldOldValue('user.email'));
    $this->assertSame('default', TALLKit::fieldOldValue('missing', 'default'));
    $this->assertSame('default', TALLKit::fieldOldValue('password', 'default', 'password'));
    $this->assertSame('default', TALLKit::fieldOldValue('name', 'default', 'file'));
    $this->assertSame('default', TALLKit::fieldOldValue(null, 'default'));
    $this->assertSame('default', TALLKit::fieldOldValue('', 'default'));
});

test('field old value keeps a field sent empty', function () {
    withOldInput(['name' => null, 'user' => ['email' => null]]);

    $this->assertNull(TALLKit::fieldOldValue('name', 'Original'));
    $this->assertNull(TALLKit::fieldOldValue('user.email', 'Original'));
    $this->assertSame('Original', TALLKit::fieldOldValue('missing', 'Original'));
});

test('field old value is ignored inside livewire', function () {
    withOldInput(['name' => 'Old']);
    InteractsWithFieldCapture::$captured = [];

    Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
            <div>@php(\TALLKit\Tests\Unit\Concerns\InteractsWithFieldCapture::$captured = [TALLKit::fieldOldValue('name', 'live'), TALLKit::fieldOldChecked('name', true)])</div>
            BLADE;
        }
    });

    $this->assertSame(['live', true], InteractsWithFieldCapture::$captured);
});

test('field date value', function () {
    $date = Carbon::parse('2026-10-15 14:30:00');

    $this->assertSame('2026-10-15', TALLKit::fieldDateValue($date));
    $this->assertSame('15/10/2026 14:30', TALLKit::fieldDateValue($date, 'd/m/Y H:i'));
    $this->assertSame(
        ['start' => '2026-01-01', 'end' => '2026-01-31'],
        TALLKit::fieldDateValue(DateRange::between('2026-01-01', '2026-01-31')),
    );
    $this->assertSame(['start' => '2026-01-01', 'end' => null], TALLKit::fieldDateValue(DateRange::between('2026-01-01')));
    $this->assertSame(['a' => '2026-10-15', 'b' => 'x', 'c' => ['2026-10-15']], TALLKit::fieldDateValue(['a' => $date, 'b' => 'x', 'c' => collect([$date])]));
    $this->assertSame('2026-10-15', TALLKit::fieldDateValue('2026-10-15'));
    $this->assertSame('2026-10-15', TALLKit::fieldDateValue('2026-10-15 14:30:00'));
    $this->assertSame('2026-10-15T14:30', TALLKit::fieldDateValue('2026-10-15 14:30:00', 'Y-m-d\TH:i'));
    $this->assertNull(TALLKit::fieldDateValue(null));
});

test('field date value reads instants in the app timezone', function () {
    config(['app.timezone' => 'America/Sao_Paulo']);

    $this->assertSame('2026-10-14', TALLKit::fieldDateValue('2026-10-15T02:30:00Z'));
    $this->assertSame('2026-10-14 23:30', TALLKit::fieldDateValue('2026-10-15T02:30:00.000000Z', 'Y-m-d H:i'));
    $this->assertSame('2026-10-14', TALLKit::fieldDateValue(Carbon::parse('2026-10-15T02:30:00Z')));
});

test('field date value keeps the calendar days of a date range, as its synthesizer sends them', function () {
    $range = DateRange::between('2026-01-01', '2026-01-31');
    config(['app.timezone' => 'America/Sao_Paulo']);

    $this->assertSame(['start' => '2026-01-01', 'end' => '2026-01-31'], TALLKit::fieldDateValue($range));
    $this->assertSame(['start' => '2026-01-01', 'end' => '2026-01-31'], $range->jsonSerialize());
});

test('field old checked ignores nested old input', function () {
    withOldInput(['terms' => [['x'], '1']]);

    $this->assertTrue(TALLKit::fieldOldChecked('terms', false, 1));
    $this->assertFalse(TALLKit::fieldOldChecked('terms', true, 'x'));
});

test('field old checked', function () {
    $this->assertTrue(TALLKit::fieldOldChecked('agree', true));
    $this->assertFalse(TALLKit::fieldOldChecked('agree', false));

    withOldInput(['agree' => 'on', 'color' => 'red', 'tags' => [1, '2'], 'count' => 3]);

    $this->assertTrue(TALLKit::fieldOldChecked(null, true));
    $this->assertTrue(TALLKit::fieldOldChecked('agree', false));
    $this->assertFalse(TALLKit::fieldOldChecked('agree', true, 'yes'));
    $this->assertTrue(TALLKit::fieldOldChecked('color', false, 'red'));
    $this->assertFalse(TALLKit::fieldOldChecked('color', true, 'blue'));
    $this->assertTrue(TALLKit::fieldOldChecked('tags', false, 1));
    $this->assertTrue(TALLKit::fieldOldChecked('tags', false, 2));
    $this->assertFalse(TALLKit::fieldOldChecked('tags', true, 3));
    $this->assertTrue(TALLKit::fieldOldChecked('count', false, 3));
    $this->assertFalse(TALLKit::fieldOldChecked('missing', true));
});

test('label from name', function () {
    $this->assertSame('User', TALLKit::labelFromName('user_id'));
    $this->assertSame('Author', TALLKit::labelFromName('authorId'));
    $this->assertSame('Name', TALLKit::labelFromName('user.name'));
    $this->assertSame('Unit Price', TALLKit::labelFromName('items.0.unit_price'));
    $this->assertSame('Tags', TALLKit::labelFromName('tags.*'));
    $this->assertSame('Id', TALLKit::labelFromName('id'));
    $this->assertSame('0', TALLKit::labelFromName('0'));
    $this->assertNull(TALLKit::labelFromName(''));
    $this->assertNull(TALLKit::labelFromName(null));
});

test('field label id', function () {
    $this->assertSame('email-label', TALLKit::fieldLabelId('email'));
    $this->assertSame('email-label', TALLKit::fieldLabelId('email', 'Email'));
    $this->assertNull(TALLKit::fieldLabelId('email', null));
    $this->assertNull(TALLKit::fieldLabelId('email', ''));
    $this->assertNull(TALLKit::fieldLabelId(null, 'Email'));
});

test('field described by', function () {
    $this->assertNull(TALLKit::fieldDescribedBy(null, 'd', 'h', true));
    $this->assertNull(TALLKit::fieldDescribedBy('f'));
    $this->assertSame('f-description f-help f-hint f-error', TALLKit::fieldDescribedBy('f', 'd', 'h', true, null, 'x'));
    $this->assertSame('f-help', TALLKit::fieldDescribedBy('f', help: 'h', invalid: true, showError: false));
    $this->assertSame('f-error', TALLKit::fieldDescribedBy('f', invalid: true, showError: true));
    $this->assertSame('f-description', TALLKit::fieldDescribedBy('f', 0, false, hint: new ComponentSlot('')));
});

test('field invalid', function () {
    $this->assertSame(['aria-invalid' => 'true', 'data-invalid' => true], TALLKit::fieldInvalidAttributes(true));
    $this->assertSame(['aria-invalid' => null, 'data-invalid' => null], TALLKit::fieldInvalidAttributes(false));
    $this->assertSame(['aria-invalid' => null, 'data-invalid' => null], TALLKit::fieldInvalidAttributes(null));
});

test('field type', function () {
    $expected = [
        '' => 'text',
        'name' => 'text',
        'chat' => 'text',
        'favorite_color' => 'color',
        'created_at' => 'datetime-local',
        'startDateTime' => 'datetime-local',
        'birthDate' => 'date',
        'published_on' => 'date',
        'userEmail' => 'email',
        'website' => 'url',
        'avatar_image' => 'file',
        'new_password_confirmation' => 'password',
        'start_time' => 'time',
        'WhatsApp' => 'text',
        'whatsapp' => 'tel',
        'user[mobile]' => 'tel',
        'new_password' => 'password',
        'file_name' => 'text',
        'image_alt' => 'text',
        'time_zone' => 'text',
        'email_subject' => 'text',
        'url_slug' => 'text',
        'date_format' => 'text',
        'phone_number' => 'tel',
        'email_address' => 'email',
        'website_link' => 'url',
        'image_path' => 'file',
        'image_url' => 'url',
        'phone_country_code' => 'text',
        'email_verified_at' => 'datetime-local',
        'shipping_address' => 'text',
    ];

    foreach ($expected as $name => $type) {
        $this->assertSame($type, TALLKit::fieldType((string) $name), $name);
    }

    $this->assertSame('text', TALLKit::fieldType());
});

test('field type keeps working after many distinct names', function () {
    for ($i = 0; $i < 1100; $i++) {
        TALLKit::fieldType("field_{$i}");
    }

    $this->assertSame('email', TALLKit::fieldType('contact_email'));
});

test('field mask false or unsupported type', function () {
    app()->setLocale('pt_BR');

    $this->assertNull(TALLKit::fieldMask('cpf', false, 'text'));
    $this->assertNull(TALLKit::fieldMask('cpf'));
    $this->assertNull(TALLKit::fieldMask('cpf', null, 'email'));
    $this->assertNull(TALLKit::fieldMask(null, null, 'text'));
});

test('field mask by name and type for the locale', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('999.999.999-99', TALLKit::fieldMask('user_cpf', null, 'text'));
    $this->assertSame('999.999.999-99', TALLKit::fieldMask('cpf_number', null, 'text'));
    $this->assertSame('99999-999', TALLKit::fieldMask('zipCode', null, 'text'));
    $this->assertSame('(99) 999999999', TALLKit::fieldMask('contact', null, 'tel'));
    $this->assertNull(TALLKit::fieldMask('nickname', null, 'text'));
    $this->assertNull(TALLKit::fieldMask('phone_country_code', null, 'text'));
});

test('field mask from a credit card autocomplete token', function () {
    $this->assertSame('9999 9999 9999 9999 999', TALLKit::fieldMask('number', null, 'text', 'cc-number'));
    $this->assertSame('99/99', TALLKit::fieldMask('expiration', null, 'text', 'billing cc-exp'));
    $this->assertSame('9999', TALLKit::fieldMask('cvv', null, 'text', 'cc-csc'));
    $this->assertSame('999', TALLKit::fieldMask('cvv', '999', 'text', 'cc-csc'));
    $this->assertNull(TALLKit::fieldMask('cvv', false, 'text', 'cc-csc'));
    $this->assertNull(TALLKit::fieldMask('holder', null, 'text', 'cc-name'));
});

test('input limits a cardholder name to 26 characters unless maxlength is given', function () {
    $this->assertStringContainsString('maxlength="26"', Blade::render('<tk:input name="holder" autocomplete="cc-name" />'));
    $this->assertStringContainsString('maxlength="40"', Blade::render('<tk:input name="holder" autocomplete="cc-name" maxlength="40" />'));
    $this->assertStringNotContainsString('maxlength', Blade::render('<tk:input name="holder" autocomplete="name" />'));
});

test('field mask for a locale without masks', function () {
    app()->setLocale('en');

    $this->assertNull(TALLKit::fieldMask('user_cpf', null, 'text'));
    $this->assertSame('999.999.999-99', TALLKit::fieldMask(mask: 'cpf'));
});

test('field mask named or literal', function () {
    app()->setLocale('pt_BR');

    $this->assertSame('999.999.999-99', TALLKit::fieldMask('anything', 'cpf', 'email'));
    $this->assertSame('**.***.***/****-99', TALLKit::fieldMask(mask: 'cnpj'));
    $this->assertSame('999-aaa', TALLKit::fieldMask(mask: '999-aaa'));
});

test('field mask falls back to the language', function () {
    config(['tallkit.masks' => ['pt' => ['99.99' => ['code']], 'en_US' => ['99-99' => ['code']]]]);

    app()->setLocale('pt_BR');
    $this->assertSame('99.99', TALLKit::fieldMask('code', null, 'text'));

    app()->setLocale('en_US');
    $this->assertSame('99-99', TALLKit::fieldMask('code', null, 'text'));
});

test('field mask with masks not keyed by locale', function () {
    config(['tallkit.masks' => ['999' => ['code'], 'AA' => ['initials']]]);

    $this->assertSame('999', TALLKit::fieldMask('zip_code', null, 'text'));
    $this->assertSame('AA', TALLKit::fieldMask(mask: 'initials'));
});

test('field mask with masks not keyed by locale starting with letters', function () {
    config(['tallkit.masks' => ['aaa-9999' => ['plate'], '999.999.999-99' => ['cpf']]]);

    $this->assertSame('999.999.999-99', TALLKit::fieldMask('cpf', null, 'text'));
    $this->assertSame('aaa-9999', TALLKit::fieldMask('plate', null, 'text'));
});

test('field mask without masks', function () {
    config(['tallkit.masks' => null]);

    $this->assertNull(TALLKit::fieldMask('cpf', null, 'text'));
    $this->assertSame('cpf', TALLKit::fieldMask(mask: 'cpf'));
});

test('field group radius follows the size of its controls', function () {
    expect(array_map(TALLKit::fieldGroupRadius(...), ['xs', 'sm', null, 'lg', 'xl', '2xl', '3xl']))->toBe([
        '[--tallkit-group-radius:var(--radius-md)]',
        '[--tallkit-group-radius:var(--radius-md)]',
        '[--tallkit-group-radius:var(--radius-lg)]',
        '[--tallkit-group-radius:var(--radius-lg)]',
        '[--tallkit-group-radius:var(--radius-xl)]',
        '[--tallkit-group-radius:var(--radius-xl)]',
        '[--tallkit-group-radius:var(--radius-2xl)]',
    ]);
});

test('choiceGroupClasses styles the options of the cards and segmented variants only', function () {
    $this->assertStringContainsString('[&_[data-tallkit-field]:has(:checked)]:border-zinc-800', TALLKit::choiceGroupClasses('cards'));
    $this->assertStringContainsString('[&_[data-tallkit-control]]:sr-only', TALLKit::choiceGroupClasses('segmented'));
    $this->assertNull(TALLKit::choiceGroupClasses(null));
    $this->assertNull(TALLKit::choiceGroupClasses('other'));

    foreach (['cards', 'segmented'] as $variant) {
        $this->assertStringContainsString('[&_[data-tallkit-field]>[data-tallkit-label]]:cursor-pointer', TALLKit::choiceGroupClasses($variant));
        $this->assertStringContainsString('[&_[data-tallkit-field]:has(:disabled)>[data-tallkit-label]]:cursor-default', TALLKit::choiceGroupClasses($variant));
    }
});

test('choiceSegments splits the options into runs of ungrouped options and groups, in order', function () {
    $this->assertSame([], TALLKit::choiceSegments([]));
    $this->assertSame([['heading' => null, 'options' => ['a' => 'A', 'b' => 'B']]], TALLKit::choiceSegments(['a' => 'A', 'b' => 'B']));
    $this->assertSame([
        ['heading' => null, 'options' => ['a' => 'A']],
        ['heading' => 'Fruits', 'options' => ['f' => 'F']],
        ['heading' => 2024, 'options' => ['y' => 'Y']],
        ['heading' => null, 'options' => ['b' => 'B', 'c' => 'C']],
    ], TALLKit::choiceSegments(['a' => 'A', 'Fruits' => ['f' => 'F'], 2024 => ['y' => 'Y'], 'b' => 'B', 'c' => 'C']));
});

test('field context drops an empty aria-label or aria-labelledby and keeps the label from the name', function () {
    foreach (['', null, false, '  '] as $empty) {
        $attributes = new ComponentAttributeBag(['name' => 'email', 'aria-label' => $empty, 'aria-labelledby' => $empty]);

        $this->assertSame('Email', TALLKit::fieldContext($attributes)[2]);
        $this->assertFalse($attributes->has('aria-label'));
        $this->assertFalse($attributes->has('aria-labelledby'));
    }

    $this->assertTrue(TALLKit::hasAriaName(new ComponentAttributeBag(['aria-labelledby' => 'heading'])));
    $this->assertFalse(TALLKit::hasAriaName(new ComponentAttributeBag(['aria-label' => false, 'aria-labelledby' => ''])));
});
