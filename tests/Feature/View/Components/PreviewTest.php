<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;
use TALLKit\View\Compilers\PreviewSourceCompiler;

test('preview shows its own blade source under the rendered slot', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:preview>
            <tk:badge color="green">Paid</tk:badge>
        </tk:preview>
        BLADE);

    $this->assertStringContainsString(TALLKit::dataKey('preview-canvas'), $html);
    $canvas = strpos($html, (string) TALLKit::dataKey('preview-canvas'));
    $this->assertTrue($canvas < strpos($html, 'Paid') && strpos($html, 'Paid') < strpos($html, '<figure'));
    $this->assertStringContainsString('\u003Ctk:badge color=\u0022green\u0022\u003EPaid\u003C\/tk:badge\u003E', $html);
    $this->assertStringContainsString('aria-label="Preview right to left"', $html);
});

test('preview keeps the headings of its example out of a toc of the page', function () {
    $html = Blade::render('<tk:preview code="x"><h2 id="a">A</h2></tk:preview>');

    $this->assertMatchesRegularExpression('/'.TALLKit::dataKey('preview-canvas').'[^>]*data-toc-skip|data-toc-skip[^>]*'.TALLKit::dataKey('preview-canvas').'/', $html);
});

test('preview code wins over the captured source and rtl can be turned off', function () {
    $html = Blade::render('<tk:preview code="custom" :rtl="false"><b>x</b></tk:preview>');

    $this->assertStringContainsString('custom', $html);
    $this->assertStringNotContainsString('Preview right to left', $html);
});

test('preview source leaves out demo blocks and the common indentation', function () {
    $compiled = PreviewSourceCompiler::compile(<<<'BLADE'
        <tk:preview title="A">
            <tk:input wire:model.live="name" />
            {{-- demo --}}
            <p>{{ $name }}</p>
            {{-- /demo --}}
        </tk:preview>
        BLADE);

    preg_match('/source="([^"]+)"/', $compiled, $match);

    $this->assertSame('<tk:input wire:model.live="name" />', base64_decode($match[1]));
    $this->assertStringContainsString('<p>{{ $name }}</p>', $compiled);
});

test('preview source ignores previews written in comments and verbatim blocks', function () {
    $compiled = PreviewSourceCompiler::compile("{{-- wrap each <tk:preview> in a card --}}\n@verbatim <tk:preview> @endverbatim\n<tk:preview><i>B</i></tk:preview>");

    $this->assertStringContainsString('{{-- wrap each <tk:preview> in a card --}}', $compiled);
    $this->assertStringContainsString('@verbatim <tk:preview> @endverbatim', $compiled);
    $this->assertStringContainsString('<tk:preview source="'.base64_encode('<i>B</i>').'">', $compiled);
});

test('preview keeps right to left through a livewire update', function () {
    $html = Blade::render('<tk:preview code="x"><b>x</b></tk:preview>');

    $this->assertMatchesRegularExpression('/wire:ignore\.self[^>]*'.TALLKit::dataKey('preview-canvas').'/s', $html);
});

test('preview source keeps php blocks as written', function () {
    $compiled = PreviewSourceCompiler::compile("<tk:preview>\n    @php(\$x = 1)\n    {{ \$x }}\n</tk:preview>");

    preg_match('/source="([^"]+)"/', $compiled, $match);

    $this->assertSame("@php(\$x = 1)\n{{ \$x }}", base64_decode($match[1]));
});
