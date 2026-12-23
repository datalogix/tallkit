<?php

namespace TALLKit\Tests\Unit\View;

use TALLKit\View\ClassBuilder;

test('empty builder renders empty string', function () {
    $this->assertSame('', (string) new ClassBuilder);
    $this->assertSame('', (string) new ClassBuilder(''));
    $this->assertSame('', (string) new ClassBuilder([]));
});

test('constructor accepts string and array', function () {
    $this->assertSame('a b', (string) new ClassBuilder('a  b'));
    $this->assertSame('a b', (string) new ClassBuilder(['a', 'b']));
});

test('flattens conditional nested and scalar values', function () {
    $builder = new ClassBuilder([
        'a',
        'on' => true,
        'off' => false,
        ['b', ['c', 'nested' => 1, 'none' => 0]],
        null,
        false,
        0,
        ' d  e ',
    ]);

    $this->assertSame('a on b c nested 0 d e', (string) $builder);
});

test('booleans are not class names', function () {
    $this->assertSame('a', (string) new ClassBuilder(['a', true, false, null]));
});

test('add is chainable and removes duplicates', function () {
    $builder = new ClassBuilder('a b');

    $this->assertSame($builder, $builder->add('b c', ['a', 'd' => true]));
    $this->assertSame('a b c d', (string) $builder);
});

test('is conditionable', function () {
    $builder = (new ClassBuilder('a'))
        ->when(true, fn ($b) => $b->add('yes'))
        ->when(false, fn ($b) => $b->add('no'));

    $this->assertSame('a yes', (string) $builder);
});

test('join keeps the classes as given and normalize splits and deduplicates them', function () {
    $this->assertSame('a  b on a', ClassBuilder::join(['a  b', 'on' => true, 'off' => false, ['a']]));
    $this->assertSame('a b', ClassBuilder::normalize(' a  b a '));
});
