<?php

use Illuminate\Support\Facades\Blade;

test('a submit button is named by its slot, not by the default label', function () {
    $html = Blade::render('<tk:submit>Send <strong>now</strong></tk:submit>');

    $this->assertDoesNotMatchRegularExpression('/<button[^>]*aria-label/', withoutClasses($html));
    $this->assertStringContainsString('<strong>now</strong>', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Save"/', withoutClasses(Blade::render('<tk:submit label="Save">Go</tk:submit>')));
    $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*>[\s\S]*Send[\s\S]*<\/button>/', withoutClasses(Blade::render('<tk:submit />')));
});
