<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('comment shows the avatar, the author, the meta, the time, the body and the actions, named by its header', function () {
    $this->freezeTime();
    $html = Blade::render('<tk:comment id="c1" author="Ana & Bia" meta="team" :time="now()->subMinutes(5)" avatar="https://example.com/a.png" author:class="who">Line one'."\n".'line <b>two</b><x-slot:actions><tk:button size="xs">Reply</tk:button></x-slot:actions></tk:comment>');

    $this->assertMatchesRegularExpression('/<article[^>]*id="c1"[^>]*aria-labelledby="c1-header"|<article[^>]*aria-labelledby="c1-header"[^>]*id="c1"/', $html);
    $this->assertMatchesRegularExpression('/<img[^>]*src="https:\/\/example.com\/a.png"/', $html);
    $this->assertMatchesRegularExpression('/id="c1-header"[^>]*>\s*<span class="font-semibold[^"]*who">Ana &amp; Bia<\/span>\s*<span[^>]*>\s*<span aria-hidden="true">·<\/span>\s*team\s*<\/span>\s*<time[^>]*>5 minutes ago<\/time>/', $html);
    $this->assertStringNotContainsString('whitespace-pre', $html);
    $this->assertStringContainsString('line <b>two</b>', $html);
    $this->assertStringContainsString('line &lt;b&gt;two&lt;/b&gt;', Blade::render('<tk:comment author="A">{{ $body }}</tk:comment>', ['body' => 'line <b>two</b>']));
    $this->assertMatchesRegularExpression('/<div class="mt-2 flex[^"]*">\s*<button[^>]*>.*Reply/s', $html);
    $this->assertStringNotContainsString('author:class', $html);
});

test('comment takes the author from the user and its initials without an image', function () {
    $html = Blade::render('<tk:comment :user="$user">Hi</tk:comment>', ['user' => (object) ['name' => 'Bruno Reis']]);

    $this->assertStringContainsString('Bruno Reis</span>', $html);
    $this->assertStringContainsString('BR', $html);
    $this->assertStringNotContainsString('<time', $html);
});

test('comment body prop is plain text that keeps its line breaks, the slot renders as written', function () {
    $html = Blade::render('<tk:comment author="A" :body="$body" />', ['body' => "One <b>\ntwo"]);

    $this->assertMatchesRegularExpression('/One &lt;b&gt;<br \/>\ntwo/', $html);

    $html = Blade::render('<tk:comment author="A"><p>One</p>'."\n\n".'<p>Two</p></tk:comment>');

    $this->assertMatchesRegularExpression('/<p>One<\/p>\s*<p>Two<\/p>/', $html);
    $this->assertStringNotContainsString('<br', $html);
});

test('comment makes the avatar decorative beside the name, and leaves it out with avatar false', function () {
    $html = Blade::render('<tk:comment author="Ana Souza">Hi</tk:comment>');

    $this->assertMatchesRegularExpression('/<[^>]*aria-hidden="true"[^>]*>\s*<span[^>]*>\s*AS\s*<\/span>/', $html);
    $this->assertStringNotContainsString('aria-label="Ana Souza"', $html);
    $this->assertStringContainsString('aria-label="Ana"', Blade::render('<tk:comment author="Ana Souza" avatar:alt="Ana">Hi</tk:comment>'));
    $this->assertStringContainsString('aria-label="Bot"', Blade::render('<tk:comment avatar:name="Bot" meta="system">Hi</tk:comment>'));

    $html = Blade::render('<tk:comment author="Ana Souza" :avatar="false">Hi</tk:comment>');

    $this->assertStringNotContainsString('AS', $html);
    $this->assertStringNotContainsString('data-tallkit-avatar', $html);
});

test('comment separates the meta only after an author, and drops the header without any of its parts', function () {
    $html = Blade::render('<tk:comment meta="team">Hi</tk:comment>');

    $this->assertStringNotContainsString('·', $html);
    $this->assertMatchesRegularExpression('/<span class="text-zinc-500[^"]*">\s*team\s*<\/span>/', $html);
    $this->assertStringContainsString('aria-labelledby', $html);

    $html = Blade::render('<tk:comment>Hi</tk:comment>');

    $this->assertStringNotContainsString('aria-labelledby', $html);
    $this->assertStringNotContainsString('-header', $html);
    $this->assertStringNotContainsString('mt-1', $html);
});

test('comment puts the replies after the body and the actions, outside the body', function () {
    $html = Blade::render('<tk:comment author="A" replies:class="r-x">Parent<x-slot:actions><tk:button>Reply</tk:button></x-slot:actions><x-slot:replies><tk:comment.group><tk:comment author="B">Child</tk:comment></tk:comment.group></x-slot:replies></tk:comment>');

    $this->assertMatchesRegularExpression('/>\s*Parent\s*<\/div>.*Reply.*<div class="mt-4 r-x">\s*<section[^>]*data-tallkit-comment-group.*<article.*Child/s', $html);
    $this->assertSame(2, substr_count($html, '<article'));
    $this->assertStringNotContainsString('replies:class', $html);
});

test('comment variants: bubble puts the text in a balloon, own on the other side, card in a box, ghost without avatar', function () {
    $bubble = Blade::render('<tk:comment variant="bubble" author="Ana" body="Hi" />');
    $this->assertMatchesRegularExpression('/<div class="[^"]*bg-zinc-100[^"]*rounded-2xl[^"]*rounded-ss-md[^"]*">\s*Hi/', $bubble);

    $own = Blade::render('<tk:comment variant="bubble" own author="Me" body="Hello" />');
    $this->assertMatchesRegularExpression('/<article[^>]*class="[^"]*flex-row-reverse/', $own);
    $this->assertMatchesRegularExpression('/class="[^"]*bg-\[var\(--color-accent\)\][^"]*ms-auto[^"]*rounded-se-md/', $own);
    $this->assertStringContainsString('justify-end', $own);

    $ownColored = Blade::render('<tk:comment variant="bubble" own color="emerald" body="Hello" />');
    $this->assertStringContainsString('tallkit-color-emerald bg-(--tallkit-solid) text-(--tallkit-on-solid)', $ownColored);

    $note = Blade::render('<tk:comment variant="bubble" color="amber" body="Note" />');
    $this->assertStringContainsString('tallkit-color-amber bg-(--tallkit-soft) text-(--tallkit-on-soft)', $note);

    $card = Blade::render('<tk:comment variant="card" author="Ana" body="Hi" />');
    $this->assertMatchesRegularExpression('/<article[^>]*class="[^"]*bg-white dark:\[:where\(&\)\]:bg-zinc-800 \[:where\(&\)\]:text-zinc-700 dark:\[:where\(&\)\]:text-white\/70 border border-zinc-100 dark:border-white\/10 shadow-sm/', $card);
    $this->assertStringContainsString('tallkit-color-blue border border-(--tallkit-border) bg-(--tallkit-soft)', Blade::render('<tk:comment variant="card" color="blue" body="Hi" />'));

    $ghost = Blade::render('<tk:comment variant="ghost" author="System" body="Moved" />');
    $this->assertStringNotContainsString('data-tallkit-avatar', $ghost);
    $this->assertStringContainsString('mt-0.5', $ghost);

    // own only changes a bubble, color only a bubble or a card.
    $plain = Blade::render('<tk:comment own color="red" author="Ana" body="Hi" />');
    $this->assertStringNotContainsString('flex-row-reverse', $plain);
    $this->assertStringNotContainsString('tallkit-color-red', $plain);
});

test('comment takes the variant of its group, replies included, and ignores one it does not know', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:comment.group variant="bubble">
            <tk:comment body="One">
                <x-slot:replies>
                    <tk:comment body="Reply" />
                </x-slot:replies>
            </tk:comment>
            <tk:comment variant="card" body="Two" />
        </tk:comment.group>
    BLADE);

    $this->assertSame(2, substr_count($html, 'rounded-2xl'));
    $this->assertMatchesRegularExpression('/<article[^>]*class="[^"]*bg-white dark:\[:where\(&\)\]:bg-zinc-800 \[:where\(&\)\]:text-zinc-700 dark:\[:where\(&\)\]:text-white\/70 border border-zinc-100 dark:border-white\/10 shadow-sm/', $html);

    $modal = Blade::render('<tk:comment variant="flyout" body="Hi" />');
    $this->assertStringNotContainsString('rounded-2xl', $modal);
    $this->assertStringContainsString('data-tallkit-avatar', $modal);
});

test('comment group stacks the comments and puts the reply under a border', function () {
    $html = Blade::render('<tk:comment.group aria-label="Comments" reply:class="r-x"><tk:comment author="A">One</tk:comment><x-slot:reply><textarea></textarea></x-slot:reply></tk:comment.group>');

    $this->assertMatchesRegularExpression('/^\s*<section[^>]*aria-label="Comments"[^>]*data-tallkit-comment-group|^\s*<section[^>]*data-tallkit-comment-group[^>]*aria-label="Comments"/', $html);
    $this->assertMatchesRegularExpression('/<div class="border-t[^"]*r-x">\s*<textarea>/', $html);
    $this->assertStringNotContainsString('border-t', Blade::render('<tk:comment.group><tk:comment author="A">One</tk:comment></tk:comment.group>'));
});
