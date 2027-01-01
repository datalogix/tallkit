<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use TALLKit\Facades\TALLKit;

test('page error content prefix reaches the content', function () {
    $html = Blade::render('<tk:page.error code="404" title="Lost" content:class="content-x" />');

    $this->assertStringContainsString('content-x', $html);
    $this->assertStringNotContainsString('content:class', $html);
});

test('error page has a heading and links home', function () {
    $html = Blade::render('<tk:page.error code="419" />');

    $this->assertMatchesRegularExpression('/<h1[^>]*>/', $html);
    $this->assertStringContainsString('href="'.url('/').'"', $html);
});

test('page menu follows the breakpoint', function () {
    $menu = [['label' => 'Profile', 'href' => '/profile']];

    $html = Blade::render('<tk:page :menu="$menu">Body</tk:page>', ['menu' => $menu]);

    $this->assertStringContainsString('max-md:flex-col', $html);
    $this->assertStringContainsString('md:w-[220px]', $html);

    $html = Blade::render('<tk:page :menu="$menu" breakpoint="xl">Body</tk:page>', ['menu' => $menu]);

    $this->assertStringContainsString('max-xl:flex-col', $html);
    $this->assertStringContainsString('xl:w-[220px]', $html);
    $this->assertStringContainsString('max-xl:hidden', $html);
    $this->assertStringContainsString('xl:hidden', $html);
    $this->assertStringNotContainsString('max-md:flex-col', $html);
});

test('page section menu nav is named', function () {
    $html = Blade::render('<tk:page title="Settings" :menu="[[\'label\' => \'General\', \'href\' => \'/general\']]">Body</tk:page>');

    $this->assertMatchesRegularExpression('/<nav[^>]*aria-label="Sections"/', $html);
});

test('page header has the title as h1, the subtitle and the breadcrumbs without the current page', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:page.header
            title="Edit project"
            subtitle="Acme website"
            :breadcrumbs="['Home' => url('/'), 'Projects' => '/projects', ['label' => 'Acme', 'href' => '/projects/1', 'icon' => 'mdi:folder']]"
        />
        BLADE);

    $this->assertMatchesRegularExpression('/<header\s'.TALLKit::dataKey('page-header').'[\s=>]/', $html);
    $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Edit project\s*<\/h1>/', $html);
    $this->assertStringContainsString('Acme website', $html);
    $this->assertMatchesRegularExpression('/<nav[^>]*aria-label="Breadcrumb"/', $html);
    $this->assertStringContainsString('href="'.url('/').'"', $html);
    $this->assertStringContainsString('href="/projects"', $html);
    $this->assertStringContainsString('href="/projects/1"', $html);
    $this->assertSame(3, substr_count($html, '<li'));
    $this->assertStringNotContainsString('aria-current="page"', $html);
    $this->assertStringNotContainsString('<h1', Str::before($html, '<nav'));
});

test('page header puts the actions under the title on small screens', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:page.header title="Projects" actions:class="actions-x">
            <x-slot:subtitle><b>12</b> projects</x-slot:subtitle>
            <x-slot:actions><tk:button label="New project" /></x-slot:actions>
        </tk:page.header>
        BLADE);

    $this->assertStringContainsString('flex flex-col sm:flex-row', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*actions-x[^"]*"[^>]*>\s*<button/', $html);
    $this->assertStringContainsString('<b>12</b> projects', $html);
    $this->assertStringNotContainsString('<nav', $html);
    $this->assertTrue(strpos($html, '</h1>') < strpos($html, 'New project'));
});

test('page header without actions has no actions wrapper', function () {
    $html = Blade::render('<tk:page.header title="Projects" actions:class="actions-x" />');

    $this->assertStringNotContainsString('actions-x', $html);
});

test('page header takes a prepend, a switcher as the title and a row of facts', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:page.header
            subtitle="Client since 2021"
            prepend:class="prepend-x"
            facts:class="facts-x"
            :facts="[
                ['icon' => 'mdi:web', 'label' => 'acme.com', 'href' => 'https://acme.com'],
                ['icon' => 'mdi:map-marker', 'label' => 'São Paulo'],
                ['icon' => 'mdi:folder', 'label' => 'Projects', 'href' => '/projects'],
                ['label' => 'Docs', 'href' => '//docs.acme.com', 'external' => false],
                null,
            ]"
        >
            <x-slot:prepend><img src="https://acme.com/logo.png" alt=""></x-slot:prepend>
            <x-slot:title>
                <tk:switcher
                    label="Acme"
                    :items="[['label' => 'Globex', 'href' => '/clients/2']]"
                />
            </x-slot:title>
        </tk:page.header>
        BLADE);

    $this->assertSame(1, substr_count($html, '<h1'));
    $this->assertSame(0, preg_match_all('/<h[2-6][\s>]/', $html));
    $this->assertTrue(strpos($html, 'prepend-x') < strpos($html, '<h1'));
    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*prepend-x[^"]*"[^>]*>\s*<img/', $html);
    $this->assertTrue(strpos($html, 'Client since 2021') < strpos($html, 'facts-x'));
    $this->assertMatchesRegularExpression('/<ul[^>]*class="[^"]*facts-x/', $html);
    $this->assertSame(4, substr_count(Str::after($html, 'facts-x'), '<li'));
    $this->assertMatchesRegularExpression('/<a[^>]*target="_blank" rel="noopener noreferrer" href="https:\/\/acme.com"/', $html);
    $this->assertMatchesRegularExpression('/<a(?![^>]*target=)[^>]*href="\/projects"/', $html);
    $this->assertMatchesRegularExpression('/<a(?![^>]*target=)[^>]*href="\/\/docs.acme.com"/', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-text[^>]*>.*?São Paulo/s', $html);
});

test('page header with a text title slot keeps it in the h1', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:page.header prepend:class="prepend-x" facts:class="facts-x">
            <x-slot:title>Acme <b>website</b></x-slot:title>
        </tk:page.header>
        BLADE);

    $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Acme <b>website<\/b>\s*<\/h1>/', $html);
    $this->assertStringNotContainsString('prepend-x', $html);
    $this->assertStringNotContainsString('facts-x', $html);
});

test('the decorative error code never widens a narrow page', function () {
    $this->assertMatchesRegularExpression('/<span[^>]*aria-hidden="true"[^>]*overflow-x-clip/s', Blade::render('<tk:page.error code="404" />'));
});
