<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;

test('classes go where the docs say', function () {
    $otp = Blade::render('<tk:otp class="xx-row" />');
    $slider = Blade::render('<tk:slider class="xx-box" name="v" />');
    $toggle = Blade::render('<tk:toggle class="xx-button" label="B" />');

    $this->assertSame(1, substr_count($otp, 'xx-row'));
    $this->assertSame(1, substr_count($slider, 'xx-box'));
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="range"[^>]*xx-box/', $slider);
    $this->assertMatchesRegularExpression('/<label[^>]*xx-button/', $toggle);
    $this->assertDoesNotMatchRegularExpression('/<input[^>]*xx-button/', $toggle);
});

test('otp is labelled by its label and custom boxes are numeric', function () {
    $html = Blade::render('<tk:otp name="code" id="c" label="Code" />');
    $custom = Blade::render('<tk:otp name="code"><tk:otp.input /><tk:otp.input /></tk:otp>');

    $this->assertStringContainsString('aria-labelledby="c-label"', $html);
    $this->assertStringContainsString('id="c-label"', $html);
    $this->assertStringNotContainsString('alphanumeric', $custom);
});

test('otp gives autofocus to its first box only', function () {
    $html = Blade::render('<tk:otp name="code" autofocus />');
    $grouped = Blade::render('<tk:otp name="code" format="999-999" autofocus />');

    $this->assertSame(1, substr_count($html, 'autofocus='));
    $this->assertSame(1, substr_count($grouped, 'autofocus='));
    $this->assertMatchesRegularExpression('/<input(?=[^>]*autofocus=)(?=[^>]*aria-label="Digit 1 of 6")[^>]*>/', withoutClasses($html));
});

test('otp groups and separator split the inputs', function () {
    $html = withoutClasses(Blade::render('<tk:otp name="code"><tk:otp.group><tk:otp.input /><tk:otp.input /></tk:otp.group><tk:otp.separator /><tk:otp.group><tk:otp.input /></tk:otp.group></tk:otp>'));

    $this->assertSame(3, substr_count($html, 'maxlength="1"'));
    $this->assertMatchesRegularExpression('/<div[^>]*>\s*<input[^>]*maxlength="1"[^>]*>\s*<input[^>]*maxlength="1"[^>]*>\s*<\/div>\s*<p[^>]*aria-hidden="true"[^>]*>\s*—\s*<\/p>\s*<div[^>]*>\s*<input/', $html);
});

test('otp separator takes a custom label', function () {
    $html = withoutClasses(Blade::render('<tk:otp name="code"><tk:otp.input /><tk:otp.separator label="-" /><tk:otp.input /></tk:otp>'));

    $this->assertMatchesRegularExpression('/<p[^>]*aria-hidden="true"[^>]*>\s*-\s*<\/p>/', $html);
    $this->assertStringNotContainsString('—', $html);
});

test('an aria-label names the group and the boxes keep theirs', function () {
    $html = Blade::render('<tk:otp name="code" aria-label="Verification code" />');

    $this->assertMatchesRegularExpression('/role="group"[^>]*aria-label="Verification code"/', withoutClasses($html));
    $this->assertSame(1, substr_count($html, 'aria-label="Verification code"'));
    $this->assertStringContainsString('aria-label="Digit 6 of 6"', $html);
    $this->assertStringNotContainsString('One-time passcode', $html);
});

test('an empty aria-label keeps the group named by the label from the name', function () {
    $html = withoutClasses(Blade::render('<tk:otp name="code" :aria-label="null" />'));

    $this->assertMatchesRegularExpression('/role="group"[^>]*aria-labelledby="tallkit-field-code-label"/', $html);
});

test('the boxes can shrink below their width, so the code fits a narrow screen', function () {
    $html = Blade::render('<tk:otp name="code" format="999-999" />');

    $this->assertMatchesRegularExpression('/<input[^>]*class="[^"]*min-w-0/', $html);
    $this->assertStringContainsString('max-w-full', $html);
    $this->assertMatchesRegularExpression('/class="[^"]*tallkit-field-group[^"]*min-w-0|class="[^"]*min-w-0[^"]*tallkit-field-group/', $html);
});

test('the label is a span that names the group, since a label for can only point at a form control', function () {
    $html = Blade::render('<tk:otp name="code" id="code" label="Code" />');

    $this->assertStringNotContainsString('<label', $html);
    $this->assertMatchesRegularExpression('/<span[^>]*id="code-label"/', $html);
    $this->assertMatchesRegularExpression('/role="group"[^>]*aria-labelledby="code-label"|aria-labelledby="code-label"[^>]*role="group"/s', $html);
});
