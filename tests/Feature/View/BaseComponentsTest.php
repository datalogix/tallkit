<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\ViewException;
use Livewire\Component;
use Livewire\Livewire;

test('separator label can be a slot', function () {
    $html = Blade::render('<tk:separator><x-slot:label class="text-red-600"><b>or</b></x-slot:label></tk:separator>');

    $this->assertStringContainsString('<b>or</b>', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*text-red-600/', $html);
});

test('separator label is translated and htmlable', function () {
    app()->setLocale('pt_BR');
    app('translator')->addLines(['*.or' => 'ou'], 'pt_BR');

    $this->assertStringContainsString('ou', Blade::render('<tk:separator label="or" />'));
    $this->assertStringContainsString('<i>x</i>', Blade::render('<tk:separator :label="$l" />', ['l' => new HtmlString('<i>x</i>')]));
});

test('separator with a label puts attributes on the separator once', function () {
    $html = Blade::render('<tk:separator id="s1" class="my-4" label="or" />');

    $this->assertSame(1, substr_count($html, 'id="s1"'));
    $this->assertSame(2, substr_count($html, 'my-4'));
    $this->assertMatchesRegularExpression('/role="separator"[^>]*id="s1"|id="s1"[^>]*role="separator"/s', $html);
});

test('vertical separator with a label stacks', function () {
    $html = Blade::render('<tk:separator vertical label="or" />');

    $this->assertStringContainsString('aria-orientation="vertical"', $html);
    $this->assertStringContainsString('flex-col', $html);
    $this->assertSame(2, substr_count($html, 'w-px'));
    $this->assertStringNotContainsString('h-full', $html);
});

test('button with an empty badge stays square', function () {
    foreach (['false', "''", 'null'] as $badge) {
        $html = Blade::render('<tk:button icon="bell" :badge="'.$badge.'" tooltip="Alerts" />');

        $this->assertStringContainsString('w-10', $html, $badge);
    }

    $this->assertStringNotContainsString('w-10', Blade::render('<tk:button icon="bell" badge="3" tooltip="Alerts" />'));
});

test('button loading indicator is phrasing content', function () {
    $html = Blade::render('<tk:button type="submit">Save</tk:button>');

    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-button-loading-indicator/', $html);
    $this->assertDoesNotMatchRegularExpression('/<div[^>]*data-tallkit-button-loading-indicator/', $html);
});

test('external link gets rel', function () {
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link external href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="noopener noreferrer"', Blade::render('<tk:link target="_blank" href="https://example.com">X</tk:link>'));
    $this->assertStringContainsString('rel="me"', Blade::render('<tk:link external rel="me" href="https://example.com">X</tk:link>'));
    $this->assertStringNotContainsString('rel=', Blade::render('<tk:link href="/x">X</tk:link>'));
});

test('unsafe link href is dropped', function () {
    $html = Blade::render('<tk:link href="javascript:alert(1)">X</tk:link>');

    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringNotContainsString('<a', $html);
});

test('decorative and labelled icons', function () {
    $decorative = Blade::render('<tk:icon name="check" />');
    $labelled = Blade::render('<tk:icon name="check" tooltip="Done" />');

    $this->assertStringContainsString('aria-hidden="true"', $decorative);
    $this->assertStringNotContainsString('aria-hidden="true"', $labelled);
    $this->assertStringContainsString('role="img"', $labelled);
});

test('empty text kbd and heading render nothing', function () {
    foreach (['<tk:kbd />', '<tk:heading />', '<tk:text />'] as $tag) {
        $this->assertSame('', trim(Blade::render($tag)), $tag);
    }

    $this->assertStringContainsString('>K<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="K" />')));
});

test('html sets the direction from the locale', function () {
    app()->setLocale('ar');

    $this->assertStringContainsString('dir="rtl"', Blade::render('<tk:html>x</tk:html>'));
});

test('kbd shows a shortcut for both platforms and guesses one from the request', function () {
    $html = Blade::render('<tk:kbd shortcut="mod.shift.p" />');

    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-kbd-apple[^>]*class="hidden [^"]*"[^>]*>⇧⌘P<\/span\s*>/', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*data-tallkit-kbd-other[^>]*class="in-\[\[data-tallkit-platform=apple\]\]:hidden"[^>]*>Ctrl Shift P<\/span\s*>/', $html);

    request()->headers->set('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15');
    $mac = Blade::render('<tk:kbd shortcut="mod.k" />');

    $this->assertMatchesRegularExpression('/data-tallkit-kbd-apple[^>]*class="in-\[\[data-tallkit-platform=other\]\]:hidden"[^>]*>⌘K</', $mac);
    $this->assertMatchesRegularExpression('/data-tallkit-kbd-other[^>]*class="hidden [^"]*"[^>]*>Ctrl K</', $mac);
});

test('kbd shortcut names keys and keeps a single text when platforms agree', function () {
    $render = fn ($tag) => trim(preg_replace('/\s+/', ' ', strip_tags(Blade::render($tag))));

    $this->assertSame('/', $render('<tk:kbd shortcut="slash" />'));
    $this->assertSame('Esc', $render('<tk:kbd shortcut="escape" />'));
    $this->assertSame('⌃⌥KCtrl Alt K', $render('<tk:kbd shortcut="ctrl.alt.k" />'));
    $this->assertSame('⌘↩Meta Enter', $render('<tk:kbd shortcut="cmd.enter" />'));
    $this->assertSame('⇧/Shift /', $render('<tk:kbd shortcut="shift.slash" />'));
    $this->assertSame('F2', $render('<tk:kbd shortcut="f2" />'));
    $this->assertStringNotContainsString('<span', Blade::render('<tk:kbd shortcut="arrow-up" />'));
});

test('kbd label in shortcut syntax is a shortcut, other labels are text', function () {
    $this->assertStringContainsString('⌘K', Blade::render('<tk:kbd label="mod.k" />'));
    $this->assertStringContainsString('⌘K', Blade::render('<tk:button label="Search" kbd="mod.k" />'));
    $this->assertStringContainsString('⌘K', Blade::render('<tk:input name="q" kbd="mod.k" />'));
    $this->assertStringContainsString('>slash<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="slash" />')));
    $this->assertStringContainsString('>CtrlK<', preg_replace('/\s+/', '', Blade::render('<tk:kbd label="Ctrl K" />')));
});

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

test('a button with confirm asks before its action', function () {
    $html = Blade::render('<tk:button confirm="Can\'t undo?" action="delete(1)" x-on:click="done = true" label="Delete" />');

    $this->assertStringContainsString('x-data=""', $html);
    $this->assertStringContainsString('x-on:click="$tallkit.confirm(', $html);
    $this->assertStringContainsString('Can\\\\u0027t undo?', $html);
    $this->assertStringContainsString("(() => { Alpine.evaluate(\$el, 'done = true', { scope: { \$event }, params: [\$event] }); \$wire.delete(1) })()", $html);
    $this->assertStringNotContainsString('wire:click', $html);
    $this->assertStringContainsString('wire:target="delete(1)"', $html);
});

test('a confirm action is escaped as text', function () {
    $html = Blade::render('<tk:button confirm :action="$action" label="Find" />', ['action' => 'find(\'x" onfocus="alert(1)\')']);

    $this->assertStringNotContainsString('onfocus="alert', $html);
    $this->assertStringContainsString('$wire.find(&#039;x&quot; onfocus=&quot;alert(1)&#039;)', $html);
});

test('a confirm takes over clicks with modifiers and keeps prevent and stop', function () {
    $html = Blade::render('<tk:button confirm wire:click.prevent="delete" x-on:click.stop="remove" label="Delete" />');

    $this->assertStringContainsString('x-on:click.prevent.stop="$tallkit.confirm(', $html);
    $this->assertStringContainsString("Alpine.evaluate(\$el, 'remove'", $html);
    $this->assertStringContainsString('$wire.delete()', $html);
    $this->assertStringNotContainsString('wire:click', $html);
    $this->assertStringNotContainsString('x-on:click.stop=', $html);
    $this->assertStringContainsString('x-on:click.outside="open = false"', Blade::render('<tk:button confirm action="save" x-on:click.outside="open = false" label="Save" />'));
});

test('a confirm reaches wire click and a call without parentheses', function () {
    $this->assertStringContainsString('$wire.$refresh()', Blade::render('<tk:button confirm wire:click="$refresh" label="Reload" />'));
    $this->assertStringNotContainsString('wire:click', Blade::render('<tk:button confirm wire:click="$refresh" label="Reload" />'));
    $this->assertStringContainsString('$wire.save()', Blade::render('<div x-data="{}"><tk:button confirm action="save" label="Save" /></div>'));
    $this->assertStringNotContainsString('x-data=""', Blade::render('<tk:button confirm x-data="{ a: 1 }" action="save" label="Save" />'));
});

test('a danger button or menu item asks with a danger look', function () {
    $this->assertStringContainsString('danger\\u0022:true', Blade::render('<tk:button variant="danger" confirm action="delete" label="Delete" />'));
    $this->assertStringContainsString('danger\\u0022:true', Blade::render('<tk:menu.item variant="danger" confirm="Sure?" action="delete">Delete</tk:menu.item>'));
    $this->assertStringContainsString('danger\\u0022:false', Blade::render('<tk:button confirm action="save" label="Save" />'));
});

test('a link with confirm follows only once confirmed', function () {
    $html = Blade::render('<tk:link href="/posts" confirm>Posts</tk:link>');

    $this->assertStringContainsString('x-on:click.prevent="$tallkit.confirm(', $html);
    $this->assertStringContainsString('(true && window.Livewire', $html);
    $this->assertStringNotContainsString('wire:navigate', $html);
    $this->assertStringContainsString('(false && window.Livewire', Blade::render('<tk:link href="/report.pdf" confirm>Report</tk:link>'));
    $this->assertStringNotContainsString('$tallkit.confirm', Blade::render('<tk:link href="/posts" confirm disabled>Posts</tk:link>'));
});

test('a submit button with confirm submits once confirmed', function () {
    $html = Blade::render('<tk:button type="submit" confirm label="Send" />');

    $this->assertStringContainsString('x-on:click.prevent="$tallkit.confirm(', $html);
    $this->assertStringContainsString('$el.form?.requestSubmit($el)', $html);
});

test('without confirm nothing asks', function () {
    $html = Blade::render('<tk:button action="save" label="Save" />');

    $this->assertStringNotContainsString('$tallkit.confirm', $html);
    $this->assertStringContainsString('wire:click="save"', $html);
});

test('fab is a fixed round link named by its label, above the safe area', function () {
    $html = Blade::render('<tk:fab label="New task" href="/tasks/create" />');

    $this->assertMatchesRegularExpression('/<a[^>]*data-tallkit-fab/s', $html);
    $this->assertStringContainsString('aria-label="New task"', $html);
    $this->assertStringContainsString('href="/tasks/create"', $html);
    $this->assertStringContainsString('wire:navigate', $html);
    $this->assertStringContainsString('fixed end-4 bottom-[calc(1rem+env(safe-area-inset-bottom))]', $html);
    $this->assertStringContainsString('size-14', $html);
    $this->assertStringContainsString('rounded-full', $html);
    $this->assertStringContainsString('print:hidden', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*aria-hidden="true"[^>]*data-tallkit-fab-spacer/s', $html);
});

test('fab without href is a button and takes an action', function () {
    $html = Blade::render('<tk:fab label="New task" icon="mdi:pencil" wire:click="create" :spacer="false" />');

    $this->assertStringStartsWith('<button', trim($html));
    $this->assertStringContainsString('type="button" wire:click="create"', $html);
    $this->assertStringNotContainsString('fab-spacer', $html);
});

test('fab hides from a breakpoint up, spacer included', function () {
    $html = Blade::render('<tk:fab label="New task" href="/tasks/create" hide-from="lg" spacer:class="h-40" />');

    $this->assertSame(2, substr_count($html, 'lg:hidden'));
    $this->assertStringContainsString('h-40', $html);
    $this->assertStringNotContainsString('spacer:class', $html);
});

test('fab shows its label as a tooltip, says Add without one, and drops the tooltip with false', function () {
    $this->assertStringContainsString('data-tallkit-tooltip="New task"', Blade::render('<tk:fab label="New task" :spacer="false" />'));
    $this->assertMatchesRegularExpression('/aria-label="Add"[^>]*data-tallkit-tooltip="Add"|data-tallkit-tooltip="Add"[^>]*aria-label="Add"/s', Blade::render('<tk:fab :spacer="false" />'));
    $this->assertStringNotContainsString('data-tallkit-tooltip', Blade::render('<tk:fab label="New task" :tooltip="false" :spacer="false" />'));
});

test('fab needs a known breakpoint', function () {
    Blade::render('<tk:fab label="New task" hide-from="huge" />');
})->throws(ViewException::class, 'tk:fab');

test('separator align drops the line before or after the label', function () {
    $lines = fn (string $html) => substr_count($html, 'grow');

    $start = Blade::render('<tk:separator label="Details" align="start" />');
    $end = Blade::render('<tk:separator label="Details" align="end" />');

    $this->assertSame(2, $lines(Blade::render('<tk:separator label="or" />')));
    $this->assertSame(1, $lines($start));
    $this->assertStringContainsString('me-6', $start);
    $this->assertMatchesRegularExpression('/Details.*grow/s', $start);
    $this->assertSame(1, $lines($end));
    $this->assertStringContainsString('ms-6', $end);
    $this->assertMatchesRegularExpression('/grow.*Details/s', $end);
    $this->assertStringContainsString('mb-2', Blade::render('<tk:separator vertical label="or" align="start" />'));
});

test('property shows its icon and value, named by its label and value', function () {
    $html = Blade::render('<tk:property label="Due date" icon="mdi:calendar" value="12/18/2026" />');

    $this->assertStringStartsWith('<button', trim($html));
    $this->assertStringContainsString('data-tallkit-property', $html);
    $this->assertStringNotContainsString('data-tallkit-property-empty', $html);
    $this->assertStringContainsString('<span class="sr-only">Due date: </span>12/18/2026', $html);
    $this->assertStringContainsString('data-tallkit-button-has-icon', $html);
    $this->assertStringContainsString('[:where(&)]:bg-transparent', $html);
});

test('property without a value invites to fill it, muted, with a plus', function () {
    $html = Blade::render('<tk:property label="Due date" icon="mdi:calendar" color="red" />');

    $this->assertStringContainsString('data-tallkit-property-empty', $html);
    $this->assertStringContainsString('[:where(&)]:text-zinc-500', $html);
    $this->assertStringContainsString('M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6z', $html);
    $this->assertStringContainsString('Due date', $html);
    $this->assertStringNotContainsString('sr-only', $html);
    $this->assertStringNotContainsString('tallkit-color-red', $html);
    $this->assertStringContainsString('Add a date', Blade::render('<tk:property label="Due date" placeholder="Add a date" />'));
});

test('property colors its value and escapes it', function () {
    $html = Blade::render('<tk:property label="Due date" value="<b>late</b>" color="red" />');

    $this->assertStringContainsString('tallkit-color-red', $html);
    $this->assertStringContainsString('&lt;b&gt;late&lt;/b&gt;', $html);
    $this->assertStringContainsString('<span class="sr-only">Assignee: </span><b>Ana</b>', Blade::render('<tk:property label="Assignee"><x-slot:value><b>Ana</b></x-slot:value></tk:property>'));
});

test('property readonly is plain text, without a button or a plus', function () {
    $filled = Blade::render('<tk:property label="Priority" value="High" color="red" readonly />');
    $empty = Blade::render('<tk:property label="Priority" readonly />');

    $this->assertStringStartsWith('<span', trim($filled));
    $this->assertStringNotContainsString('<button', $filled);
    $this->assertStringNotContainsString('readonly', $filled);
    $this->assertStringContainsString('<span class="sr-only">Priority: </span>High', $filled);
    $this->assertStringContainsString('tallkit-color-red', $filled);
    $this->assertStringContainsString('[:where(&)]:text-zinc-800', Blade::render('<tk:property label="Priority" value="High" readonly />'));
    $this->assertStringContainsString('[:where(&)]:text-zinc-500', $empty);
    $this->assertStringNotContainsString('<svg', $empty);
});

test('property with content opens it in a dropdown', function () {
    $html = Blade::render('<tk:property label="Priority" value="High" position="top" dropdown:class="w-full"><tk:menu><tk:menu.item>Low</tk:menu.item></tk:menu></tk:property>');

    $this->assertMatchesRegularExpression('/<div[^>]*x-data="popover\([^"]*top[^>]*data-tallkit-dropdown[^>]*class="inline-flex w-full"/s', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*data-tallkit-property.*role="menu"/s', $html);
    $this->assertStringNotContainsString('dropdown:class', $html);
});

test('property group lines up its properties and wraps', function () {
    $html = Blade::render('<tk:property.group label="Details"><tk:property label="Priority" /></tk:property.group>');

    $this->assertMatchesRegularExpression('/<div(?=[^>]*role="group")(?=[^>]*aria-label="Details")(?=[^>]*class="flex flex-wrap items-center gap-1")[^>]*data-tallkit-property-group/', $html);
    $this->assertStringNotContainsString('role="group"', Blade::render('<tk:property.group />'));
});

test('property reads its value from the wire:model property', function () {
    Livewire::test(new class extends Component
    {
        public ?string $priority = 'High';

        public ?string $dueDate = null;

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:property label="Priority" wire:model="priority" />
                    <tk:property label="Due date" wire:model="dueDate" />
                </div>
            BLADE;
        }
    })
        ->assertSeeHtml('<span class="sr-only">Priority: </span>High')
        ->assertSeeHtml('data-tallkit-property-empty')
        ->assertDontSeeHtml('wire:model')
        ->set('dueDate', '2026-12-18')
        ->assertSeeHtml('<span class="sr-only">Due date: </span>2026-12-18');
});

test('property shows a list value joined, from wire:model or value', function () {
    Livewire::test(new class extends Component
    {
        public array $labels = ['Bug', 'UI'];

        public array $none = [];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:property label="Labels" wire:model="labels" />
                    <tk:property label="Empty" wire:model="none" />
                </div>
            BLADE;
        }
    })
        ->assertSeeHtml('<span class="sr-only">Labels: </span>Bug, UI')
        ->assertSeeHtml('data-tallkit-property-empty');

    $this->assertStringContainsString('</span>A &amp; B, C', Blade::render('<tk:property label="Tags" :value="collect([\'A & B\', \'\', \'C\'])" />'));
});

test('text clamp cuts the text to its lines and adds a button that shows the rest', function () {
    $html = Blade::render('<tk:text clamp="8" class="whitespace-pre-line" more:label="Read on" more:class="read-on">Long text</tk:text>');

    $this->assertMatchesRegularExpression('/<div x-data="textClamp">\s*<p\s+class="[^"]*\bline-clamp-8\b[^"]*whitespace-pre-line/', $html);
    $this->assertMatchesRegularExpression('/id="(tallkit-text-\d+)" x-ref="text" x-bind:class="\{ &#039;line-clamp-8&#039;: ! expanded \}" x-on:focusin="expand" wire:ignore\.self/', $html);
    preg_match('/<p[^>]*\sid="([^"]+)"/', $html, $id);
    $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*\bread-on"[^>]*x-show="long"[^>]*aria-expanded="false" aria-controls="'.$id[1].'"/', $html);
    $this->assertStringContainsString('x-text="expanded ? \'Show less\' : \'Read on\'">Read on</span>', $html);
    $this->assertStringNotContainsString('more:', $html);

    $this->assertStringNotContainsString('x-data', Blade::render('<tk:text clamp="11">Short</tk:text>'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:text>Short</tk:text>'));
    $this->assertSame('', trim(Blade::render('<tk:text clamp="3"></tk:text>')));

    $label = Blade::render('<tk:text clamp="2" :label="$text" />', ['text' => "One\nTwo\nThree"]);

    $this->assertStringContainsString('x-data="textClamp"', $label);
    $this->assertStringContainsString('One<br />', $label);
});

test('element prints its content against its tags, so whitespace-pre-line shows no line break of its markup', function () {
    $html = Blade::render('<tk:text class="whitespace-pre-line">'."\n    One\n    two\n".'</tk:text>');

    $this->assertMatchesRegularExpression('/"\s*>One\n    two<\/p>/', $html);
    $this->assertMatchesRegularExpression('/>Save<\/button>/', Blade::render('<tk:button>  Save  </tk:button>'));
    $this->assertStringContainsString('</a>', Blade::render('<tk:link href="/x" as="a">Go</tk:link>'));
});

test('element joins its parts with one space, so whitespace-pre-line shows no line break between them', function () {
    $bare = fn (string $html) => preg_replace('/<(\w+)(?:"[^"]*"|[^>"])*>/', '<$1>', $html);

    $this->assertSame("<p>Hello <span><span>New</span></span> <kbd>K</kbd></p>\n", $bare(Blade::render('<tk:text class="whitespace-pre-line" badge="New" kbd="K">Hello</tk:text>')));
    $this->assertSame("<p><span><span><b>i</b></span> <span><span>3</span></span></span> Inbox</p>\n", $bare(Blade::render('<tk:text label="Inbox" icon-dot="3" :icon="new \Illuminate\Support\HtmlString(\'<b>i</b>\')" />')));
});

test('element trims its parts across the morph markers of livewire, keeping the markers and the slot', function () {
    $component = Livewire::test(new class extends Component
    {
        public bool $show = true;

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:text class="whitespace-pre-line" badge="New">Hello @if ($show) <b>you</b> @endif</tk:text>
                </div>
            BLADE;
        }
    });

    $p = fn () => preg_replace('/<(\w+)(?:"[^"]*"|[^>"])*>/', '<$1>', str($component->html())->after('-->')->beforeLast('<!--')->trim()->toString());

    $this->assertStringContainsString('<!--[if BLOCK]><![endif]-->Hello <!--[if BLOCK]><![endif]--> <b>you</b><!--[if ENDBLOCK]>', $p());
    $this->assertSame(substr_count($p(), '<!--[if BLOCK]>'), substr_count($p(), '<!--[if ENDBLOCK]>'));
    $this->assertSame('<p>Hello  <b>you</b> <span><span>New</span></span></p>', trim(preg_replace('/<!--\[if (END)?BLOCK\]><!\[endif\]-->/', '', $p())));

    $component->set('show', false);

    $this->assertSame('<p>Hello <span><span>New</span></span></p>', trim(preg_replace('/<!--\[if (END)?BLOCK\]><!\[endif\]-->/', '', $p())));
});
