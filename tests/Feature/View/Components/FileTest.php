<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

test('file is a link with its icon by type, name and size', function () {
    $html = Blade::render('<tk:file name="Q3 report.pdf" url="https://example.com/files/report.pdf" :bytes="1258291" />');

    $this->assertMatchesRegularExpression('/<a(?=[^>]*href="https:\/\/example.com\/files\/report.pdf")(?=[^>]*'.TALLKit::dataKey('file-type').'="pdf")/', $html);
    $this->assertStringContainsString('min-h-11', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*truncate[^"]*"\s+title="Q3 report.pdf"\s*>Q3 report.pdf<\/span>/', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*shrink-0[^"]*"[^>]*>1.2 MB</', $html);
    preg_match('/ d="[^"]+"/', Blade::render('<tk:icon name="ph:file-pdf" />'), $pdfIcon);

    $this->assertStringContainsString($pdfIcon[0], $html);
});

test('file size follows the locale', function () {
    app()->setLocale('pt_BR');

    $this->assertStringContainsString('1,2 MB', Blade::render('<tk:file name="a.pdf" :bytes="1258291" />'));
});

test('file without a url is not a link and takes its name from the url', function () {
    $this->assertMatchesRegularExpression('/^\s*<div/', Blade::render('<tk:file name="a.pdf" />'));
    $this->assertStringNotContainsString('href=', Blade::render('<tk:file name="a.pdf" url="javascript:alert(1)" />'));

    $html = Blade::render('<tk:file url="https://example.com/files/photo%20one.png?v=1" />');

    $this->assertStringContainsString('>photo one.png</span>', $html);
    $this->assertStringContainsString(TALLKit::dataKey('file-type').'="image"', $html);
});

test('file type comes from the type prop, a mime type or the url', function () {
    $this->assertStringContainsString(TALLKit::dataKey('file-type').'="pdf"', Blade::render('<tk:file name="Invoice" type="application/pdf" />'));
    $this->assertStringContainsString(TALLKit::dataKey('file-type').'="xls"', Blade::render('<tk:file name="Budget" type="xls" />'));
    $this->assertStringContainsString(TALLKit::dataKey('file-type').'="archive"', Blade::render('<tk:file name="Backup" url="/files/backup.zip" />'));
});

test('file icon can be replaced or hidden', function () {
    $this->assertStringContainsString('data-custom-icon', Blade::render('<tk:file name="a.pdf"><x-slot:icon><span data-custom-icon></span></x-slot:icon></tk:file>'));
    $this->assertStringNotContainsString(TALLKit::dataKey('icon'), Blade::render('<tk:file name="a.pdf" :icon="false" />'));
    $this->assertStringContainsString('icon-class', Blade::render('<tk:file name="a.pdf" icon="mdi:star" icon:class="icon-class" />'));
});

test('file downloads or opens in a new tab', function () {
    $download = Blade::render('<tk:file name="a.pdf" url="/a.pdf" download />');

    $this->assertStringContainsString('download=""', $download);
    $this->assertStringNotContainsString('target=', $download);
    $this->assertStringContainsString('download="report.pdf"', Blade::render('<tk:file name="a.pdf" url="/a.pdf" download="report.pdf" />'));
    $this->assertStringNotContainsString('download', Blade::render('<tk:file name="a.pdf" download />'));

    $external = Blade::render('<tk:file name="a.pdf" url="/a.pdf" external />');

    $this->assertStringContainsString('target="_blank"', $external);
    $this->assertStringContainsString('rel="noopener noreferrer"', $external);
    $this->assertStringContainsString('<span class="sr-only">(opens in a new tab)</span>', $external);
    $this->assertStringContainsString('rel="noopener"', Blade::render('<tk:file name="a.pdf" url="/a.pdf" target="_blank" rel="noopener" />'));
});

test('bound file name is escaped once', function () {
    $html = Blade::render('<tk:file :name="$name" url="/a.pdf" />', ['name' => "O'Neil & <b>Co</b>.pdf"]);

    $this->assertStringContainsString('>O&#039;Neil &amp; &lt;b&gt;Co&lt;/b&gt;.pdf</span>', $html);
    $this->assertStringNotContainsString('&amp;amp;', $html);
});

test('file group is a named group of files in a row or a list', function () {
    $html = Blade::render('<tk:file.group label="Attachments" :items="$items" file:download />', [
        'items' => [
            ['name' => 'a.pdf', 'url' => '/a.pdf', 'bytes' => 10],
            '/files/b.zip',
            ['name' => '"><b>x</b>', 'url' => '/c.txt'],
        ],
    ]);

    $this->assertMatchesRegularExpression('/<div(?=[^>]*role="group")(?=[^>]*aria-label="Attachments")(?=[^>]*class="[^"]*flex-wrap)/', $html);
    $this->assertSame(3, substr_count($html, TALLKit::dataKey('file').'="'));
    $this->assertSame(3, substr_count($html, 'download=""'));
    $this->assertStringContainsString('>b.zip</span>', $html);
    $this->assertStringNotContainsString('"><b>', $html);
    $this->assertStringContainsString('flex-col', Blade::render('<tk:file.group list><tk:file name="a.pdf" /></tk:file.group>'));
    $this->assertStringNotContainsString('aria-label', Blade::render('<tk:file.group />'));
});

test('file preview shows an image or a pdf in the page', function () {
    $image = Blade::render('<tk:file.preview name="Logo" url="https://example.com/logo.png" />');

    $this->assertMatchesRegularExpression('/<img(?=[^>]*src="https:\/\/example.com\/logo.png")(?=[^>]*alt="Logo")(?=[^>]*loading="lazy")/', $image);

    $pdf = Blade::render('<tk:file.preview url="https://example.com/a.pdf" pdf:class="h-96" />');

    $this->assertMatchesRegularExpression('/<iframe(?=[^>]*src="https:\/\/example.com\/a.pdf")(?=[^>]*title="a.pdf")(?=[^>]*class="[^"]*h-96)/', $pdf);
});

test('file preview plays video and audio with native controls, named and never autoplayed', function () {
    $video = Blade::render('<tk:file.preview name="Intro" url="https://example.com/intro.mp4" video:class="h-64" />');

    $this->assertMatchesRegularExpression('/<video(?=[^>]*src="https:\/\/example.com\/intro.mp4")(?=[^>]*aria-label="Intro")(?=[^>]*controls)(?=[^>]*preload="metadata")(?=[^>]*class="[^"]*h-64)/', $video);
    $this->assertStringNotContainsString('autoplay', $video);
    $this->assertStringContainsString('x-on:error="failed = true"', $video);
    // The empty state with the download button stays in the page for a file the browser cannot play.
    $this->assertMatchesRegularExpression('/x-show="failed"[^>]*>\s*<div[^>]*'.TALLKit::dataKey('empty').'/', $video);
    $this->assertStringContainsString('aria-label="Download Intro"', $video);

    $audio = Blade::render('<tk:file.preview url="https://example.com/song.mp3" />');

    $this->assertMatchesRegularExpression('/<audio(?=[^>]*src="https:\/\/example.com\/song.mp3")(?=[^>]*aria-label="song.mp3")(?=[^>]*controls)/', $audio);
    $this->assertStringNotContainsString('autoplay', $audio);
});

test('file preview shows text, csv and code files as escaped text, up to a size', function () {
    foreach (['notes.txt', 'data.csv', 'app.json'] as $file) {
        $html = Blade::render('<tk:file.preview url="https://example.com/'.$file.'" />');

        $this->assertMatchesRegularExpression('/<pre(?=[^>]*role="region")(?=[^>]*aria-label="'.preg_quote($file).'")(?=[^>]*tabindex="0")(?=[^>]*x-text="text")/', $html, $file);
        $this->assertStringContainsString('wire:ignore', $html, $file);
    }

    $html = Blade::render('<tk:file.preview url="https://example.com/a.txt" :max-bytes="2048" />');

    $this->assertStringContainsString('\\u0022maxBytes\\u0022:2048', $html);
    $this->assertStringContainsString('Showing the first 2 KB.', $html);

    $this->assertStringNotContainsString('<pre', Blade::render('<tk:file.preview name="a.txt" />'));
    $this->assertStringNotContainsString('x-data', Blade::render('<tk:file.preview url="https://example.com/a.zip" />'));
});

test('file preview of another type shows an empty state with a download button', function () {
    $html = tags(Blade::render('<tk:file.preview url="https://example.com/a.zip" :bytes="2048" />'));

    $this->assertStringNotContainsString('<iframe', $html);
    $this->assertStringContainsString(TALLKit::dataKey('empty'), $html);
    $this->assertStringContainsString('No preview available · 2 KB', $html);
    $this->assertMatchesRegularExpression('/<a(?=[^>]*href="https:\/\/example.com\/a.zip")(?=[^>]*download="")(?=[^>]*aria-label="Download a.zip")/', $html);
    $this->assertStringNotContainsString('wire:navigate', $html);

    $withoutUrl = Blade::render('<tk:file.preview name="a.pdf" />');

    $this->assertStringContainsString(TALLKit::dataKey('empty'), $withoutUrl);
    $this->assertStringNotContainsString('<a', $withoutUrl);
});

test('file preview download names the saved file or hides the button', function () {
    $named = tags(Blade::render('<tk:file.preview url="https://example.com/a.zip" download="backup.zip" />'));

    $this->assertMatchesRegularExpression('/<a(?=[^>]*href="https:\/\/example.com\/a.zip")(?=[^>]*download="backup.zip")/', $named);
    $this->assertMatchesRegularExpression('/<\/svg>\s*Download\s*<\/a>/', $named);

    $hidden = Blade::render('<tk:file.preview url="https://example.com/a.zip" :download="false" />');

    $this->assertStringContainsString(TALLKit::dataKey('empty'), $hidden);
    $this->assertStringNotContainsString('<a', $hidden);
});

test('file preview shows the file name as written and the size in one translation', function () {
    app('translator')->addLines(['*.Report' => 'TWICE', '*.No preview available · :size' => 'Sem prévia · :size', '*.Sem prévia · 2 KB' => 'TWICE'], 'en');

    $html = Blade::render('<tk:file.preview name="Report" url="https://example.com/a.zip" :bytes="2048" />');

    $this->assertStringContainsString('Report', $html);
    $this->assertStringContainsString('Sem prévia · 2 KB', $html);
    $this->assertStringNotContainsString('TWICE', $html);
});
