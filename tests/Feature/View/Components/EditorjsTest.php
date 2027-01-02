<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('editors label zero names them and class stays off the textarea', function () {
    $this->assertStringContainsString('aria-labelledby="e-label"', Blade::render('<tk:editorjs name="e" id="e" label="0" />'));

    foreach (['tiptap', 'quill', 'tinymce', 'editorjs'] as $editor) {
        $this->assertDoesNotMatchRegularExpression('/<textarea[^>]*xx-box/', Blade::render("<tk:{$editor} name=\"e\" class=\"xx-box\" />"), $editor);
    }
});
