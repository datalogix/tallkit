<?php

use TALLKit\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

function tags(string $html): string
{
    return preg_replace('/\s+/', ' ', preg_replace('/\sclass="[^"]*"/', '', $html));
}

function withOldInput(array $input): void
{
    $session = app('session.store');
    $session->put('_old_input', $input);
    request()->setLaravelSession($session);
}

// What a false @if leaves in a slot inside Livewire.
const MARKERS = '<!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->';

function withoutClasses(string $html): string
{
    return preg_replace('/\sclass="[^"]*"/', '', $html);
}

// Js::from() escapes non-ASCII text as \u00e1 on Laravel 12, not on 13 (\\u00e1 in JSON inside JSON).
function withoutUnicodeEscapes(string $html): string
{
    return preg_replace_callback('/\\\\+u([0-9a-f]{4})/i', fn (array $match) => mb_chr((int) hexdec($match[1]), 'UTF-8'), $html);
}
