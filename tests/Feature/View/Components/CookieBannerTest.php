<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('cookie banner renders nothing without a gtag or gtm id', function () {
    config(['services.google.gtag' => null, 'services.google.gtm' => null]);

    $this->assertSame('', trim(Blade::render('<tk:cookie-banner />')));
    $this->assertStringContainsString('data-tallkit-cookie-banner', Blade::render('<tk:cookie-banner gtm="GTM-XXXX" />'));
    $this->assertSame('', trim(Blade::render('<tk:cookie-banner :gtag="false" />')));
});

test('cookie banner is a labelled region with the consent buttons', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:cookie-banner policy="/privacy" accept:class="font-bold" />');

    $this->assertMatchesRegularExpression('/<section[^>]*aria-label="Cookie consent"/', $html);
    $this->assertStringContainsString('x-data="{ open: $tk.consent.state() === null, opener: null }"', $html);
    $this->assertStringContainsString('x-cloak', $html);
    $this->assertStringContainsString('x-on:tallkit:consent.document="open = false; opener?.focus(); opener = null"', $html);
    $this->assertStringContainsString('x-on:tallkit:consent-open.document="$tk.modal(&#039;cookie-preferences&#039;).show()"', $html);
    $this->assertStringContainsString('We use cookies to measure traffic and improve your experience.', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*href="\/privacy"[^>]*>\s*Privacy Policy\s*<\/a>/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="\$tk.consent\(\'denied\'\)"[^>]*>\s*Reject\s*<\/button>/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*font-bold[^>]*x-on:click="\$tk.consent\(\'granted\'\)"[^>]*>\s*Accept\s*<\/button>/', $html);
});

test('cookie banner opens a preferences dialog per category', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:cookie-banner />');

    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="\$tk.modal\(\'cookie-preferences\'\).show\(\)"[^>]*>\s*Customize\s*<\/button>/', $html);
    $this->assertStringContainsString('Cookie preferences', $html);
    $this->assertStringContainsString('x-model="analytics"', $html);
    $this->assertStringContainsString('x-model="ads"', $html);
    $this->assertStringContainsString("\$tk.consent({ analytics: analytics ? 'granted' : 'denied', ads: ads ? 'granted' : 'denied' })", $html);
    $this->assertStringContainsString('x-on:tallkit:modal-show.document=', $html);
});

test('cookie banner without preferences shows itself again and takes the focus', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:cookie-banner :preferences="false" />');

    $this->assertStringNotContainsString('Customize', $html);
    $this->assertStringNotContainsString('cookie-preferences', $html);
    $this->assertStringContainsString('x-on:tallkit:consent-open.document="opener = document.activeElement; open = true; $nextTick(() =&gt; $el.querySelector(&#039;button&#039;)?.focus())"', $html);
    $this->assertStringContainsString('x-on:keydown.escape="open = $tk.consent.state() === null; open || opener?.focus()"', $html);
});

test('cookie banner texts, link and buttons can be replaced', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render(<<<'BLADE'
        <tk:cookie-banner
            label="Cookies"
            message="Only what we need."
            policy="/privacy"
            policy-label="Read more"
            accept="OK"
        >
            <x-slot:reject>
                <a href="/settings">Settings</a>
            </x-slot:reject>
        </tk:cookie-banner>
        BLADE);

    $this->assertStringContainsString('aria-label="Cookies"', $html);
    $this->assertStringContainsString('Only what we need.', $html);
    $this->assertMatchesRegularExpression('/>\s*Read more\s*<\/a>/', $html);
    $this->assertMatchesRegularExpression('/>\s*OK\s*<\/button>/', $html);
    $this->assertStringContainsString('<a href="/settings">Settings</a>', $html);
    $this->assertStringNotContainsString("consent('denied')", $html);

    $html = Blade::render('<tk:cookie-banner><x-slot:policy><a href="/terms">Terms</a></x-slot:policy></tk:cookie-banner>');

    $this->assertStringContainsString('<a href="/terms">Terms</a>', $html);
    $this->assertStringNotContainsString('Privacy Policy', $html);
});

test('cookie banner reject is as prominent as accept', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:cookie-banner :preferences="false" />');

    preg_match_all('/<button[^>]*class="([^"]*)"[^>]*x-on:click="\$tk.consent\(\'(granted|denied)\'\)"/', $html, $buttons);
    $this->assertCount(2, $buttons[1]);
    $this->assertSame($buttons[1][0], $buttons[1][1]);
});

test('cookie banner position moves the box', function () {
    config(['services.google.gtag' => 'G-XXXX']);
    $section = fn (string $position) => preg_match('/<section[^>]*>/', Blade::render('<tk:cookie-banner position="'.$position.'" />'), $m) ? $m[0] : '';

    $this->assertStringContainsString('max-w-3xl', $section('bottom'));
    $this->assertStringContainsString('sm:end-auto', $section('bottom-start'));
    $this->assertStringContainsString('sm:start-auto', $section('bottom-end'));
    $this->assertStringContainsString('inset-x-0', $section('bar'));
    $this->assertStringNotContainsString('rounded-lg', $section('bar'));
});
