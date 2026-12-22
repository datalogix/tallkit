<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('steps written by hand come after the items', function () {
    $html = Blade::render('<tk:stepper current="2" :items="[[\'label\' => \'A\'], [\'label\' => \'B\'], [\'label\' => \'C\']]"><tk:stepper.step label="D" /></tk:stepper>');

    preg_match_all('/data-status="([a-z]+)"/', $html, $statuses);

    $this->assertSame(['completed', 'active', 'pending', 'pending'], $statuses[1]);
});

test('total counts the steps written by hand', function () {
    $html = Blade::render('<tk:stepper current="1" :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]"><tk:stepper.step label="C" /></tk:stepper>');

    preg_match_all('/Step \d+ of (\d+):/', $html, $totals);

    $this->assertSame(['3', '3'], $totals[1]);
    $this->assertSame([], app('tallkit')->state('component-state')->getArrayCopy());
});

test('each step is a list item and a link keeps its role', function () {
    $html = tags(Blade::render('<tk:stepper current="1"><tk:stepper.step label="A" href="/a" />Oct 12</tk:stepper>'));

    $this->assertMatchesRegularExpression('/<div role="listitem"\s*>/', $html);
    $this->assertMatchesRegularExpression('/<a(?![^>]*role=)[^>]*href="\/a"/', $html);
});

test('step state is text for screen readers and translated', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:stepper current="2" :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]" />');

    $this->assertStringContainsString('Etapa 1 de 2:', $html);
    $this->assertStringContainsString('(concluída)', $html);
    $this->assertStringContainsString('(atual)', $html);
    $this->assertStringNotContainsString('aria-label="Etapa', $html);
});

test('pending step by hand keeps its bullet', function () {
    $html = Blade::render('<tk:stepper current="1"><tk:stepper.step label="A" /><tk:stepper.step label="B" /></tk:stepper>');

    $this->assertStringContainsString('invisible', $html);
});

test('credit card form nests its fields and points the card at them', function () {
    $html = Blade::render('<tk:credit-card.form name="payment" required />');

    $this->assertStringContainsString('id="tallkit-credit-card-form-payment"', $html);
    $this->assertStringContainsString('\\u0022for\\u0022:\\u0022tallkit-credit-card-form-payment\\u0022', $html);

    foreach (['number' => 'cc-number', 'holder_name' => 'cc-name', 'cvv' => 'cc-csc'] as $key => $token) {
        $this->assertMatchesRegularExpression('/<input[^>]*name="payment\['.$key.'\]"[^>]*autocomplete="'.$token.'"[^>]*required/', $html);
    }

    foreach (['expiration_month' => 'cc-exp-month', 'expiration_year' => 'cc-exp-year'] as $key => $token) {
        $this->assertMatchesRegularExpression('/<select[^>]*name="payment\['.$key.'\]"[^>]*autocomplete="'.$token.'"[^>]*required/', $html);
    }

    $this->assertStringContainsString('value="12"', $html);
    $this->assertStringContainsString('value="'.now()->year.'"', $html);
    $this->assertStringContainsString('value="'.(now()->year + 10).'"', $html);
    $this->assertStringNotContainsString('value="'.(now()->year + 11).'"', $html);
});

test('credit card fields take the expiration as one masked input', function () {
    $html = Blade::render('<tk:credit-card.fields expiration="input" expiration:placeholder="MM / YY" />');

    $this->assertMatchesRegularExpression('/<input[^>]*name="expiration"[^>]*placeholder="MM \/ YY"[^>]*x-mask="99\/99"|<input[^>]*name="expiration"[^>]*x-mask="99\/99"/', $html);
    $this->assertStringNotContainsString('cc-exp-month', $html);
    $this->assertStringContainsString('grid-cols-2', $html);
});

test('credit card form hides the card and forwards prefixed attributes', function () {
    $html = Blade::render('<tk:credit-card.form :preview="false" number:wire:model="form.card" holder:field:class="xx-holder" cvv:placeholder="CVC" />');

    $this->assertStringNotContainsString('creditCard(', $html);
    $this->assertMatchesRegularExpression('/name="number"[^>]*wire:model="form.card"/', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*col-span-full[^"]*xx-holder/', $html);
    $this->assertMatchesRegularExpression('/placeholder="CVC"[^>]*autocomplete="cc-csc"|autocomplete="cc-csc"[^>]*placeholder="CVC"/', $html);
});

test('credit card form sends preview attributes to the card', function () {
    $html = Blade::render('<tk:credit-card.form id="pay" preview:class="xx-card" />');

    $this->assertMatchesRegularExpression('/x-data="creditCard[^>]*class="[^"]*xx-card/s', $html);
    $this->assertStringContainsString('\\u0022for\\u0022:\\u0022pay\\u0022', $html);
});

test('address field classes add to the grid ones', function () {
    $html = Blade::render('<tk:address.form zipcode:field:class="mt-2" city:field:class="xx-city" />');

    $this->assertMatchesRegularExpression('/class="[^"]*col-span-2[^"]*mt-2/', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*has-\[\[inert\]\]:opacity-disabled[^"]*xx-city/', $html);
});

test('address form takes section slots and names itself', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:address.form>
            <x-slot:title>Billing</x-slot:title>
            <x-slot:actions><button>Copy</button></x-slot:actions>
        </tk:address.form>
        BLADE);

    $this->assertStringContainsString('Billing', $html);
    $this->assertStringContainsString('<button>Copy</button>', $html);
    preg_match('/aria-labelledby="([^"]+)"/', $html, $match);
    $this->assertStringContainsString('id="'.$match[1].'"', $html);

    $this->assertStringNotContainsString('aria-labelledby', Blade::render('<tk:address.form aria-label="Home" :lookup="false" />'));
});

test('address form with a name wires its errors', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['billing.zipcode' => ['Required']])));

    $html = tags(Blade::render('<tk:address.form name="billing" />'));

    $this->assertMatchesRegularExpression('/<input(?=[^>]*name="billing\[zipcode\]")(?=[^>]*aria-invalid="true")/', $html);
});

test('hidden errors are not announced', function () {
    $this->assertStringContainsString('! $el.hidden && $tk.announce', Blade::render('<tk:error message="x" hidden />'));
});

test('section content zero is rendered', function () {
    $this->assertMatchesRegularExpression('/>\s*0\s*</', Blade::render('<tk:section title="T" content="0" />'));
});

test('divided card draws lines between the body rows in place of the gap', function () {
    $content = fn (string $html) => preg_match('/<div[^>]*data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = $content(Blade::render('<tk:card title="T" divided><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('divide-y', $html);
    $this->assertStringNotContainsString('space-y', $html);

    $html = $content(Blade::render('<tk:card title="T"><div>A</div><div>B</div></tk:card>'));

    $this->assertStringContainsString('space-y-6', $html);
    $this->assertStringNotContainsString('divide-y', $html);
});

test('a space class of the app replaces the spacing of the card and section body', function () {
    $content = fn (string $html) => preg_match('/<div[^>]*data-tallkit-section-content[^>]*class="([^"]*)"/', $html, $m) ? $m[1] : '';
    $section = fn (string $html) => preg_match('/<section[^>]*?class="([^"]*)"/', $html, $m) ? $m[1] : '';

    foreach (['card', 'section'] as $tag) {
        $classes = explode(' ', $content(Blade::render("<tk:{$tag} title=\"T\"><div>A</div><div>B</div></tk:{$tag}>")));

        $this->assertContains('space-y-6', $classes);
        $this->assertEmpty(preg_grep('/where/', $classes));

        $classes = explode(' ', $content(Blade::render("<tk:{$tag} title=\"T\" content:class=\"space-y-2\"><div>A</div><div>B</div></tk:{$tag}>")));

        $this->assertContains('space-y-2', $classes);
        $this->assertCount(1, preg_grep('/space-y/', $classes));
    }

    $classes = explode(' ', $section(Blade::render('<tk:section title="T" class="space-y-2"><div>A</div></tk:section>')));

    $this->assertContains('space-y-2', $classes);
    $this->assertCount(1, preg_grep('/space-y/', $classes));
});

test('flush card pads only its header and marks its body for an edge to edge item group', function () {
    $section = fn (string $html) => preg_match('/<section[^>]*?class="([^"]*)"/', $html, $m) ? $m[1] : '';
    $content = fn (string $html) => preg_match('/<div data-tallkit-section-content[^>]*>/', $html, $m) ? $m[0] : '';

    $html = Blade::render('<tk:card title="T" flush size="lg" section:header:class="head-x" section:content:class="body-x"><tk:item.group><tk:item href="/a" title="A" /></tk:item.group></tk:card>');

    $this->assertStringNotContainsString('[:where(&)]:p-', $section($html));
    $this->assertStringContainsString('[--tallkit-card-padding:calc(var(--spacing)*5)]', $section($html));
    $this->assertMatchesRegularExpression('/class="[^"]*px-\(--tallkit-card-padding\) pt-\(--tallkit-card-padding\) head-x"/', $html);
    $this->assertStringContainsString('data-tallkit-card-flush', $content($html));
    $this->assertStringContainsString('body-x', $content($html));
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:border-0', $html);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)', $html);

    foreach (['xs' => '3', 'sm' => '3.5', 'md' => '4', 'xl' => '6', '2xl' => '7', '3xl' => '8'] as $size => $value) {
        $this->assertStringContainsString("[--tallkit-card-padding:calc(var(--spacing)*{$value})]", Blade::render('<tk:card flush :$size>B</tk:card>', ['size' => $size]));
    }

    $plain = Blade::render('<tk:card title="T">B</tk:card>');

    $this->assertStringContainsString('[:where(&)]:p-4', $section($plain));
    $this->assertStringNotContainsString('tallkit-card-padding', $plain);
    $this->assertStringNotContainsString('data-tallkit-card-flush', $plain);
});

test('stepper line prefix reaches the steps of items', function () {
    $html = Blade::render('<tk:stepper :items="[[\'label\' => \'A\'], [\'label\' => \'B\']]" line:class="line-x" />');

    $this->assertSame(2, substr_count($html, 'line-x'));
    $this->assertStringNotContainsString('line:class', $html);
});

test('compact stepper shows one line with the position and the current label in place of the steps', function () {
    $items = [['label' => 'Cart'], ['label' => 'Shipping'], ['label' => 'Payment']];
    $md = Blade::render('<tk:stepper :$items current="2" compact="md" class="row-x" compact:class="text-x" />', compact('items'));

    $this->assertMatchesRegularExpression('/<[^>]*data-tallkit-stepper-compact[^>]*>/', $md);
    $this->assertMatchesRegularExpression('/class="[^"]*font-medium md:hidden text-x"[^>]*data-tallkit-stepper-compact|data-tallkit-stepper-compact[^>]*class="[^"]*font-medium md:hidden text-x"/', $md);
    $this->assertMatchesRegularExpression('/Step 2 of 3\s*·\s*Shipping/', $md);
    $this->assertMatchesRegularExpression('/<div\s+class="[^"]*\bmax-md:hidden row-x"[^>]*role="list"/', $md);
    $this->assertStringNotContainsString('compact:class', $md);

    $always = Blade::render('<tk:stepper :$items current="9" compact />', compact('items'));
    $this->assertMatchesRegularExpression('/Step 3 of 3\s*·\s*Payment\s*\(completed\)/', $always);
    $this->assertMatchesRegularExpression('/<div\s+class="[^"]* hidden"[^>]*role="list"/', $always);

    $this->assertMatchesRegularExpression('/Step 1 of 3\s*·\s*Cart/', Blade::render('<tk:stepper :$items compact />', compact('items')));
    $this->assertStringNotContainsString('data-tallkit-stepper-compact', Blade::render('<tk:stepper :$items current="2" />', compact('items')));
});

test('compact stepper follows the status of the steps written by hand and names them', function () {
    $compact = fn (string $template, array $data = []) => preg_match_all('/data-tallkit-stepper-compact[^>]*>\s*(.*?)\s*</s', Blade::render($template, $data), $matches) ? $matches[1] : [];

    $this->assertSame(['Step 3 of 3 · Documents'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="pending" /><tk:stepper.step label="Documents" status="active" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2 · Address'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="pending" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2 · Address (completed)'], $compact('<tk:stepper compact><tk:stepper.step label="Identity" status="completed" /><tk:stepper.step label="Address" status="completed" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 3 · B'], $compact('<tk:stepper compact current="2"><tk:stepper.step label="A" /><tk:stepper.step label="B" /><tk:stepper.step label="C" /></tk:stepper>'));
    $this->assertSame(['Step 2 of 2'], $compact('<tk:stepper compact current="2"><tk:stepper.step label="A" /><tk:stepper.step><x-slot:label><b>B</b></x-slot:label></tk:stepper.step></tk:stepper>'));

    $items = [['label' => 'Cart'], ['label' => 'Shipping']];
    $this->assertSame(['Step 3 of 3 · Review'], $compact('<tk:stepper compact current="3" :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 3 of 3 · Review'], $compact('<tk:stepper compact :$items><tk:stepper.step label="Review" status="active" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 1 of 3 · Cart'], $compact('<tk:stepper compact :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 3 of 3 · Review (completed)'], $compact('<tk:stepper compact current="4" :$items><tk:stepper.step label="Review" /></tk:stepper>', compact('items')));
    $this->assertSame(['Step 1 of 2 · A', 'Step 1 of 1 · X'], $compact('<tk:stepper compact current="1"><tk:stepper.step label="A" /><tk:stepper.step label="B"><tk:stepper compact><tk:stepper.step label="X" status="active" /></tk:stepper></tk:stepper.step></tk:stepper>'));
    $this->assertSame(['Step 1 of 0'], $compact('<tk:stepper compact />'));
});

test('address formats its parts from data in an address element', function () {
    $html = tags(Blade::render('<tk:address :data="$data" number="20" />', ['data' => ['address' => 'Rua A', 'number' => '10', 'city' => 'Curitiba', 'state' => 'PR', 'zipcode' => '80000000']]));

    $this->assertMatchesRegularExpression('/<address[^>]*>\s*<svg.*<\/svg>\s*Rua A, 20\s*<br>\s*Curitiba - PR, 80000-000\s*<\/address>/', $html);
});

test('inline address joins the lines with a comma', function () {
    $html = tags(Blade::render('<tk:address address="Rua A" city="Curitiba" inline />'));

    $this->assertMatchesRegularExpression('/Rua A\s*,\s*Curitiba\s*<\/address>/', $html);
    $this->assertStringNotContainsString('<br>', $html);
});

test('address renders nothing when every part is empty', function () {
    $this->assertSame('', trim(Blade::render('<tk:address />')));
    $this->assertStringContainsString('Extra', Blade::render('<tk:address>Extra</tk:address>'));
});

test('heatmap draws each month as a table of days colored by their count, with a legend', function () {
    $html = Blade::render('<tk:heatmap :values="$values" color="emerald" cell:class="c-x" />', ['values' => ['2026-12-01' => 4, '2026-12-04' => 1, '2026-12-04 10:00' => 1]]);

    $this->assertMatchesRegularExpression('/^\s*<div[^>]*data-tallkit-heatmap[^>]*class="tallkit-color-emerald/', $html);
    $this->assertSame(1, substr_count($html, '<table'));
    $this->assertMatchesRegularExpression('/<caption[^>]*>\s*December 2026\s*<\/caption>/', $html);
    $this->assertSame(7, substr_count($html, 'scope="col"'));
    $this->assertSame(31, substr_count($html, 'c-x'));
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-\(--tallkit-fill\) text-\(--tallkit-on-fill\)[^"]*"[^>]*title="December 1, 2026: 4"/', $html);
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-\(--tallkit-fill\)\/50[^"]*"[^>]*title="December 4, 2026: 2"/', $html);
    $this->assertStringContainsString('<span class="sr-only">December 2, 2026: 0</span>', $html);
    $this->assertMatchesRegularExpression('/aria-hidden="true"\s*>\s*Less/', $html);
});

test('heatmap scales its levels by the peak of the days it shows, not of the values outside the range', function () {
    $html = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-31" :values="$values" />', ['values' => ['2026-11-30' => 100, '2026-12-01' => 2, '2026-12-02' => 1, '2027-01-01' => 50]]);

    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-accent text-accent-foreground[^"]*"[^>]*title="December 1, 2026: 2"/', $html);
    $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*bg-accent\/50[^"]*"[^>]*title="December 2, 2026: 1"/', $html);
    $this->assertStringNotContainsString('November 30', $html);
});

test('heatmap writes the date of each day in the app locale', function () {
    app()->setLocale('pt_BR');

    $html = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" :values="[\'2026-12-01\' => 1.5]" />');

    $this->assertStringContainsString('<span class="sr-only">1 de dezembro de 2026: 1,5</span>', $html);
    $this->assertStringContainsString('<span class="sr-only">2 de dezembro de 2026: 0</span>', $html);
});

test('heatmap with a range spans its months, uses the accent and leaves out the legend and the day numbers', function () {
    $html = Blade::render('<tk:heatmap start="2026-11-20" end="2026-12-03" :legend="false" :days="false" :values="[]" />');

    $this->assertSame(2, substr_count($html, '<table'));
    $this->assertStringNotContainsString('tallkit-color-', $html);
    $this->assertSame(14, substr_count($html, 'sr-only'));
    $this->assertStringContainsString('bg-zinc-100', $html);
    $this->assertStringNotContainsString('Less', $html);
    $this->assertStringNotContainsString('aria-hidden="true">20<', $html);
});

test('heatmap leaves out keys that are not dates, and a start or end that is not one', function () {
    $html = Blade::render('<tk:heatmap start="nope" :values="$values" />', ['values' => ['abc' => 3, 0 => 9, '2026-12-02' => 2]]);

    $this->assertSame(31, substr_count($html, 'title="December'));
    $this->assertStringContainsString('title="December 2, 2026: 2"', $html);
    $this->assertStringNotContainsString(': 9"', $html);
    // false counts as left out too, and a DateTimeInterface is read as is.
    $dated = Blade::render('<tk:heatmap :start="false" :end="$end" :values="$values" />', ['end' => new \DateTimeImmutable('2026-12-03 18:00'), 'values' => ['2026-12-02' => 2]]);
    $this->assertSame(3, substr_count($dated, 'title="December'));
});

test('heatmap leaves out the weeks of a month that hold no day of the range', function () {
    // December 2026 has six weeks from Monday (en): the 16th and the 22nd sit in the third and the fourth.
    $html = Blade::render('<tk:heatmap start="2026-12-16" end="2026-12-22" :values="[]" />');

    $this->assertSame(2, substr_count($html, '<tr>') - 1);
    $this->assertSame(7, substr_count($html, 'class="sr-only"'));
});

test('heatmap runs a range given the other way round from the earlier day', function () {
    $html = Blade::render('<tk:heatmap start="2026-12-05" end="2026-12-01" :values="[]" />');

    $this->assertSame(5, substr_count($html, 'class="sr-only"'));
    $this->assertStringContainsString('December 1, 2026: 0', $html);
    $this->assertStringContainsString('December 5, 2026: 0', $html);
});

test('heatmap legend gives each color the counts it stands for', function () {
    $whole = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-03" :values="$values" />', ['values' => ['2026-12-01' => 6, '2026-12-02' => 1]]);
    preg_match_all('/<span\s+class="size-3[^"]*"\s+title="([^"]+)"/', $whole, $titles);
    $this->assertSame(['0', '1', '2–3', '4', '5–6'], $titles[1]);

    // A peak of 2 in four levels: the first and the third hold no whole count.
    $sparse = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" :values="$values" />', ['values' => ['2026-12-01' => 2]]);
    preg_match_all('/<span\s+class="size-3[^"]*"(?:\s+title="([^"]+)")?/', $sparse, $titles);
    $this->assertSame(['0', '', '1', '', '2'], $titles[1]);

    $fractional = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :levels="2" :values="$values" />', ['values' => ['2026-12-01' => 1.5]]);
    $this->assertStringContainsString('title="0–0.8"', $fractional);
    $this->assertStringContainsString('title="0.8–1.5"', $fractional);

    $empty = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :values="[]" />');
    $this->assertSame(1, substr_count($empty, 'title="0"'));
});

test('heatmap days link with href, the date in place of :date, or call the action with the date', function () {
    $linked = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-02" href="/tasks?day=:date" day:class="x-day" :values="[]" />');
    $this->assertMatchesRegularExpression('/<a\s+class="[^"]*focus-visible:tallkit-focus-outline[^"]*x-day"\s+href="\/tasks\?day=2026-12-01"\s+data-tallkit-heatmap-date="2026-12-01"\s+wire:navigate\s*><span aria-hidden="true">1<\/span><span class="sr-only">December 1, 2026: 0<\/span><\/a>/', $linked);
    $this->assertStringNotContainsString('day:class', $linked);

    $this->assertStringNotContainsString('wire:navigate', Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" href="/d/:date" :navigate="false" :values="[]" />'));
    $this->assertStringNotContainsString('wire:navigate', Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" href="/d/:date" day:target="_blank" :values="[]" />'));

    $acting = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" action="openDay" :days="false" :values="[]" />');
    $this->assertMatchesRegularExpression('/<button\s+class="[^"]*cursor-pointer"\s+type="button"\s+wire:click="openDay\(\'2026-12-01\'\)"\s+data-tallkit-heatmap-date="2026-12-01"\s*>\s*<span class="sr-only">December 1, 2026: 0<\/span>\s*<\/button>/', $acting);

    $plain = Blade::render('<tk:heatmap start="2026-12-01" end="2026-12-01" :values="[]" />');
    $this->assertStringNotContainsString('</a>', $plain);
    $this->assertStringNotContainsString('<button', $plain);
});

test('heatmap variant weeks draws one grid, a column per week and a row per weekday, with the months over the columns', function () {
    // 2026-12-02 is a Wednesday; with en (weeks from Monday) the grid starts on Monday 2026-11-30.
    $html = Blade::render('<tk:heatmap variant="weeks" start="2026-12-02" end="2027-01-20" :values="$values" href="/d/:date" cell:class="c-x" />', ['values' => ['2026-12-02' => 4, '2027-01-20' => 1]]);

    $this->assertSame(1, substr_count($html, '<table'));
    $this->assertSame(7, substr_count($html, 'scope="row"'));
    $this->assertSame(50, substr_count($html, 'c-x'));
    $this->assertMatchesRegularExpression('/<caption class="sr-only">\s*December 2, 2026 – January 20, 2027\s*<\/caption>/', $html);
    // The week of 2026-11-30 heads December, and January starts with the week of 2027-01-04.
    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="5"\s*>\s*Dec\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="3"\s*>\s*Jan\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/<tr>\s*<th[^>]*scope="row"\s*>\s*<abbr\s+title="Monday"[^>]*>Mo<\/abbr>\s*<\/th>\s*<td class="[^"]*size-3\.5"><\/td>\s*<td[^>]*title="December 7, 2026: 0"/', $html);
    $this->assertStringContainsString('href="/d/2026-12-02"', $html);
    $this->assertStringNotContainsString('<span aria-hidden="true">2</span>', $html);
});

test('heatmap variant weeks leaves the name out of a month with one week', function () {
    $html = Blade::render('<tk:heatmap variant="weeks" start="2026-11-30" end="2026-12-20" :values="[]" />');

    $this->assertMatchesRegularExpression('/scope="colgroup"\s+colspan="1"\s*>\s*<\/th>/', $html);
    $this->assertMatchesRegularExpression('/colspan="2"\s*>\s*Dec\s*<\/th>/', $html);
});

test('heatmap takes any other variant for the calendar per month', function () {
    $html = Blade::render('<tk:heatmap variant="other" start="2026-12-01" end="2026-12-02" :values="[]" />');

    $this->assertStringContainsString('<caption class="mb-1', $html);
    $this->assertStringNotContainsString('scope="row"', $html);
});

test('hand-written steps take the size and vertical of their stepper, also from an outer one', function () {
    $inherited = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A" /><tk:stepper.step label="B" /></tk:stepper>');
    $written = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A" size="lg" vertical /><tk:stepper.step label="B" size="lg" vertical /></tk:stepper>');

    expect($inherited)->toBe($written);

    $nested = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A"><tk:stepper><tk:stepper.step label="X" /></tk:stepper></tk:stepper.step></tk:stepper>');
    $nestedWritten = Blade::render('<tk:stepper size="lg" vertical><tk:stepper.step label="A"><tk:stepper><tk:stepper.step label="X" size="lg" vertical /></tk:stepper></tk:stepper.step></tk:stepper>');

    expect($nested)->toBe($nestedWritten);
});
