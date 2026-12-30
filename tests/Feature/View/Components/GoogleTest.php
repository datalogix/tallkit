<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;

test('google tags escape the id into scripts', function () {
    foreach (['gtag', 'gtm'] as $tag) {
        $html = Blade::render("<tk:google.{$tag} :id=\"\$id\" />", ['id' => "x'</script><b>"]);

        $this->assertStringNotContainsString("x'</script>", $html, $tag);
        $this->assertStringNotContainsString('<b>', $html, $tag);
    }
});

test('consent renders once with its nonce', function () {
    $html = Blade::render('<tk:google.consent nonce="abc" /><tk:google.consent nonce="abc" />');

    $this->assertSame(1, substr_count($html, '<script'));
    $this->assertStringContainsString('nonce="abc"', $html);
});

test('consent applies the stored choice per category', function () {
    $html = Blade::render('<tk:google.consent />');

    $this->assertStringContainsString('JSON.parse(state)', $html);
    $this->assertStringContainsString("analytics: ['analytics_storage']", $html);
    $this->assertStringContainsString("ads: ['ad_storage', 'ad_user_data', 'ad_personalization']", $html);
});

test('consent denies by default only in the given regions', function () {
    $html = Blade::render('<tk:google.consent region="BR, PT" />');

    $this->assertStringContainsString("analytics_storage: 'granted'", $html);
    $this->assertStringContainsString("region: JSON.parse('[\\u0022BR\\u0022,\\u0022PT\\u0022]')", $html);

    $html = Blade::render('<tk:google.consent :region="[\'DE\']" />');
    $this->assertStringContainsString("region: JSON.parse('[\\u0022DE\\u0022]')", $html);
});

test('consent denies everywhere without a region', function () {
    $html = Blade::render('<tk:google.consent />');

    $this->assertStringNotContainsString("analytics_storage: 'granted'", $html);
    $this->assertStringNotContainsString('region:', $html);
});

test('google fonts loads the stylesheet with a script by default', function () {
    $html = tags(Blade::render('<tk:google.fonts :families="[\'Inter:wght@400;700\', \'Roboto\']" nonce="abc" />'));

    $this->assertStringContainsString('<link rel="preconnect" href="https://fonts.googleapis.com/" />', $html);
    $this->assertStringContainsString('nonce="abc"', $html);
    $this->assertStringContainsString('family=Inter:wght@400;700\\u0026family=Roboto', $html);
    $this->assertStringNotContainsString('rel="stylesheet"', $html);
});

test('google fonts preloads a stylesheet with display swap', function () {
    $html = tags(Blade::render('<tk:google.fonts families="Inter" use-stylesheet preload />'));

    $this->assertStringContainsString('<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter&amp;display=swap" />', $html);
    $this->assertStringContainsString('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter&amp;display=swap" />', $html);
    $this->assertStringNotContainsString('<script', $html);
});

test('google fonts noscript renders only the fallback stylesheet', function () {
    $html = tags(Blade::render('<tk:google.fonts families="Inter" noscript />'));

    $this->assertMatchesRegularExpression('/^\s*<noscript>\s*<link rel="stylesheet" href="https:\/\/fonts.googleapis.com\/css2\?family=Inter" \/>\s*<\/noscript>\s*$/', $html);
});

test('google tags fall back to the vite nonce', function () {
    Vite::useCspNonce('vite-nonce');
    config(['services.google' => ['gtag' => 'G-1', 'gtm' => 'GTM-1']]);

    foreach (['gtag' => 2, 'gtm' => 1, 'consent' => 1, 'fonts families="Inter"' => 1] as $tag => $scripts) {
        $html = Blade::render("<tk:google.{$tag} />");

        $this->assertSame($scripts, substr_count($html, 'nonce="vite-nonce"'), $tag);
    }

    $this->assertStringContainsString('nonce="abc"', Blade::render('<tk:google.gtm nonce="abc" />'));
});
