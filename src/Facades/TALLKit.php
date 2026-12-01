<?php

namespace TALLKit\Facades;

use Illuminate\Support\Facades\Facade;

class TALLKit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'tallkit';
    }
}
