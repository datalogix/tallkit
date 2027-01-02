<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

enum BadgeTestStatus: string
{
    case Paid = 'paid';
    case Late = 'late';

    public function label(): string
    {
        return $this === self::Paid ? 'Paid' : 'Overdue';
    }

    public function color(): string
    {
        return $this === self::Paid ? 'green' : 'red';
    }

    public function icon(): ?string
    {
        return $this === self::Paid ? 'mdi:check' : null;
    }
}

enum BadgeTestSize
{
    case Small;
}

test('user classes keep the truncation', function () {
    $badge = Blade::render('<tk:badge content:class="text-red-500">Long</tk:badge>');
    $split = Blade::render('<tk:badge href="/x" closable content:class="text-red-500">Long</tk:badge>');
    $profile = Blade::render('<tk:avatar.profile name="Ann" description="ann@example.com" name:class="font-semibold" container:class="gap-1" />');

    foreach ([$badge, $split] as $html) {
        $this->assertMatchesRegularExpression('/class="[^"]*truncate[^"]*text-red-500/', $html);
        $this->assertStringNotContainsString('content:class', $html);
    }

    $this->assertMatchesRegularExpression('/class="[^"]*truncate[^"]*font-semibold/', $profile);
    $this->assertMatchesRegularExpression('/class="[^"]*min-w-0[^"]*gap-1|class="[^"]*gap-1[^"]*min-w-0/', $profile);
});

test('a badge dot is a colored dot named by its label', function () {
    $html = Blade::render('<tk:badge dot color="green" label="Up to date" />');

    $this->assertMatchesRegularExpression('/^\s*<span[^>]*data-tallkit-badge-dot/', $html);
    $this->assertStringContainsString('role="img"', $html);
    $this->assertStringContainsString('aria-label="Up to date"', $html);
    $this->assertStringContainsString('data-tallkit-tooltip="Up to date"', $html);
    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringNotContainsString('animate-ping', $html);
    $this->assertStringContainsString('before:animate-ping', Blade::render('<tk:badge dot pulse label="Live" />'));

    $plain = Blade::render('<tk:badge dot color="green" />');
    $this->assertStringContainsString('aria-hidden="true"', $plain);
    $this->assertStringNotContainsString('role="img"', $plain);
});

test('badge group shows up to max badges and counts the rest', function () {
    $html = Blade::render('<tk:badge.group :items="$items" max="2" color="blue" more:data-more="1" />', ['items' => ['PHP', 'Go', 'Rust', '<b>C</b>']]);

    $this->assertStringContainsString('PHP', $html);
    $this->assertStringContainsString('Go', $html);
    $this->assertStringNotContainsString('Rust', $html);
    $this->assertStringContainsString('<span aria-hidden="true">+2</span>', $html);
    $this->assertStringContainsString('2 more', $html);
    $this->assertStringContainsString('data-more="1"', $html);
    $this->assertStringNotContainsString('more:', $html);
});

test('badge group without max shows every badge and escapes them', function () {
    $html = Blade::render('<tk:badge.group :items="$items" />', ['items' => ['PHP', '<b>C</b>']]);

    $this->assertStringContainsString('&lt;b&gt;C&lt;/b&gt;', $html);
    $this->assertStringNotContainsString('aria-hidden="true">+', $html);
    $this->assertStringContainsString('<span aria-hidden="true">+1</span>', Blade::render('<tk:badge.group :items="[\'a\']" :max="0" />'));
});

test('badge close names the badge with one translation', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE', '*.Remove :name' => 'Remover :name'], 'en');

    $html = Blade::render('<tk:badge label="A" closable />');

    $this->assertStringContainsString('aria-label="Remover B"', $html);
    $this->assertStringNotContainsString('TWICE', $html);

    $html = Blade::render(<<<'BLADE'
        <tk:badge :label="TALLKit::translated('Tom\'s & co')" closable />
        BLADE);

    $this->assertStringContainsString('aria-label="Remover Tom&#039;s &amp; co"', $html);
});

test('badge variants: soft by default, solid, outline and subtle, with solid kept as an alias', function () {
    $pill = fn (string $html) => preg_match('/<span\s+class="([^"]*)"\s+data-tallkit-badge=/', $html, $m) ? $m[1] : '';

    $default = $pill(Blade::render('<tk:badge color="blue">A</tk:badge>'));
    $this->assertStringContainsString('tallkit-color-blue text-(--tallkit-on-soft)', $default);
    $this->assertStringContainsString('bg-(--tallkit-soft)', $default);
    $this->assertSame($default, $pill(Blade::render('<tk:badge variant="soft" color="blue">A</tk:badge>')));
    $this->assertSame($default, $pill(Blade::render('<tk:badge variant="other" color="blue">A</tk:badge>')));

    $solid = $pill(Blade::render('<tk:badge variant="solid" color="blue">A</tk:badge>'));
    $this->assertStringContainsString('bg-(--tallkit-solid) text-(--tallkit-on-solid)', $solid);
    $this->assertSame($solid, $pill(Blade::render('<tk:badge solid color="blue">A</tk:badge>')));
    $this->assertSame($default, $pill(Blade::render('<tk:badge solid variant="soft" color="blue">A</tk:badge>')));

    $outline = $pill(Blade::render('<tk:badge variant="outline" color="blue">A</tk:badge>'));
    $this->assertStringContainsString('tallkit-color-blue text-(--tallkit-text)', $outline);
    $this->assertMatchesRegularExpression('/(^| )border( |$)/', $outline);
    $this->assertStringContainsString('border-(--tallkit-border)', $outline);
    $this->assertStringNotContainsString('bg-(--tallkit-soft)', $outline);
    $this->assertStringContainsString('border-dashed', $pill(Blade::render('<tk:badge variant="outline" border="dashed">A</tk:badge>')));
    $this->assertStringContainsString('tallkit-color-zinc text-(--tallkit-text)', $pill(Blade::render('<tk:badge variant="outline">A</tk:badge>')));
    $this->assertStringContainsString('border-[var(--color-accent)]', $pill(Blade::render('<tk:badge variant="outline" color="accent">A</tk:badge>')));

    $subtle = $pill(Blade::render('<tk:badge variant="subtle" color="red">A</tk:badge>'));
    $this->assertStringContainsString('tallkit-color-red text-(--tallkit-text)', $subtle);
    $this->assertStringContainsString('bg-zinc-800/4 dark:bg-white/8', $subtle);
    $this->assertStringNotContainsString('border', $subtle);
    $this->assertStringContainsString('text-zinc-800 dark:text-white', $pill(Blade::render('<tk:badge variant="subtle" color="inverse">A</tk:badge>')));
    $this->assertStringNotContainsString('variant=', Blade::render('<tk:badge variant="subtle">A</tk:badge>'));
});

test('badge value takes the label, color and icon of an enum, the tag winning', function () {
    $html = Blade::render('<tk:badge :value="$value" />', ['value' => BadgeTestStatus::Paid]);
    $this->assertStringContainsString('Paid', $html);
    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('<svg', $html);
    $this->assertStringNotContainsString('value=', $html);

    $html = Blade::render('<tk:badge :value="$value" color="blue" label="Mine" />', ['value' => BadgeTestStatus::Late]);
    $this->assertStringContainsString('Mine', $html);
    $this->assertStringNotContainsString('Overdue', $html);
    $this->assertStringContainsString('tallkit-color-blue', $html);
    $this->assertStringNotContainsString('<svg', $html);

    // Already translated: a label that is a key in the app's translations is shown as is.
    app('translator')->addLines(['*.Overdue' => 'Atrasado'], 'en');
    $this->assertStringContainsString('Overdue', Blade::render('<tk:badge :value="$value" />', ['value' => BadgeTestStatus::Late]));
    $this->assertStringContainsString('Small', Blade::render('<tk:badge :value="$value" />', ['value' => BadgeTestSize::Small]));
    $this->assertStringContainsString('aria-label="Paid"', Blade::render('<tk:badge dot :value="$value" />', ['value' => BadgeTestStatus::Paid]));
});

test('an inverse dot takes the inverse palette', function () {
    $html = Blade::render('<tk:badge dot color="inverse" />');

    $this->assertStringContainsString('tallkit-color-inverse bg-(--tallkit-fill)', $html);
    $this->assertStringContainsString('bg-[var(--color-accent)]', Blade::render('<tk:badge dot color="accent" />'));
});

test('a subtle badge has a faint enough background for every palette text to keep 4.5:1', function () {
    $html = Blade::render('<tk:badge variant="subtle" color="yellow">New</tk:badge>');

    $this->assertStringContainsString('bg-zinc-800/4 dark:bg-white/8', $html);
});

test('badge suffix takes the badge text color, readable on its tinted background', function () {
    $html = Blade::render('<tk:badge color="sky" suffix="12" suffix:class="ms-1">Messages</tk:badge>');

    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*text-current[^"]*ms-1[^"]*"[^>]*>\s*12/', $html);
});
