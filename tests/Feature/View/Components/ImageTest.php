<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('image loads lazily inside a frame that holds the fallback', function () {
    $html = Blade::render('<tk:image src="https://example.com/a.jpg" alt="A forest" class="w-80" id="photo" />');

    $this->assertMatchesRegularExpression('/<span(?=[^>]*id="photo")(?=[^>]*x-data="imageFallback")(?=[^>]*class="[^"]*w-80)(?=[^>]*'.TALLKit::dataKey('image').')/', $html);
    $this->assertMatchesRegularExpression('/<img(?=[^>]*src="https:\/\/example.com\/a.jpg")(?=[^>]*alt="A forest")(?=[^>]*loading="lazy")(?=[^>]*decoding="async")(?=[^>]*x-ref="image")(?=[^>]*x-bind:hidden="failed")/', $html);
    $this->assertMatchesRegularExpression('/<span(?=[^>]*role="img")(?=[^>]*aria-label="A forest")(?=[^>]*'.TALLKit::dataKey('image-fallback').')(?=[^>]*hidden)(?=[^>]*x-bind:hidden="! failed")/', $html);
    preg_match('/ d="[^"]+"/', Blade::render('<tk:icon name="mdi:image-off-outline" />'), $icon);
    $this->assertStringContainsString($icon[0], $html);
    $this->assertStringNotContainsString('<figure', $html);
    $this->assertStringNotContainsString('id="photo"', explode('<img', $html)[1]);
});

test('image passes the img attributes through and lets loading be changed', function () {
    $html = Blade::render('<tk:image src="/a.jpg" alt="" srcset="/a.jpg 1x, /b.jpg 2x" sizes="50vw" loading="eager" fetchpriority="high" image:class="object-top" />');
    $img = explode('/>', explode('<img', $html)[1])[0];

    foreach (['srcset="/a.jpg 1x, /b.jpg 2x"', 'sizes="50vw"', 'loading="eager"', 'fetchpriority="high"', 'alt=""', 'object-top', 'object-cover'] as $attribute) {
        $this->assertStringContainsString($attribute, $img);
    }

    $this->assertStringContainsString('aria-hidden="true"', $html);
    $this->assertStringNotContainsString('alt=', Blade::render('<tk:image src="/a.jpg" />'));
});

test('image ratio, fit and rounded shape the frame', function () {
    $render = fn (string $tag) => Blade::render($tag);

    $this->assertStringContainsString('style="aspect-ratio: 16 / 9;"', $render('<tk:image src="/a.jpg" ratio="16/9" />'));
    $this->assertStringContainsString('style="aspect-ratio: 4 / 3;"', $render('<tk:image src="/a.jpg" ratio="4:3" />'));
    $this->assertStringContainsString('style="aspect-ratio: 1 / 1;"', $render('<tk:image src="/a.jpg" ratio="square" />'));
    $this->assertStringContainsString('style="aspect-ratio: 16 / 9;"', $render('<tk:image src="/a.jpg" ratio="video" />'));
    $this->assertStringContainsString('style="aspect-ratio: 1.5;"', $render('<tk:image src="/a.jpg" :ratio="1.5" />'));
    $this->assertStringNotContainsString('aspect-ratio', $render('<tk:image src="/a.jpg" ratio="wide; color: red" />'));
    $this->assertStringContainsString('style="aspect-ratio: 200 / 100; width: 200px;"', $render('<tk:image src="/a.jpg" width="200" height="100" />'));

    $this->assertStringContainsString('object-contain', $render('<tk:image src="/a.jpg" fit="contain" />'));
    $this->assertStringContainsString('object-cover', $render('<tk:image src="/a.jpg" fit="bogus" />'));

    $this->assertStringContainsString('[:where(&)]:rounded-lg', $render('<tk:image src="/a.jpg" rounded />'));
    $this->assertStringContainsString('[:where(&)]:rounded-xl', $render('<tk:image src="/a.jpg" rounded="xl" />'));
    $this->assertStringContainsString('[:where(&)]:rounded-full', $render('<tk:image src="/a.jpg" rounded="full" />'));
    $this->assertStringNotContainsString('rounded', $render('<tk:image src="/a.jpg" />'));
});

test('image fallback is a second image, initials, an icon or a slot', function () {
    $html = Blade::render('<tk:image src="/a.jpg" fallback="/b.jpg" initials="AB" icon="mdi:user" />');

    $this->assertStringContainsString('imageFallback(JSON.parse(', $html);
    $this->assertStringContainsString('\\\\\\/b.jpg', $html);
    $this->assertMatchesRegularExpression('/>\s*AB\s*<\/span>/', $html);

    preg_match('/ d="[^"]+"/', Blade::render('<tk:icon name="mdi:user" />'), $user);
    $this->assertStringContainsString($user[0], Blade::render('<tk:image src="/a.jpg" icon="mdi:user" />'));

    $slot = Blade::render('<tk:image src="/a.jpg"><x-slot:fallback><b>No photo</b></x-slot:fallback></tk:image>');
    $this->assertStringContainsString('<b>No photo</b>', $slot);

    $empty = Blade::render('<tk:image alt="Nothing" />');
    $this->assertStringNotContainsString('<img', $empty);
    $this->assertStringNotContainsString('x-data', $empty);
    $this->assertDoesNotMatchRegularExpression('/'.TALLKit::dataKey('image-fallback').'[^>]*hidden/', $empty);
});

test('image caption wraps it in a figure', function () {
    $html = Blade::render('<tk:image src="/a.jpg" alt="Lake" caption="Lake at dawn" class="w-60" frame:class="shadow" caption:class="italic" ratio="square" />');

    $this->assertMatchesRegularExpression('/^<figure class="[^"]*w-60/', trim($html));
    $this->assertMatchesRegularExpression('/<span(?=[^>]*class="[^"]*shadow)(?=[^>]*aspect-ratio)/', $html);
    $this->assertMatchesRegularExpression('/<figcaption class="[^"]*italic[^"]*">\s*Lake at dawn\s*<\/figcaption>\s*<\/figure>/', $html);

    $slot = Blade::render('<tk:image src="/a.jpg"><x-slot:caption>By <a href="#">Ana</a></x-slot:caption></tk:image>');
    $this->assertStringContainsString('By <a href="#">Ana</a>', $slot);
});

test('image alt and caption are translated once, data stays as is', function () {
    app('translator')->addLines(['*.Lake at dawn' => 'Lago ao amanhecer', '*.Lake' => 'Lago'], 'pt_BR');
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:image src="/a.jpg" alt="Lake" caption="Lake at dawn" />');

    $this->assertStringContainsString('alt="Lago"', $html);
    $this->assertStringContainsString('Lago ao amanhecer', $html);
    $this->assertStringContainsString('alt="Lake"', Blade::render('<tk:image src="/a.jpg" :alt="TALLKit::untranslated(\'Lake\')" />'));
});

test('the image fallback initials keep 4.5:1 on their gray surface', function () {
    $html = Blade::render('<tk:image src="https://example.com/missing.jpg" alt="Project Atlas" initials="PA" />');

    $this->assertStringContainsString('text-zinc-600 dark:text-zinc-400', $html);
});
