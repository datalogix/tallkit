<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;

// What a false @if leaves in a slot inside Livewire.
const MARKERS = '<!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->';

test('time shows the relative time with a markers only slot', function () {
    $html = Blade::render('<tk:time value="2020-01-01">'.MARKERS.'</tk:time>');

    $this->assertMatchesRegularExpression('/<time[^>]*>[^<]*ago<\/time>/', preg_replace('/\sclass="[^"]*"/', '', $html));
    $this->assertStringContainsString('>0<', Blade::render('<tk:time fallback="0" />'));
});

test('time says just now for the current moment', function () {
    $this->freezeTime();
    $text = fn ($value) => trim(strip_tags(Blade::render('<tk:time :value="$v" />', ['v' => $value])));

    $this->assertSame('just now', $text(now()));
    $this->assertSame('5 seconds ago', $text(now()->subSeconds(5)));

    app()->setLocale('pt_BR');

    $this->assertSame('agora', $text(now()));
    $this->assertSame('há 5 segundos', $text(now()->subSeconds(5)));
});

test('time elapsed counts from the value as a timer, and stops at end', function () {
    $this->freezeTime();
    $start = now()->subSeconds(5025);

    $live = Blade::render('<tk:time :value="$start" elapsed class="x" />', compact('start'));

    $this->assertMatchesRegularExpression('/<time[^>]*>01:23:45<\/time>/', $live);
    foreach (['role="timer"', 'x-data="timeElapsed"', 'data-tallkit-time-elapsed="5025"', 'class="tabular-nums x"'] as $attribute) {
        $this->assertStringContainsString($attribute, $live);
    }
    $this->assertStringNotContainsString('time-rendered', $live);
    $this->assertStringContainsString('datetime="'.$start->toIso8601String().'"', $live);

    $ended = Blade::render('<tk:time :value="$start" :end="$end" elapsed />', ['start' => $start, 'end' => $start->copy()->addSeconds(90)]);

    $this->assertMatchesRegularExpression('/<time[^>]*role="timer"[^>]*>00:01:30<\/time>/', $ended);
    $this->assertStringNotContainsString('x-data', $ended);
    $this->assertStringContainsString('>00:00:00<', Blade::render('<tk:time :value="now()->addHour()" :end="now()" elapsed />'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:time :value="$start" elapsed>Running</tk:time>', compact('start')));
});

test('time elapsed with a value in the future sends the signed seconds and shows zero until then', function () {
    $this->freezeTime();

    $html = Blade::render('<tk:time :value="now()->addSeconds(90)" elapsed />');

    $this->assertStringContainsString('data-tallkit-time-elapsed="-90"', $html);
    $this->assertMatchesRegularExpression('/<time[^>]*>00:00:00<\/time>/', $html);
    $this->assertStringNotContainsString('tabular-nums', Blade::render('<tk:time :value="now()" />'));
});

test('copyable keeps its name with a markers only slot', function () {
    $html = Blade::render('<tk:copyable value="x">'.MARKERS.'</tk:copyable>');

    $this->assertStringContainsString('x-bind:aria-label', $html);
    $this->assertStringContainsString('aria-label="Copy"', $html);
});

test('fetchable falls back to the json view with a markers only slot', function () {
    $this->assertStringContainsString('<pre', Blade::render('<tk:fetchable url="/x">'.MARKERS.'</tk:fetchable>'));
});

test('list renders nothing with a markers only slot', function () {
    $this->assertStringNotContainsString('<ul', Blade::render('<tk:list>'.MARKERS.'</tk:list>'));
});

test('danger zone shows the default delete with a markers only slot', function () {
    $this->assertStringContainsString('Delete', Blade::render('<tk:danger-zone title="Remove">'.MARKERS.'</tk:danger-zone>'));
});

test('controls fall back to the label with a markers only slot', function () {
    foreach (['checkbox', 'radio', 'switch'] as $control) {
        $this->assertStringContainsString('Accept', Blade::render("<tk:{$control} label=\"Accept\">".MARKERS."</tk:{$control}>"), $control);
    }

    $this->assertStringContainsString('No records found', Blade::render('<tk:table.row.no-records>'.MARKERS.'</tk:table.row.no-records>'));
});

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

test('appearance puts the nonce on its style and script', function () {
    $html = Blade::render('<tk:appearance nonce="abc" />');

    $this->assertMatchesRegularExpression('/<style[^>]*nonce="abc"/', $html);
    $this->assertMatchesRegularExpression('/<script[^>]*nonce="abc"/', $html);
});

test('appearance opens in the configured initial appearance', function () {
    expect(Blade::render('<tk:appearance />'))
        ->toContain("var mode = 'system';")
        ->toContain("appearance.init('system')");

    config(['tallkit.appearance' => 'light']);

    expect(Blade::render('<tk:appearance />'))
        ->toContain("var mode = 'light';")
        ->toContain("appearance.init('light')");

    expect(Blade::render('<tk:appearance initial="dark" />'))->toContain("var mode = 'dark';");
    expect(Blade::render('<tk:appearance initial="sepia" />'))->toContain("var mode = 'system';");
    expect(Blade::render('<tk:html appearance:initial="dark">x</tk:html>'))
        ->toContain("var mode = 'dark';")
        ->not->toContain('appearance:initial');
});

test('page error content prefix reaches the content', function () {
    $html = Blade::render('<tk:page.error code="404" title="Lost" content:class="content-x" />');

    $this->assertStringContainsString('content-x', $html);
    $this->assertStringNotContainsString('content:class', $html);
});

test('list size reaches the item texts', function () {
    $html = Blade::render('<tk:list size="sm" :items="[\'a\']" />');

    $this->assertStringNotContainsString(' size="sm"', $html);
    $this->assertStringContainsString('text-xs', $html);
    $this->assertStringNotContainsString(' size="sm"', Blade::render('<tk:content size="sm" title="T" :description="[\'a\']" />'));
});

test('status is a div without href and a link with it', function () {
    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-status/', Blade::render('<tk:status title="T" />'));
    $this->assertMatchesRegularExpression('/^\s*<a[^>]*href="\/orders"/', Blade::render('<tk:status title="T" href="/orders" />'));
});

test('highlightjs code gets the theme class', function () {
    $html = Blade::render('<tk:highlightjs class="rounded" code="x" />');

    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\bhljs\\b[^"]*"/', $html);
    $this->assertMatchesRegularExpression('/<code[^>]*class="[^"]*\\brounded\\b/', $html);
});

test('empty shows the default title and icon, without a border', function () {
    $html = Blade::render('<tk:empty />');

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-empty/', $html);
    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*No records found/', $html);
    $this->assertMatchesRegularExpression('/<p[^>]*class="[^"]*text-base[^"]*"[^>]*data-tallkit-heading/', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-empty[^>]*class="[^"]*border-dashed/', Blade::render('<tk:empty border="dashed" />'));
    $this->assertStringContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/<svg[^>]*aria-hidden="true"/', $html);
});

test('empty takes its texts, actions and no border or icon', function () {
    $html = Blade::render('<tk:empty :icon="false" title="None" description="Try again"><x-slot:actions><tk:button>New</tk:button></x-slot:actions></tk:empty>');

    $this->assertStringNotContainsString('border-dashed', $html);
    $this->assertStringNotContainsString('<svg', $html);
    $this->assertStringNotContainsString('No records found', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-heading[^>]*>\s*None\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-text[^>]*>\s*Try again\s*</', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-button="data-tallkit-button"[^>]*>\s*New\s*</', $html);
});

test('empty puts no size attribute on an icon given as a slot', function () {
    $html = Blade::render('<tk:empty><x-slot:icon><span>I</span></x-slot:icon></tk:empty>');

    $this->assertMatchesRegularExpression('/<div aria-hidden="true"[^>]*>\s*<span>I<\/span>/', $html);
    $this->assertStringNotContainsString(' size="', $html);
});

test('data list renders label and value pairs from items', function () {
    $html = Blade::render('<tk:data-list columns="2" :items="[\'Name\' => \'Ana <b>\', \'Age\' => 0, \'Phone\' => null, \'Tax id\' => [\'value\' => \'123\', \'icon\' => \'mdi:check\'], \'Tags\' => [\'a\', \'b\']]" />');

    $this->assertMatchesRegularExpression('/^\s*<dl[^>]*data-tallkit-data-list[^>]*class="[^"]*sm:grid-cols-2/', $html);
    $this->assertMatchesRegularExpression('/<dt[^>]*>\s*Name\s*<\/dt>\s*<dd[^>]*>\s*Ana &lt;b&gt;\s*<\/dd>/', $html);
    $this->assertMatchesRegularExpression('/<dd[^>]*>\s*0\s*<\/dd>/', $html);
    $this->assertMatchesRegularExpression('/<span aria-hidden="true">—<\/span>\s*<span class="sr-only">Not provided<\/span>/', $html);
    $this->assertMatchesRegularExpression('/<dt[^>]*data-tallkit-text-has-icon[^>]*>\s*<svg/', $html);
    $this->assertMatchesRegularExpression('/<dd[^>]*>\s*a, b\s*<\/dd>/', $html);
});

test('data list hides empty values with placeholder false and takes hand written items', function () {
    $html = Blade::render('<tk:data-list inline :placeholder="false" :items="[\'Hidden\' => null]"><tk:data-list.item label="Status">Active</tk:data-list.item></tk:data-list>');

    $this->assertStringNotContainsString('Hidden', $html);
    $this->assertMatchesRegularExpression('/<dt[^>]*>\s*Status\s*<\/dt>\s*<dd[^>]*class="[^"]*text-end[^"]*"[^>]*>\s*Active\s*<\/dd>/', $html);
});

test('data list without items shows the empty state', function () {
    $this->assertStringContainsString('No records found', Blade::render('<tk:data-list :items="[]" />'));
    $this->assertStringContainsString('No data', Blade::render('<tk:data-list :items="[]" empty="No data" />'));
    $this->assertSame('', trim(Blade::render('<tk:data-list :items="[]" :empty="false" />')));
    $this->assertStringContainsString('<p>custom</p>', Blade::render('<tk:data-list><x-slot:empty><p>custom</p></x-slot:empty></tk:data-list>'));
});

test('timeline renders items from data and by hand', function () {
    $html = Blade::render('<tk:timeline :items="[[\'title\' => \'Created <b>\', \'time\' => \'2020-01-01\', \'icon\' => \'mdi:check\', \'color\' => \'green\'], \'Plain\']"><tk:timeline.item title="Manual" description="Details">Body</tk:timeline.item></tk:timeline>');

    $this->assertMatchesRegularExpression('/^\s*<ol[^>]*data-tallkit-timeline/', $html);
    $this->assertSame(3, substr_count($html, '<li '));
    $this->assertStringContainsString('Created &lt;b&gt;', $html);
    $this->assertMatchesRegularExpression('/<time\s+datetime="2020-01-01/', $html);
    $this->assertStringContainsString('tallkit-color-green', $html);
    $this->assertStringContainsString('Body', $html);
    $this->assertSame('', trim(Blade::render('<tk:timeline :items="[]" />')));
});

test('timeline item shows an icon given as a slot', function () {
    $html = Blade::render("<tk:timeline.item title=\"T\">\n<x-slot:icon><span>X</span></x-slot:icon>\n</tk:timeline.item>");

    $this->assertMatchesRegularExpression('/rounded-full[^>]*>\s*<span>X<\/span>/', $html);
});

test('timeline card variant puts each item in a bordered box, with the line down to its marker', function () {
    $html = Blade::render('<tk:timeline variant="card" size="lg" :items="[\'A\']"><tk:timeline.item title="B" /></tk:timeline>');

    $this->assertSame(2, preg_match_all('/<div class="min-w-0 flex-1 mb-6 border[^"]*\[:where\(&amp;\)\]:p-4"/', $html));
    $this->assertSame(2, substr_count($html, '[:where(&amp;)]:h-4 w-px shrink-0'));
    $this->assertStringNotContainsString('variant', $html);

    $plain = Blade::render('<tk:timeline variant="other" :items="[\'A\']" />');

    $this->assertStringContainsString('min-w-0 flex-1 pb-6', $plain);
    $this->assertStringNotContainsString('w-px shrink-0', $plain);
});

test('timeline with max hides the items past it and adds a button for the rest', function () {
    $html = Blade::render('<tk:timeline max="2" :items="[\'B\', \'C\', \'D\']" class="list-x" more:class="more-x"><tk:timeline.item title="A" /></tk:timeline>');

    $this->assertMatchesRegularExpression('/^\s*<div\s+x-data="timeline\(JSON.parse\(\'\{\\\\u0022max\\\\u0022:2\}\'\)\)"\s+class="[^"]*nth-child\(n\+3\)[^"]*"\s+wire:ignore.self/', $html);
    $this->assertMatchesRegularExpression('/<ol[^>]*x-ref="list"/', $html);
    $this->assertMatchesRegularExpression('/<ol[^>]*class="list-x"/', $html);
    $this->assertSame(2, preg_match_all('/<li[^>]*\shidden(="hidden")?[\s>]/', $html));
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*more-x"[^>]*>.*Show 2 more/s', $html);

    // Under max, the wrapper and the button are still there, so an update that adds items keeps the state.
    $fits = Blade::render('<tk:timeline max="3" :items="[\'A\', \'B\']" />');
    $this->assertMatchesRegularExpression('/^\s*<div\s+x-data="timeline/', $fits);
    $this->assertMatchesRegularExpression('/<button[^>]*style="display: none;"[^>]*x-show="hidden > 0"/', $fits);
    $this->assertSame(0, preg_match_all('/<li[^>]*\shidden[\s>=]/', $fits));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:timeline :items="[\'A\']" />'));
});

test('timeline with max hides the hand-written items past it with CSS until Alpine starts', function () {
    $html = Blade::render('<tk:timeline max="2"><tk:timeline.item title="A" /><tk:timeline.item title="B" /><tk:timeline.item title="C" /></tk:timeline>');

    $this->assertMatchesRegularExpression('/<div\s+x-data="timeline[^"]*"\s+class="\[&amp;:not\(\[data-tallkit-timeline-ready\]\)&gt;ol&gt;li:nth-child\(n\+3\)\]:hidden"/', $html);
    $this->assertStringContainsString('Show 1 more', $html);

    // Past 10 there is no class: Alpine hides them when it starts.
    $this->assertStringNotContainsString('timeline-ready', Blade::render('<tk:timeline max="11" :items="[\'A\']" />'));
});

test('timeline item puts the author, the meta and the title on one line and an avatar as the marker', function () {
    $html = Blade::render('<tk:timeline.item author="Ana & Bia" meta="team" title="commented" avatar="https://example.com/a.png" author:class="who" />');

    $this->assertMatchesRegularExpression('/<span class="font-semibold[^"]*who">Ana &amp; Bia<\/span>\s*· team\s*commented/', $html);
    $this->assertMatchesRegularExpression('/<img[^>]*src="https:\/\/example.com\/a.png"/', $html);
    $this->assertStringNotContainsString('Ana &amp;amp;', $html);
    $this->assertStringNotContainsString('author:class', $html);
});

test('flag shows a country flag icon, or an image', function () {
    $this->assertSame('', trim(Blade::render('<tk:flag country="xyz" />')));
    $this->assertMatchesRegularExpression('/<img[^>]*src="\/x.png"[^>]*alt="X"/', Blade::render('<tk:flag src="/x.png" alt="X" />'));
});

test('items render as rows, grouped on one surface', function () {
    $html = Blade::render('<tk:item.group><tk:item title="Email" description="a@b.c"><x-slot:actions><tk:button>Edit</tk:button></x-slot:actions></tk:item><tk:item title="Password" /></tk:item.group>');

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-item-group[^>]*class="[^"]*divide-y/', $html);
    $this->assertSame(2, substr_count($html, 'data-tallkit-item="data-tallkit-item"'));
    $this->assertStringContainsString('Edit', $html);
});

test('a linked item stretches its title link over the row and keeps its actions above it', function () {
    $html = Blade::render('<tk:item.group><tk:item href="/tasks/1" title="Fix <b>" description="Due" title:class="custom" actions:class="end"><x-slot:actions><tk:badge>2h</tk:badge></x-slot:actions></tk:item></tk:item.group>');

    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*relative min-h-11[^"]*hover:bg-zinc-50[^"]*"[^>]*data-tallkit-item/', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*class="[^"]*after:absolute after:inset-0[^"]*custom"[^>]*wire:navigate[^>]*href="\/tasks\/1"[^>]*data-tallkit-item-link/', $html);
    $this->assertStringContainsString('Fix &lt;b&gt;', $html);
    $this->assertStringNotContainsString('Fix &amp;lt;', $html);
    $this->assertMatchesRegularExpression('/<div class="[^"]*:z-10 end">/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*href=/', $html);
});

test('a read state of false marks the item unread, with a dot and the word for screen readers, after its actions', function () {
    $html = Blade::render('<tk:item href="/n/1" title="New request" title:class="custom" bullet:class="extra" :read="false"><x-slot:actions><tk:badge>2h</tk:badge></x-slot:actions></tk:item>');

    $this->assertMatchesRegularExpression('/2h.*<span\s+class="block shrink-0 rounded-full bg-accent[^"]*extra"\s+aria-hidden="true"\s*><\/span>\s*<span\s+id="(tallkit-item-state-\d+)"\s+class="sr-only"\s*>\(unread\)<\/span>/s', $html);
    $this->assertStringContainsString('data-tallkit-item-unread', $html);
    $this->assertStringNotContainsString('bullet:', $html);
    $this->assertStringNotContainsString('font-normal', $html);
});

test('an item without a read state (left out or null), or read, has no dot', function () {
    $none = Blade::render('<tk:item title="New request" />');
    $null = Blade::render('<tk:item title="New request" :read="null" />');
    $read = Blade::render('<tk:item title="New request" read />');
    $readAt = Blade::render('<tk:item title="New request" :read="now()->subHours(2)" />');
    $unparsable = Blade::render('<tk:item title="New request" read="yes" />');

    $this->assertStringNotContainsString('sr-only', $none);
    $this->assertStringNotContainsString('font-normal', $none);
    $this->assertSame($none, $null);
    $this->assertStringNotContainsString('bg-accent', $read);
    $this->assertStringContainsString('font-normal', $read);
    $this->assertStringNotContainsString('sr-only', $read);
    $this->assertMatchesRegularExpression('/<span\s+class="sr-only"\s*>\(read 2 hours ago\)<\/span>/', $readAt);
    $this->assertStringNotContainsString('sr-only', $unparsable);
    $this->assertStringNotContainsString('aria-describedby', $readAt);
});

test('a linked row, or a row with an action, points its title at the read state, which screen readers then read with it', function () {
    $linked = Blade::render('<tk:item href="/n/1" title="New request" title:aria-describedby="hint" :read="false" />');
    $acting = Blade::render('<tk:item wire:click="open(1)" title="New request" :read="now()->subHours(2)" />');

    preg_match('/<span\s+id="([^"]+)"\s+class="sr-only"\s*>\(unread\)/', $linked, $unread);
    $this->assertMatchesRegularExpression('/<a[^>]*aria-describedby="hint '.$unread[1].'"/', $linked);

    preg_match('/<span\s+id="([^"]+)"\s+class="sr-only"\s*>\(read 2 hours ago\)/', $acting, $read);
    $this->assertMatchesRegularExpression('/<button[^>]*wire:click="open\(1\)"[^>]*aria-describedby="'.$read[1].'"/', $acting);
    $this->assertNotSame($unread[1], $read[1]);
});

test('a read state given as a number marks the row read, without taking it for a timestamp', function () {
    $html = Blade::render('<tk:item title="New request" :read="1700000000" />');

    $this->assertStringContainsString('font-normal', $html);
    $this->assertStringNotContainsString('sr-only', $html);
    $this->assertStringNotContainsString('2023', $html);
});

test('read-action puts a mark as read button in place of the dot of an unread item', function () {
    $html = Blade::render('<tk:item href="/n/1" title="New request" :read="false" read-action="markAsRead(1)" read:class="extra" />');
    $read = Blade::render('<tk:item href="/n/1" title="New request" read read-action="markAsRead(1)" />');

    $this->assertStringContainsString('group/item', $html);
    $this->assertStringContainsString('wire:click="markAsRead(1)"', $html);
    $this->assertStringContainsString('group-hover/item:hidden', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*extra/', $html);
    $this->assertStringNotContainsString('read:class', $html);
    $this->assertStringNotContainsString('markAsRead', $read);
});

test('the mark as read button stops its click, so the action left on a row without a title does not run too', function () {
    $html = Blade::render('<tk:item wire:click="open(1)" :read="false" read-action="markAsRead(1)" />');

    $this->assertMatchesRegularExpression('/<div class="[^"]*group\/item[^"]*"[^>]*wire:click="open\(1\)"/', $html);
    $this->assertMatchesRegularExpression('/wire:click="markAsRead\(1\)"[^\n]*x-on:click.stop=""/', $html);
});

test('an item without a link has no link state, and an external link skips wire:navigate', function () {
    $plain = Blade::render('<tk:item title="Email" />');
    $external = Blade::render('<tk:item href="https://example.com" target="_blank" title="Docs" />');

    $this->assertStringNotContainsString('min-h-11', $plain);
    $this->assertStringNotContainsString('<a', $plain);
    $this->assertMatchesRegularExpression('/<a[^>]*target="_blank"[^>]*href="https:\/\/example.com"/', $external);
    $this->assertStringNotContainsString('wire:navigate', $external);
});

test('a linked item sends current and confirm to its title link', function () {
    $current = Blade::render('<tk:item href="/tasks" current title="Tasks" />');
    $confirm = Blade::render('<tk:item href="/tasks/1" confirm="Leave?" title="Fix" />');

    $this->assertMatchesRegularExpression('/<a[^>]*aria-current="page"/', $current);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*aria-current=/', $current);
    $this->assertMatchesRegularExpression('/<a[^>]*x-on:click\.prevent="\$tallkit\.confirm/', $confirm);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*confirm=/', $confirm);
});

test('an item with an action stretches its title button over the row and keeps its actions above it', function () {
    $html = Blade::render('<tk:item.group><tk:item wire:click.prevent="markRead(1)" title="Fix <b>" title:class="custom"><x-slot:actions><tk:button wire:click="remove">Remove</tk:button></x-slot:actions></tk:item></tk:item.group>');
    $action = Blade::render('<tk:item action="open(1)" title="Open" />');

    $this->assertMatchesRegularExpression('/relative min-h-11[^"]*hover:bg-zinc-50[^"]*" data-tallkit-item="data-tallkit-item">/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*cursor-pointer[^"]*after:absolute after:inset-0[^"]*custom"[^>]*type="button"[^>]*wire:click\.prevent="markRead\(1\)"[^>]*data-tallkit-item-link/', $html);
    $this->assertStringContainsString('Fix &lt;b&gt;', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*wire:click/', $html);
    $this->assertMatchesRegularExpression('/:z-10">\s*<button[^"]*"[^"]*"[^>]*wire:click="remove"/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*wire:click="open\(1\)"[^>]*data-tallkit-item-link/', $action);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*action=/', $action);
});

test('an item with an action sends confirm to its title button, and without a title keeps the action on the row', function () {
    $confirm = Blade::render('<tk:item wire:click="remove(1)" confirm="Remove?" title="Fix" />');
    $untitled = Blade::render('<tk:item wire:click="open" description="No title" />');

    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="\$tallkit\.confirm\([^"]*\$wire\.remove\(1\)/', $confirm);
    $this->assertStringNotContainsString('wire:click', $confirm);
    $this->assertMatchesRegularExpression('/" data-tallkit-item="data-tallkit-item" wire:click="open">/', $untitled);
    $this->assertStringNotContainsString('min-h-11', $untitled);
    $this->assertStringNotContainsString('<button', $untitled);
});

test('an empty item group renders an empty state', function () {
    $this->assertStringContainsString('No records found', Blade::render('<tk:item.group />'));
    $this->assertStringContainsString('No tasks', Blade::render('<tk:item.group empty="No tasks" />'));
    $this->assertStringContainsString('<p>Nothing</p>', Blade::render('<tk:item.group><x-slot:empty><p>Nothing</p></x-slot:empty></tk:item.group>'));
    $this->assertSame('', trim(Blade::render('<tk:item.group :empty="false" />')));
});

test('kanban columns sort their cards in one group and name them', function () {
    $html = Blade::render('<tk:kanban><tk:kanban.column key="todo" heading="To do" :count="2"><tk:kanban.card key="1">A</tk:kanban.card><tk:kanban.card key="2" as="button">B</tk:kanban.card></tk:kanban.column></tk:kanban>');

    $this->assertStringContainsString('x-data="kanban(', $html);
    $this->assertStringContainsString('x-sort="typeof moved === &#039;undefined&#039; || moved($item, $position, ', $html);
    $this->assertStringContainsString('x-sort:config="typeof group === &#039;undefined&#039; ? {} : { group }"', $html);
    $this->assertStringNotContainsString('x-sort:group', $html);
    $this->assertStringContainsString("x-sort:item=\"'1'\"", $html);
    $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*data-tallkit-kanban-card|<button[^>]*data-tallkit-kanban-card[^>]*type="button"/', $html);
    $this->assertMatchesRegularExpression('/<h3[^>]*>\s*To do\s*<\/h3>/', $html);
});

test('a collapsible sidebar passes the option to its script, and the collapse button targets it', function () {
    $html = Blade::render('<tk:sidebar collapsible><tk:sidebar.collapse /></tk:sidebar>');

    $this->assertStringContainsString('\u0022collapsible\u0022:true', $html);
    $this->assertStringContainsString('aria-controls="tallkit-sidebar-main"', $html);
    $this->assertStringContainsString('data-tallkit-sidebar-collapse', $html);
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

test('html passes consent attributes to the consent tag and not the body', function () {
    config(['services.google.gtag' => 'G-XXXX']);

    $html = Blade::render('<tk:html consent:region="FR" />');

    $this->assertStringContainsString("region: JSON.parse('[\\u0022FR\\u0022]')", $html);
    $this->assertDoesNotMatchRegularExpression('/<body[^>]*region/', $html);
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
    $this->assertMatchesRegularExpression('/<article[^>]*class="[^"]*border border-zinc-200 bg-white/', $card);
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
    $this->assertMatchesRegularExpression('/<article[^>]*class="[^"]*border border-zinc-200 bg-white/', $html);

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
