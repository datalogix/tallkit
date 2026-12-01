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
