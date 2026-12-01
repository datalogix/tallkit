<?php

namespace TALLKit\Tests\Unit\Concerns;

use TALLKit\Facades\TALLKit;

test('editor translations', function () {
    $quill = TALLKit::editorTranslations('quill');

    $this->assertSame('Strikethrough', $quill['buttons']['strike']);
    $this->assertSame('Enter link:', $quill['texts']['enterLink']);

    $editorjs = TALLKit::editorTranslations('editorjs');

    $this->assertSame('Click to tune', $editorjs['ui']['blockTunes']['toggler']['Click to tune']);
    $this->assertSame('Inline code', $editorjs['toolNames']['InlineCode']);
    $this->assertSame('Add a link', $editorjs['tools']['link']['Add a link']);
    $this->assertSame('Move down', $editorjs['blockTunes']['moveDown']['Move down']);

    $this->assertSame([], TALLKit::editorTranslations('tiptap'));
});
