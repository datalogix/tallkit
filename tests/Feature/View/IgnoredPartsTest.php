<?php

namespace TALLKit\Tests\Feature\View;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use TALLKit\Facades\TALLKit;

beforeEach(function () {
    View::share('errors', new ViewErrorBag);

    // How many elements of the path Livewire skips (wire:ignore on it or on an ancestor).
    $this->ignored = function (string $html, string $path): int {
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($doc))->query($path);

        $this->assertGreaterThan(0, $nodes->length, $path);

        return (new DOMXPath($doc))->query($path.'/ancestor-or-self::*[@*[name()="wire:ignore"]]')->length;
    };
});

test('date picker trigger follows livewire updates while the panel stays as the user left it', function (string $trigger) {
    $html = Blade::render("<tk:date-picker name=\"d\" id=\"d\" trigger=\"{$trigger}\" />");

    // The typed input is ignored on itself (its mask would add listeners on each update); its disabled, invalid and
    // describedby still follow through the [id] sync in livewire.js.
    $this->assertSame($trigger === 'input' ? 1 : 0, ($this->ignored)($html, '//*[@id="d"]'));
    $this->assertSame(0, ($this->ignored)($html, '//*[@'.TALLKit::dataKey('field-control').']'));
    $this->assertSame(0, ($this->ignored)($html, '//*[starts-with(@x-data, "datePicker")]'));
    $this->assertGreaterThan(0, ($this->ignored)($html, '//*[@popover]'));
    $this->assertGreaterThan(0, ($this->ignored)($html, '//input[@'.TALLKit::dataKey('date-picker').']'));
    $this->assertMatchesRegularExpression('/<div\s+wire:ignore\.self\s+x-data="datePicker\(/', $html);
})->with(['button', 'input']);

test('composer slots follow livewire updates while the field stays as the user left it', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:composer name="m" id="m">
            <x-slot:header><span id="header">H</span></x-slot:header>
            <x-slot:footer><span id="footer">F</span></x-slot:footer>
            <x-slot:actions-leading><button id="leading" wire:click="attach">A</button></x-slot:actions-leading>
            <x-slot:actions-trailing><button id="trailing" wire:click="send">Send</button></x-slot:actions-trailing>
        </tk:composer>
        BLADE);

    foreach (['header', 'footer', 'leading', 'trailing'] as $id) {
        $this->assertSame(0, ($this->ignored)($html, '//*[@id="'.$id.'"]'), $id);
    }

    $this->assertSame(0, ($this->ignored)($html, '//*[starts-with(@x-data, "composer")]'));
    $this->assertGreaterThan(0, ($this->ignored)($html, '//textarea[@id="m"]'));
    $this->assertGreaterThan(0, ($this->ignored)($html, '//input[@'.TALLKit::dataKey('composer').']'));
    $this->assertMatchesRegularExpression('/<div\s+wire:ignore\.self\s+x-data="composer\(/', $html);
});
