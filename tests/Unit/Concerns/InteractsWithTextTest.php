<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Support\HtmlString;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\ComponentSlot;
use TALLKit\Facades\TALLKit;

test('translate keeps a text that names a translation file', function () {
    app('translator')->addLines(['*.Save' => 'Salvar'], 'en');

    $this->assertSame('Salvar', TALLKit::translate('Save'));
    $this->assertSame('Pagination', TALLKit::translate('Pagination'));
    $this->assertSame('validation', TALLKit::translate('validation'));
    $this->assertNull(TALLKit::translate(null));
    $this->assertSame('', TALLKit::translate(''));
});

test('js translate translates and fills the placeholders in one pass', function () {
    app('translator')->addLines(['*.Remove :name' => 'Remover :name'], 'en');

    $this->assertSame(
        "\$tallkit.format('Remover :name', { 'name': file.name })",
        TALLKit::jsTranslate('Remove :name', ['name' => 'file.name'])->toHtml(),
    );
});

test('js translate choice translates and picks the plural form in the browser', function () {
    app('translator')->addLines(['*.:count file|:count files' => ':count arquivo|:count arquivos'], 'en');

    $this->assertSame(
        "\$tallkit.choice(':count arquivo|:count arquivos', files.length, { 'name': file.name }, 'en')",
        TALLKit::jsTranslateChoice(':count file|:count files', 'files.length', ['name' => 'file.name'])->toHtml(),
    );
});

test('translated keeps a translated text as escaped HTML that translate leaves as is', function () {
    app('translator')->addLines(['*.A & B' => 'TWICE'], 'en');

    $text = TALLKit::translated('A & B');

    $this->assertSame('A &amp; B', $text->toHtml());
    $this->assertSame('A &amp; B', (string) $text);
    // Blade escapes a bound attribute through this method: the object reaches the bag as is.
    $this->assertSame($text, BladeCompiler::sanitizeComponentAttribute($text));
    $this->assertSame($text, TALLKit::translate($text));
    $this->assertSame('A & B', TALLKit::plainText($text));
});

test('to text translates a string once and gives the text of an htmlable', function () {
    app('translator')->addLines(['*.A' => 'B', '*.B' => 'TWICE', '*.1' => 'One'], 'en');
    $toText = fn (mixed $value) => (fn () => $this->toText($value))->call(app('tallkit'));

    $this->assertSame('B', $toText('A'));
    $this->assertSame('One', $toText(1));
    $this->assertSame("Tom's & co", $toText(TALLKit::translated("Tom's & co")));
    $this->assertSame('A b', $toText(new HtmlString('A <b>b</b>')));
    $this->assertNull($toText(null));
    $this->assertFalse($toText(false));
});

test('untranslated keeps data from being looked up as a key', function () {
    app('translator')->addLines(['*.Guest' => 'Visitante'], 'en');

    $this->assertSame('Guest', TALLKit::plainText(TALLKit::untranslated('Guest')));
    $this->assertSame('5', TALLKit::untranslated(5)->toHtml());
    $this->assertSame('', TALLKit::untranslated(''));
    $this->assertNull(TALLKit::untranslated(null));
});

test('plain text gives the first text: a string translated, HTML without tags', function () {
    app('translator')->addLines(['*.Save' => 'Salvar'], 'en');

    $this->assertSame('Salvar', TALLKit::plainText('Save'));
    $this->assertSame('42', TALLKit::plainText(42));
    $this->assertSame('Tom & Jerry', TALLKit::plainText(new HtmlString(' <b>Tom &amp; Jerry</b> ')));
    $this->assertSame('Salvar', TALLKit::plainText(null, false, '', new HtmlString('<svg></svg>'), 'Save'));
    $this->assertSame('Body x & y', TALLKit::plainText(new HtmlString('Body <b>x</b> &amp; y')));
    $this->assertSame('The <x-button> component', TALLKit::plainText('The <x-button> component'));
    $this->assertSame('List<string> type', TALLKit::plainText('List<string> type'));
    $this->assertSame('a<b and 1 <2', TALLKit::plainText('a<b and 1 <2'));
    $this->assertSame('', TALLKit::plainText(null, true, [], ' '));
});

test('has content', function () {
    $this->assertFalse(TALLKit::hasContent());
    $this->assertFalse(TALLKit::hasContent(null, '', false, new ComponentSlot('')));
    $this->assertTrue(TALLKit::hasContent(null, 0));
    $this->assertTrue(TALLKit::hasContent(new ComponentSlot('x')));
});

test('has content edge cases', function () {
    $this->assertFalse(TALLKit::hasContent('  '));
    $this->assertFalse(TALLKit::hasContent(new HtmlString('')));
    $this->assertTrue(TALLKit::hasContent('0'));
    $this->assertTrue(TALLKit::hasContent(0));
});

test('string or', function () {
    $this->assertSame('a', TALLKit::stringOr('a'));
    $this->assertNull(TALLKit::stringOr(''));
    $this->assertSame('d', TALLKit::stringOr('', 'd'));
    $this->assertSame('d', TALLKit::stringOr(1, 'd'));
    $this->assertNull(TALLKit::stringOr(['a']));
    $this->assertNull(TALLKit::stringOr('  '));
    $this->assertSame(' a ', TALLKit::stringOr(' a '));
    $translated = TALLKit::translated('a');
    $this->assertSame($translated, TALLKit::stringOr($translated));
    $this->assertSame('d', TALLKit::stringOr(TALLKit::translated(' '), 'd'));
    $this->assertNull(TALLKit::stringOr(new ComponentSlot('a')));
});

test('fragment markers split an empty livewire slot around its first fragment, slot or falls back inside them', function () {
    $start = '<!--[if FRAGMENT:name=default|type=slot|id=a|token=1|mode=morph]><![endif]-->';
    $end = '<!--[if ENDFRAGMENT:name=default|type=slot|id=a|token=1|mode=morph]><![endif]-->';
    $empty = new ComponentSlot("<!--[if BLOCK]><![endif]-->{$start}<!-- c -->\n{$end} ");

    [$open, $close] = TALLKit::fragmentMarkers($empty);
    $this->assertSame('<!--[if BLOCK]><![endif]-->'.$start, $open->toHtml());
    $this->assertSame($end.' ', $close->toHtml());
    $this->assertSame(['', ''], array_map(fn ($part) => $part->toHtml(), TALLKit::fragmentMarkers(new ComponentSlot("{$start}Save{$end}"))));
    $this->assertSame(['', ''], array_map(fn ($part) => $part->toHtml(), TALLKit::fragmentMarkers('text')));
    $this->assertSame(['', ''], array_map(fn ($part) => $part->toHtml(), TALLKit::fragmentMarkers(new ComponentSlot($start))));

    $this->assertSame('<!--[if BLOCK]><![endif]-->'.$start.'A &amp; B'.$end.' ', TALLKit::slotOr($empty, 'A & B')->toHtml());
    $this->assertSame('<!--[if BLOCK]><![endif]-->'.$start.'<b>B</b>'.$end.' ', TALLKit::slotOr($empty, new HtmlString('<b>B</b>'))->toHtml());
    $this->assertSame('<!--[if BLOCK]><![endif]-->'.$start.$end.' ', TALLKit::slotOr($empty, null)->toHtml());
    $this->assertSame('Label', TALLKit::slotOr(new ComponentSlot(''), 'Label'));
    $filled = new ComponentSlot("{$start}Save{$end}");
    $this->assertSame($filled, TALLKit::slotOr($filled, 'Label'));

    $this->assertTrue(TALLKit::rendersSlot($empty));
    $this->assertTrue(TALLKit::rendersSlot($filled));
    $this->assertFalse(TALLKit::rendersSlot(new ComponentSlot('<!-- c -->')));
});
