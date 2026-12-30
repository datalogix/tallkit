<?php

namespace TALLKit\Livewire;

use TALLKit\TALLKit;

use function Livewire\on;

class TagPaths
{
    // A component renders from an empty path, as it does alone in an update: the tags of the view that renders it
    // the first time would otherwise change its generated ids on the next request.
    public static function register()
    {
        on('render', function () {
            $outer = TALLKit::$tagPath;
            TALLKit::$tagPath = [];

            return function ($html) use ($outer) {
                TALLKit::$tagPath = $outer;

                return $html;
            };
        });
    }
}
