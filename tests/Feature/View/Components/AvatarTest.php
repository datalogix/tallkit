<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Blade;

test('bound avatar name is escaped once', function () {
    $html = Blade::render('<tk:avatar :name="$who" tooltip />', ['who' => "O'Neil & Co"]);

    $this->assertStringContainsString('aria-label="O&#039;Neil &amp; Co"', $html);
    $this->assertStringNotContainsString('&amp;#039;', $html);
    $this->assertStringNotContainsString('&amp;amp;', $html);
});

test('avatar given a null name does not show the authenticated user', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Auth User']));

    $this->assertStringNotContainsString('Auth User', Blade::render('<tk:avatar :name="null" />'));
    $this->assertStringContainsString('Auth User', Blade::render('<tk:avatar />'));
});

test('avatar group escapes item attributes', function () {
    $html = Blade::render('<tk:avatar.group :items="$items" />', [
        'items' => [['name' => "O'Neil", 'title' => '"><b>x</b>']],
    ]);

    $this->assertStringNotContainsString('"><b>', $html);
    $this->assertStringContainsString('aria-label="O&#039;Neil"', $html);
});

test('avatar initials zero and color seed does not leak', function () {
    $html = Blade::render('<tk:avatar initials="0" color:seed="x" :user="false" />');

    $this->assertMatchesRegularExpression('/<span[^>]*>\s*0\s*<\/span>/', preg_replace('/\sclass="[^"]*"/', '', $html));
    $this->assertStringNotContainsString('color:seed', $html);
});

test('avatar logo shows the whole image and keeps the initials fallback', function () {
    $img = fn (string $html) => preg_match('/<img[^>]*class="([^"]*)"/', $html, $match) ? $match[1] : null;

    $photo = $img(Blade::render('<tk:avatar name="Ada" src="https://example.com/a.png" />'));
    $logo = $img(Blade::render('<tk:avatar logo name="Acme" src="https://example.com/a.png" />'));
    $square = $img(Blade::render('<tk:avatar logo square name="Acme" src="https://example.com/a.png" />'));
    $fallback = Blade::render('<tk:avatar logo square color="auto" name="Acme Inc" :user="false" />');

    expect($photo)->toContain('object-cover')->not->toContain('object-contain')
        ->and($logo)->toContain('object-contain', 'bg-white', 'border', 'p-[15%]')->not->toContain('object-cover')
        ->and($square)->toContain('object-contain', 'p-0.5')->not->toContain('p-[15%]')
        ->and($fallback)->not->toContain('<img', ' logo')
        ->and(preg_replace('/\s+/', ' ', strip_tags($fallback)))->toContain('AI');
});

test('avatar menu shows the avatar in the button and the profile in the menu', function () {
    $html = Blade::render('<tk:avatar.menu name="Ada Lovelace" :items="[[\'label\' => \'Sign out\', \'href\' => \'/logout\']]" />');

    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Account menu"[^>]*>\s*<span[^>]*aria-label="Ada Lovelace"/', $html);
    $this->assertMatchesRegularExpression('/role="menu".*Ada Lovelace.*role="separator".*href="\/logout"/s', $html);
});

test('avatar menu with a profile shows it in the button only', function () {
    $html = Blade::render('<tk:avatar.menu name="Ada Lovelace" profile />');

    $this->assertStringNotContainsString('Account menu', $html);
    $this->assertSame(1, substr_count($html, 'Ada Lovelace'));
    $this->assertStringNotContainsString('role="separator"', $html);
});

test('avatar name and email are data, never translated', function () {
    app('translator')->addLines(['*.Guest' => 'Visitante', '*.guest@example.com' => 'TWICE'], 'en');

    $html = Blade::render('<tk:avatar name="Guest" tooltip />');

    $this->assertStringContainsString('aria-label="Guest"', $html);
    $this->assertStringContainsString('data-tallkit-tooltip="Guest"', $html);
    $this->assertStringNotContainsString('Visitante', $html);

    $html = Blade::render('<tk:avatar email="guest@example.com" />');

    $this->assertStringContainsString('aria-label="guest@example.com"', $html);
    $this->assertStringNotContainsString('TWICE', $html);

    $html = Blade::render('<tk:avatar.profile name="Guest" email="guest@example.com" show-email />');

    $this->assertStringContainsString('Guest', $html);
    $this->assertStringNotContainsString('Visitante', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});

test('avatar looks are a variant, and the old color values are its aliases', function () {
    foreach (['subtle' => 'bg-zinc-800/5', 'outline' => 'after:inset-ring-zinc-300', 'ghost' => 'bg-transparent'] as $look => $class) {
        $this->assertStringContainsString($class, Blade::render('<tk:avatar variant="'.$look.'" name="Ana Lima" />'), $look);
    }

    $render = fn ($attributes) => Blade::render('<tk:avatar '.$attributes.' name="Ana Lima" />');

    foreach (['filled' => 'subtle', 'outline' => 'outline', 'ghost' => 'ghost'] as $color => $variant) {
        $this->assertSame($render('variant="'.$variant.'"'), $render('color="'.$color.'"'), $color);
    }

    $this->assertStringContainsString('bg-transparent text-zinc-500', $render('color="subtle"'));
    $this->assertStringNotContainsString('text-zinc-500', $render('variant="ghost"'));
    $this->assertStringNotContainsString('text-zinc-500', $render('color="subtle" variant="ghost"'));
    $this->assertStringNotContainsString('bg-transparent', $render('variant="unknown"'));
    $this->assertStringNotContainsString('bg-zinc-800/5', $render('variant="filled"'));
});

test('avatar takes a palette with a look, and accent and inverse as palettes', function () {
    $html = Blade::render('<tk:avatar variant="outline" color="red" name="Ana Lima" />');

    $this->assertStringContainsString('after:inset-ring-zinc-300', $html);
    $this->assertStringContainsString('tallkit-color-red', $html);
    $this->assertStringContainsString('text-(--tallkit-text)', $html);
    $this->assertStringContainsString('bg-[var(--color-accent)]', Blade::render('<tk:avatar color="accent" name="Ana Lima" />'));
    $this->assertStringContainsString('bg-zinc-800', Blade::render('<tk:avatar color="inverse" name="Ana Lima" />'));
    $this->assertStringContainsString('tallkit-color-', Blade::render('<tk:avatar color="auto" variant="subtle" name="Ana Lima" />'));
});
