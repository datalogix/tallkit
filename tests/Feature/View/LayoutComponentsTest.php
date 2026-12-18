<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use TALLKit\Facades\TALLKit;

test('unnamed sidebar toggle and backdrop have their data key', function () {
    $toggle = Blade::render('<tk:sidebar.toggle />');
    $backdrop = Blade::render('<tk:sidebar.backdrop />');

    $this->assertMatchesRegularExpression('/\s'.TALLKit::dataKey('sidebar-toggle').'[\s=>]/', $toggle);
    $this->assertMatchesRegularExpression('/\s'.TALLKit::dataKey('sidebar-backdrop').'[\s=>]/', $backdrop);
    $this->assertStringContainsString(TALLKit::dataKey('sidebar-toggle').'="nav"', Blade::render('<tk:sidebar.toggle name="nav" />'));
});

test('auth layout card attributes do not leak to the root', function () {
    $html = Blade::render('<tk:layout.auth card:class="card-x">Form</tk:layout.auth>');

    $this->assertStringNotContainsString('card:class', $html);
    $this->assertStringContainsString('card-x', $html);
});

test('sidebar persist keeps it across navigations', function () {
    $this->assertStringNotContainsString('x-persist=', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));

    $html = Blade::render('<tk:sidebar name="docs" persist>Menu</tk:sidebar>');

    $this->assertStringContainsString('x-persist="sidebar-docs"', $html);
    $this->assertStringContainsString('x-persist="menu"', Blade::render('<tk:sidebar persist="menu">Menu</tk:sidebar>'));
});

test('sidebar layout persists its sidebar unless turned off', function () {
    $this->assertStringContainsString('x-persist="sidebar-main"', Blade::render('<tk:layout.sidebar>Body</tk:layout.sidebar>'));
    $this->assertStringNotContainsString('x-persist="sidebar', Blade::render('<tk:layout.sidebar :sidebar:persist="false">Body</tk:layout.sidebar>'));
});

test('sidebar scrolls to the current link unless turned off', function () {
    $this->assertStringContainsString('\u0022scrollToCurrent\u0022:true', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));
    $this->assertStringContainsString('\u0022scrollToCurrent\u0022:false', Blade::render('<tk:sidebar :scroll-to-current="false">Menu</tk:sidebar>'));
});

test('sidebar takes the grid area only in the layout grid', function () {
    $html = Blade::render('<tk:sidebar>Menu</tk:sidebar>');

    $this->assertStringContainsString('[*:has(>[data-tallkit-main])>&]:[grid-area:sidebar]', $html);
    $this->assertDoesNotMatchRegularExpression('/[\s"]\[grid-area:sidebar\]/', $html);
});

test('ghost sidebar has no background or border until it is a drawer', function () {
    $html = Blade::render('<tk:sidebar variant="ghost" stashable>Menu</tk:sidebar>');

    $this->assertStringNotContainsString('bg-zinc-50', $html);
    $this->assertStringNotContainsString('border-e', $html);
    $this->assertStringContainsString('data-stashed:bg-white', $html);
    $this->assertStringContainsString('bg-zinc-50', Blade::render('<tk:sidebar>Menu</tk:sidebar>'));
});

test('sidebar layout renders aside only with content', function () {
    $this->assertStringNotContainsString('<aside', Blade::render('<tk:layout.sidebar>Body</tk:layout.sidebar>'));

    $html = Blade::render('<tk:layout.sidebar>Body<x-slot:aside>Side</x-slot:aside></tk:layout.sidebar>');

    $this->assertStringContainsString('<aside', $html);
    $this->assertStringContainsString('Side', $html);
});

test('error page has a heading and links home', function () {
    $html = Blade::render('<tk:page.error code="419" />');

    $this->assertMatchesRegularExpression('/<h1[^>]*>/', $html);
    $this->assertStringContainsString('href="'.url('/').'"', $html);
});

test('main uses a custom id', function () {
    $this->assertStringContainsString('id="main-content"', Blade::render('<tk:main>Body</tk:main>'));
    $this->assertStringContainsString('id="content"', Blade::render('<tk:main id="content">Body</tk:main>'));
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

test('footer pads itself without a container', function () {
    $html = Blade::render('<tk:footer>Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer\s'.TALLKit::dataKey('footer').'[\s=>]/', $html);
    $this->assertStringContainsString('p-6 lg:p-8', $html);
    $this->assertStringNotContainsString(TALLKit::dataKey('container'), $html);
    $this->assertStringContainsString('Foot', $html);
});

test('sticky footer wraps its content in a container', function () {
    $html = Blade::render('<tk:footer sticky container container:class="xx-inner">Foot</tk:footer>');

    $this->assertMatchesRegularExpression('/<footer[^>]*class="[^"]*sticky bottom-0/', $html);
    $this->assertMatchesRegularExpression('/<div\s'.TALLKit::dataKey('container').'[^>]*xx-inner[^>]*>\s*Foot/', $html);
});

test('error layout shows the brand above the content', function () {
    $html = Blade::render('<tk:layout.error class="xx-error">Oops</tk:layout.error>');

    $this->assertMatchesRegularExpression('/<main[^>]*xx-error/', $html);
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('brand').'.*'.TALLKit::dataKey('container').'[^>]*>\s*Oops/s', $html);
});

test('error layout brand slot replaces the default brand', function () {
    $html = Blade::render('<tk:layout.error>Oops<x-slot:brand><span>Mine</span></x-slot:brand></tk:layout.error>');

    $this->assertStringContainsString('<span>Mine</span>', $html);
    $this->assertStringNotContainsString(TALLKit::dataKey('brand'), $html);
});

test('header layout renders the menu in the header and in the sidebar', function () {
    $html = Blade::render('<tk:layout.header :menu="[[\'label\' => \'Home\', \'href\' => \'/home\']]">Body</tk:layout.header>');

    $this->assertMatchesRegularExpression('/<header[^>]*\s'.TALLKit::dataKey('header').'[\s=>]/', $html);
    $this->assertSame(2, substr_count($html, 'aria-label="Main menu"'));
    $this->assertSame(2, substr_count($html, 'href="/home"'));
    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('sidebar').'[\s=>]/', $html);
    $this->assertMatchesRegularExpression('/<main[^>]*>.*Body/s', $html);
});

test('html meta fills the open graph and twitter tags', function () {
    $html = tags(Blade::render('<tk:html.meta title="A & B" description="Desc" />'));

    $this->assertStringContainsString('<meta name="title" content="A &amp; B" />', $html);
    $this->assertStringContainsString('<meta property="og:title" content="A &amp; B" />', $html);
    $this->assertStringContainsString('<meta name="twitter:description" content="Desc" />', $html);
    $this->assertStringContainsString('<link rel="canonical" href="'.url()->current().'" />', $html);
    $this->assertStringContainsString('<meta name="robots" content="index, follow" />', $html);
});

test('html meta leaves out tags without a value', function () {
    $html = Blade::render('<tk:html.meta :canonical="false" :robots="false" />');

    $this->assertStringNotContainsString('rel="canonical"', $html);
    $this->assertStringNotContainsString('name="robots"', $html);
    $this->assertStringNotContainsString('name="description"', $html);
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

test('html takes the google fonts props as an array', function () {
    $html = Blade::render('<tk:html :google-fonts="[\'families\' => [\'Inter:wght@400;700\', \'Roboto\'], \'display\' => \'swap\']">x</tk:html>');

    $this->assertStringContainsString('family=Inter:wght@400;700\\u0026family=Roboto', $html);
    $this->assertStringContainsString('family=Inter:wght@400;700&amp;family=Roboto&amp;display=swap', $html);
});

test('html takes the google fonts families as a string', function () {
    $html = Blade::render('<tk:html google-fonts="Inter">x</tk:html>');

    $this->assertStringContainsString('family=Inter', $html);
});

test('google fonts noscript renders only the fallback stylesheet', function () {
    $html = tags(Blade::render('<tk:google.fonts families="Inter" noscript />'));

    $this->assertMatchesRegularExpression('/^\s*<noscript>\s*<link rel="stylesheet" href="https:\/\/fonts.googleapis.com\/css2\?family=Inter" \/>\s*<\/noscript>\s*$/', $html);
});

test('appearance selector is a radio group with the three modes', function () {
    $html = Blade::render('<tk:appearance.selector dark:class="xx-dark" />');

    $this->assertMatchesRegularExpression('/role="radiogroup"\s+aria-label="Theme"\s+x-data="appearanceSelector"/', $html);
    $this->assertSame(3, substr_count($html, 'role="radio"'));
    $this->assertMatchesRegularExpression('/xx-dark[^<]*data-mode="dark"/', $html);
    $this->assertStringContainsString('data-mode="system"', $html);
    $this->assertStringContainsString('data-mode="light"', $html);
});

test('appearance view renders the slot in a dark and a light half', function () {
    $html = Blade::render('<tk:appearance.view><span>Preview</span></tk:appearance.view>');

    $this->assertStringContainsString('<html', $html);
    $this->assertSame(2, substr_count($html, '<span>Preview</span>'));
    $this->assertMatchesRegularExpression('/class="dark [^"]*".*Dark.*Light/s', $html);
    $this->assertStringNotContainsString(TALLKit::storageKey('appearance'), $html);
});

test('html renders the confirm dialog unless turned off', function () {
    $html = Blade::render('<tk:html confirm:size="sm">x</tk:html>');

    $this->assertStringContainsString('data-tallkit-confirm', $html);
    $this->assertStringContainsString('x-data="confirmDialog(', $html);
    $this->assertStringContainsString('role="alertdialog"', $html);
    $this->assertStringNotContainsString('confirm:size', $html);
    $this->assertStringNotContainsString('data-tallkit-confirm', Blade::render('<tk:html :confirm="false">x</tk:html>'));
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
    $this->assertMatchesRegularExpression('/<a[^>]*target="_blank"[^>]*href="https:\/\/acme.com"[^>]*rel="noopener noreferrer"/', $html);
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
