<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('heading is aligned to the start unless a class or a centered view asks otherwise', function () {
    $html = Blade::render('<tk:heading level="2" label="Billing" />');

    $this->assertStringContainsString('[:where(&)]:justify-start', $html);
    $this->assertStringContainsString('[:where(&)]:text-start', $html);
    $this->assertStringNotContainsString('[:where(&)]:justify-center', $html);

    $this->assertStringContainsString('text-center', Blade::render('<tk:heading level="2" label="Billing" class="text-center" />'));

    foreach (['<tk:empty />', '<tk:status value="42" title="Sales" />'] as $tag) {
        $this->assertStringContainsString('[&_[data-tallkit-heading]]:text-center', Blade::render($tag));
        $this->assertStringContainsString('[&_[data-tallkit-heading]]:justify-center', Blade::render($tag));
    }

    $this->assertMatchesRegularExpression('/<h1[^>]*class="[^"]* text-center"/', Blade::render('<tk:page.error code="503" />'));
});

test('heading anchor gives the heading an id and a link to it', function () {
    $html = Blade::render('<tk:heading level="2" label="Billing & Payments" anchor />');

    $this->assertMatchesRegularExpression('/<h2[^>]*id="billing-payments"/', $html);
    $this->assertStringContainsString('scroll-mt-24', $html);
    $this->assertMatchesRegularExpression('/<a[^>]*href="#billing-payments"[^>]*aria-label="Link to this section: Billing &amp; Payments"[^>]*>#<\/a>/', $html);
    $this->assertStringContainsString('focus-visible:opacity-100', $html);
});

test('heading anchor takes its id from the slot, a string or the id attribute', function () {
    $slot = Blade::render('<tk:heading level="3" anchor anchor:class="anchor-x">Getting <b>started</b></tk:heading>');

    $this->assertStringContainsString('id="getting-started"', $slot);
    $this->assertStringContainsString('aria-label="Link to this section: Getting started"', $slot);
    $this->assertMatchesRegularExpression('/<a[^>]*class="[^"]*anchor-x/', $slot);
    $this->assertStringNotContainsString('anchor:class', $slot);

    $this->assertStringContainsString('href="#intro"', Blade::render('<tk:heading level="2" anchor="intro" label="Introduction" />'));

    $id = Blade::render('<tk:heading level="2" id="mine" anchor label="Introduction" class="scroll-mt-40" />');

    $this->assertSame(1, substr_count($id, 'id="mine"'));
    $this->assertStringContainsString('href="#mine"', $id);
    $this->assertStringContainsString('scroll-mt-40', $id);
});

test('heading anchor keeps a label that only looks like a tag as text', function () {
    $button = Blade::render('<tk:heading level="2" :$label anchor />', ['label' => 'The <x-button> component']);
    $list = Blade::render('<tk:heading level="2" :$label anchor />', ['label' => 'List<string> type']);

    $this->assertStringContainsString('id="the-x-button-component"', $button);
    $this->assertStringContainsString('aria-label="Link to this section: The &lt;x-button&gt; component"', $button);
    $this->assertStringContainsString('id="liststring-type"', $list);
    $this->assertStringContainsString('aria-label="Link to this section: List&lt;string&gt; type"', $list);
});

test('heading anchor is translated and absent without anchor or text', function () {
    app()->setLocale('pt_BR');

    $this->assertStringContainsString('Link para esta seção: Faturas', Blade::render('<tk:heading level="2" label="Faturas" anchor />'));
    $this->assertStringNotContainsString('<a', Blade::render('<tk:heading level="2" label="Faturas" />'));
    $this->assertStringNotContainsString('id=', Blade::render('<tk:heading level="2" label="Faturas" />'));
    $this->assertSame('', trim(Blade::render('<tk:heading anchor />')));
});

test('heading suffix flows with the text and does not break', function () {
    $html = Blade::render('<tk:heading level="1" label="Order & co" suffix="#42 & 1" suffix:class="xx-suffix" content:class="xx-content" />');

    $this->assertSame('<h1 data-tallkit-heading="data-tallkit-heading" ><span >Order &amp; co <span >#42 &amp; 1</span></span></h1> ', tags($html));
    $this->assertMatchesRegularExpression('/<span\s+class="(?![^"]*inline-flex)[^"]*\[:where\(&\)\]:block xx-content"/', $html);
    $this->assertMatchesRegularExpression('/<span\s+class="[^"]*\[:where\(&\)\]:whitespace-nowrap \[:where\(&\)\]:align-middle xx-suffix"/', $html);

    $this->assertSame('<h2 data-tallkit-heading="data-tallkit-heading" ><span >Orders <b>3</b> <span ><i>new</i></span></span></h2> ', tags(Blade::render('<tk:heading level="2">Orders <b>3</b><x-slot:suffix><i>new</i></x-slot:suffix></tk:heading>')));
    $this->assertStringContainsString('<h1 data-tallkit-heading="data-tallkit-heading" ><span >Order <span >#42</span></span></h1>', tags(Blade::render('<tk:page.header title="Order" title:suffix="#42" />')));
    $this->assertSame('<p data-tallkit-heading="data-tallkit-heading" ><span >only</span></p> ', tags(Blade::render('<tk:heading suffix="only" />')));
    $this->assertMatchesRegularExpression('/<span\s+class="(?![^"]*align-middle)[^"]*\[:where\(&\)\]:ms-auto[^"]*"\s*>\s*Ctrl/', Blade::render('<tk:button label="Save" suffix="Ctrl" />'));
});

test('the heading anchor keeps 4.5:1 once shown', function () {
    $html = Blade::render('<tk:heading anchor>Title</tk:heading>');

    $this->assertMatchesRegularExpression('/\[:where\(&\)\]:text-zinc-500\s.*dark:\[:where\(&\)\]:text-zinc-400/s', $html);
    $this->assertStringNotContainsString('[:where(&)]:text-zinc-400', preg_replace('/dark:\S+/', '', $html));
});

test('heading anchor link stays out of the heading name', function () {
    $html = Blade::render('<tk:heading level="2" label="Billing" anchor />');
    $slot = Blade::render('<tk:heading level="2" anchor>Getting <b>started</b></tk:heading>');
    $own = Blade::render('<tk:heading level="2" label="Billing" anchor aria-label="Money" />');

    $this->assertMatchesRegularExpression('/<h2[^>]*aria-labelledby="billing-text"/', $html);
    $this->assertMatchesRegularExpression('/<span\b(?:[^>"]|"[^"]*")*\bid="billing-text"(?:[^>"]|"[^"]*")*>Billing<\/span>/', $html);
    $this->assertMatchesRegularExpression('/<h2[^>]*aria-labelledby="getting-started-text"/', $slot);
    $this->assertMatchesRegularExpression('/id="getting-started-text"(?:[^>"]|"[^"]*")*>\s*Getting <b>started<\/b>\s*<\/span>/', $slot);
    $this->assertStringNotContainsString('aria-labelledby', $own);
    $this->assertStringNotContainsString('aria-labelledby', Blade::render('<tk:heading level="2" label="Billing" />'));
});
