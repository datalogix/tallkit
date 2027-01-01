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
    $this->assertMatchesRegularExpression('/Ada Lovelace.*role="separator".*role="menu".*href="\/logout"/s', $html);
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

test('avatar status adds a dot announced with the name', function () {
    $dot = fn (string $html) => preg_match('/<span\b(?:(?!<span\b).)*?data-tallkit-avatar-status.*?<\/span>/s', $html, $m) ? $m[0] : '';

    $html = Blade::render('<tk:avatar name="Ana Lima" status="away" />');
    $this->assertStringContainsString('aria-label="Ana Lima, Away"', $html);
    $this->assertStringContainsString('aria-hidden="true"', $dot($html));
    $this->assertStringContainsString('bg-amber-400', $dot($html));
    $this->assertStringContainsString('bottom-0 end-0', $dot($html));
    $this->assertStringContainsString('[:where(&)]:size-2.5', $dot($html));

    app()->setLocale('pt_BR');
    $this->assertStringContainsString('aria-label="Ana Lima, Ocupado"', Blade::render('<tk:avatar name="Ana Lima" status="busy" />'));
    app()->setLocale('en');

    $this->assertStringContainsString('bg-green-500', $dot(Blade::render('<tk:avatar name="A" status="online" size="xl" />')));
    $this->assertStringContainsString('[:where(&)]:size-3.5', $dot(Blade::render('<tk:avatar name="A" status="online" size="xl" />')));
    $this->assertStringContainsString('bg-zinc-400', $dot(Blade::render('<tk:avatar name="A" status="offline" />')));
    $this->assertStringContainsString('-bottom-0.5 -end-0.5', $dot(Blade::render('<tk:avatar name="A" status="busy" square />')));

    $custom = Blade::render('<tk:avatar name="Eva" status="violet" status:label="In a meeting" status:class="ring-0" />');
    $this->assertStringContainsString('aria-label="Eva, In a meeting"', $custom);
    $this->assertStringContainsString('tallkit-color-violet bg-(--tallkit-fill)', $dot($custom));
    $this->assertStringContainsString('ring-0', $dot($custom));
    $this->assertStringNotContainsString('label=', $dot($custom));
    $this->assertStringContainsString('aria-label="Eva"', Blade::render('<tk:avatar name="Eva" status="violet" />'));

    $alone = $dot(Blade::render('<tk:avatar status="online" />'));
    $this->assertStringContainsString('role="img"', $alone);
    $this->assertStringContainsString('aria-label="Online"', $alone);
    $this->assertStringContainsString('aria-hidden="true"', $dot(Blade::render('<tk:avatar status="teal" />')));
    $this->assertStringContainsString('aria-hidden="true"', $dot(Blade::render('<tk:avatar name="A" alt="" status="online" />')));
    $this->assertStringNotContainsString('Online', Blade::render('<tk:avatar name="A" alt="" status="online" />'));

    $this->assertStringNotContainsString('data-tallkit-avatar-status', Blade::render('<tk:avatar name="A" status="unknown" />'));
    $this->assertStringNotContainsString('data-tallkit-avatar-status', Blade::render('<tk:avatar name="A" />'));
});

test('avatar group moves the status dot to the start corner', function () {
    $html = Blade::render('<tk:avatar.group :items="[[\'name\' => \'Ana\', \'status\' => \'online\']]" />');

    $this->assertStringContainsString('data-tallkit-avatar-group', $html);
    $this->assertStringContainsString('[[data-tallkit-avatar-group]>*>&]:start-0', $html);
});

test('interactive avatar keeps its name without the img role', function () {
    foreach (['as="button"', 'as="a"', 'href="/u/1"', 'type="button"'] as $attribute) {
        $html = Blade::render('<tk:avatar name="Ana Lima" '.$attribute.' />');

        $this->assertStringNotContainsString('role="img"', $html, $attribute);
        $this->assertStringContainsString('aria-label="Ana Lima"', $html, $attribute);
    }

    $this->assertStringContainsString('role="img"', Blade::render('<tk:avatar name="Ana Lima" as="div" />'));
});

test('avatar menu showing the profile keeps valid content in its button', function () {
    $html = Blade::render('<tk:avatar.menu name="Ada Lovelace" email="ada@example.com" profile />');

    preg_match('/<button.*?<\/button>/s', $html, $button);
    $this->assertDoesNotMatchRegularExpression('/<(div|p|h[1-6])[\s>]/', $button[0]);
    $this->assertStringContainsString('Ada Lovelace', $button[0]);
});
