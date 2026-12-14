<?php

namespace TALLKit\Tests\Feature\View;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('renders tk tags through the blade compiler', function () {
    $html = Blade::render('<tk:badge data-x="1">Hello</tk:badge>');

    $this->assertStringContainsString('Hello', $html);
    $this->assertStringContainsString('data-x="1"', $html);
    $this->assertStringNotContainsString('<tk:', $html);
});

test('renders self closing tags in a named slot', function () {
    Blade::anonymousComponentPath(__DIR__.'/views', 'tkviewtest');

    $html = Blade::render('<x-tkviewtest::wrapper><tk:badge slot="extra" data-y="2" /> body</x-tkviewtest::wrapper>');

    $this->assertMatchesRegularExpression('/<section>.*data-y="2".*<\/section>\s*<main>\s*body\s*<\/main>/s', $html);
});

test('self closing tag in a named slot right after text', function () {
    Blade::anonymousComponentPath(__DIR__.'/views', 'tkviewtest');

    $html = Blade::render('<x-tkviewtest::wrapper>body<tk:badge slot="extra" data-y="2" /></x-tkviewtest::wrapper>');

    $this->assertMatchesRegularExpression('/<section>.*data-y="2".*<\/section>\s*<main>\s*body\s*<\/main>/s', $html);
});

test('scope directive passes arguments to the slot', function () {
    Blade::anonymousComponentPath(__DIR__.'/views', 'tkviewtest');

    $html = Blade::render(
        "<x-tkviewtest::rows :items=\"['a', 'b']\">@scope('row', (\$item, \$index), (\$suffix))<i>{{ \$index }}={{ \$item }}{{ \$suffix }}</i>@endscope</x-tkviewtest::rows>",
        ['suffix' => '!'],
    );

    $this->assertStringContainsString('<i>0=a!</i>', $html);
    $this->assertStringContainsString('<i>1=b!</i>', $html);
});

test('scope renders package components inside and around the ones of the package', function () {
    $html = Blade::render(
        "<tk:card><tk:table :rows=\"[['id' => 1, 'name' => 'Ana']]\" :cols=\"['id', 'name']\">@scope('row_name', \$row)<tk:badge>{{ \$row['name'] }}!</tk:badge>@endscope</tk:table></tk:card>",
    );

    $this->assertStringContainsString('data-tallkit-badge', $html);
    $this->assertStringContainsString('Ana!', $html);

    $html = Blade::render(
        "<tk:pagination :\$paginator>@scope('results', \$page)<i>{{ \$page->total() }} results</i>@endscope</tk:pagination>",
        ['paginator' => new LengthAwarePaginator(range(1, 5), 50, 5)],
    );

    $this->assertStringContainsString('<i>50 results</i>', $html);
});

test('scope sees the error bag', function () {
    Blade::anonymousComponentPath(__DIR__.'/views', 'tkviewtest');

    $html = Blade::render(
        "<x-tkviewtest::rows :items=\"['a']\">@scope('row', \$item)<i>{{ \$item }}@error('name'){{ \$message }}@enderror{{ \$errors->count() }}</i>@endscope</x-tkviewtest::rows>",
        ['errors' => (new ViewErrorBag)->put('default', new MessageBag(['name' => 'Required']))],
    );

    $this->assertStringContainsString('<i>aRequired1</i>', $html);
});
