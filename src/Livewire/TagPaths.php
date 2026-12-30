<?php

namespace TALLKit\Livewire;

use TALLKit\TALLKit;

use function Livewire\on;

class TagPaths
{
    // A component renders from an empty path, as it does alone in an update: the tags of the view that renders it
    // the first time would otherwise change its generated ids on the next request. An island renders alone in an
    // update too, and goes through renderIsland both then and inside the component's first render.
    public static function register()
    {
        foreach (['render', 'renderIsland'] as $event) {
            on($event, function () {
                $outer = TALLKit::$tagPath;
                TALLKit::$tagPath = [];

                return function ($html = null) use ($outer) {
                    TALLKit::$tagPath = $outer;

                    return $html;
                };
            });
        }
    }
}
