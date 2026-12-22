<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('address field classes add to the grid ones', function () {
    $html = Blade::render('<tk:address.form zipcode:field:class="mt-2" city:field:class="xx-city" />');

    $this->assertMatchesRegularExpression('/class="[^"]*col-span-2[^"]*mt-2/', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*has-\[\[inert\]\]:opacity-disabled[^"]*xx-city/', $html);
});

test('address form takes section slots and names itself', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:address.form>
            <x-slot:title>Billing</x-slot:title>
            <x-slot:actions><button>Copy</button></x-slot:actions>
        </tk:address.form>
        BLADE);

    $this->assertStringContainsString('Billing', $html);
    $this->assertStringContainsString('<button>Copy</button>', $html);
    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);

    $this->assertStringNotContainsString('aria-labelledby', Blade::render('<tk:address.form aria-label="Home" :lookup="false" />'));
});

test('address form with a name wires its errors', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['billing.zipcode' => ['Required']])));

    $html = tags(Blade::render('<tk:address.form name="billing" />'));

    $this->assertMatchesRegularExpression('/<input(?=[^>]*name="billing\[zipcode\]")(?=[^>]*aria-invalid="true")/', $html);
});

test('address formats its parts from data in an address element', function () {
    $html = tags(Blade::render('<tk:address :data="$data" number="20" />', ['data' => ['address' => 'Rua A', 'number' => '10', 'city' => 'Curitiba', 'state' => 'PR', 'zipcode' => '80000000']]));

    $this->assertMatchesRegularExpression('/<address[^>]*>\s*<svg.*<\/svg>\s*Rua A, 20\s*<br>\s*Curitiba - PR, 80000-000\s*<\/address>/', $html);
});

test('inline address joins the lines with a comma', function () {
    $html = tags(Blade::render('<tk:address address="Rua A" city="Curitiba" inline />'));

    $this->assertMatchesRegularExpression('/Rua A\s*,\s*Curitiba\s*<\/address>/', $html);
    $this->assertStringNotContainsString('<br>', $html);
});

test('address renders nothing when every part is empty', function () {
    $this->assertSame('', trim(Blade::render('<tk:address />')));
    $this->assertStringContainsString('Extra', Blade::render('<tk:address>Extra</tk:address>'));
});
