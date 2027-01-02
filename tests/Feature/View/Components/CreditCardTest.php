<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('credit card form nests its fields and points the card at them', function () {
    $html = Blade::render('<tk:credit-card.form name="payment" required />');

    $this->assertStringContainsString('id="tallkit-credit-card-form-payment"', $html);
    $this->assertStringContainsString('\\u0022for\\u0022:\\u0022tallkit-credit-card-form-payment\\u0022', $html);

    foreach (['number' => 'cc-number', 'holder_name' => 'cc-name', 'cvv' => 'cc-csc'] as $key => $token) {
        $this->assertMatchesRegularExpression('/<input[^>]*name="payment\['.$key.'\]"[^>]*autocomplete="'.$token.'"[^>]*required/', $html);
    }

    foreach (['expiration_month' => 'cc-exp-month', 'expiration_year' => 'cc-exp-year'] as $key => $token) {
        $this->assertMatchesRegularExpression('/<select[^>]*name="payment\['.$key.'\]"[^>]*autocomplete="'.$token.'"[^>]*required/', $html);
    }

    $this->assertStringContainsString('value="12"', $html);
    $this->assertStringContainsString('value="'.now()->year.'"', $html);
    $this->assertStringContainsString('value="'.(now()->year + 10).'"', $html);
    $this->assertStringNotContainsString('value="'.(now()->year + 11).'"', $html);
});

test('credit card fields take the expiration as one masked input', function () {
    $html = Blade::render('<tk:credit-card.fields expiration="input" expiration:placeholder="MM / YY" />');

    $this->assertMatchesRegularExpression('/<input[^>]*name="expiration"[^>]*placeholder="MM \/ YY"[^>]*x-mask="99\/99"|<input[^>]*name="expiration"[^>]*x-mask="99\/99"/', $html);
    $this->assertStringNotContainsString('cc-exp-month', $html);
    $this->assertStringContainsString('grid-cols-2', $html);
});

test('credit card form hides the card and forwards prefixed attributes', function () {
    $html = Blade::render('<tk:credit-card.form :preview="false" number:wire:model="form.card" holder:field:class="xx-holder" cvv:placeholder="CVC" />');

    $this->assertStringNotContainsString('creditCard(', $html);
    $this->assertMatchesRegularExpression('/name="number"[^>]*wire:model="form.card"/', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*col-span-full[^"]*xx-holder/', $html);
    $this->assertMatchesRegularExpression('/placeholder="CVC"[^>]*autocomplete="cc-csc"|autocomplete="cc-csc"[^>]*placeholder="CVC"/', $html);
});

test('credit card form sends preview attributes to the card', function () {
    $html = Blade::render('<tk:credit-card.form id="pay" preview:class="xx-card" />');

    $this->assertMatchesRegularExpression('/x-data="creditCard[^>]*class="[^"]*xx-card/s', $html);
    $this->assertStringContainsString('\\u0022for\\u0022:\\u0022pay\\u0022', $html);
});
