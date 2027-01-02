<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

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

test('data list lines its items up with a flush card', function () {
    $divided = Blade::render('<tk:card flush><tk:data-list divided :items="[\'Name\' => \'Ana\']" /></tk:card>');
    $plain = Blade::render('<tk:card flush><tk:data-list :items="[\'Name\' => \'Ana\']" /></tk:card>');

    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)', $divided);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:pb-(--tallkit-card-padding)', $plain);
});
