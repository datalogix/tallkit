<?php

namespace TALLKit;

use TALLKit\Assets\AssetManager;
use TALLKit\Concerns\InteractsWithAlert;
use TALLKit\Concerns\InteractsWithAttributes;
use TALLKit\Concerns\InteractsWithAvatar;
use TALLKit\Concerns\InteractsWithColor;
use TALLKit\Concerns\InteractsWithConfirm;
use TALLKit\Concerns\InteractsWithEditor;
use TALLKit\Concerns\InteractsWithElement;
use TALLKit\Concerns\InteractsWithErrorBags;
use TALLKit\Concerns\InteractsWithField;
use TALLKit\Concerns\InteractsWithIcon;
use TALLKit\Concerns\InteractsWithKeyboard;
use TALLKit\Concerns\InteractsWithLivewire;
use TALLKit\Concerns\InteractsWithLocale;
use TALLKit\Concerns\InteractsWithModal;
use TALLKit\Concerns\InteractsWithNaming;
use TALLKit\Concerns\InteractsWithNumber;
use TALLKit\Concerns\InteractsWithOptions;
use TALLKit\Concerns\InteractsWithPagination;
use TALLKit\Concerns\InteractsWithScope;
use TALLKit\Concerns\InteractsWithSession;
use TALLKit\Concerns\InteractsWithSize;
use TALLKit\Concerns\InteractsWithStepper;
use TALLKit\Concerns\InteractsWithTable;
use TALLKit\Concerns\InteractsWithToast;
use TALLKit\Concerns\InteractsWithTooltip;
use TALLKit\Concerns\InteractsWithUpload;
use TALLKit\Concerns\InteractsWithUrl;
use TALLKit\Concerns\InteractsWithUser;
use TALLKit\View\ClassBuilder;

class TALLKit
{
    use InteractsWithAlert;
    use InteractsWithAttributes;
    use InteractsWithAvatar;
    use InteractsWithColor;
    use InteractsWithConfirm;
    use InteractsWithEditor;
    use InteractsWithElement;
    use InteractsWithErrorBags;
    use InteractsWithField;
    use InteractsWithIcon;
    use InteractsWithKeyboard;
    use InteractsWithLivewire;
    use InteractsWithLocale;
    use InteractsWithModal;
    use InteractsWithNaming;
    use InteractsWithNumber;
    use InteractsWithOptions;
    use InteractsWithPagination;
    use InteractsWithScope;
    use InteractsWithSession;
    use InteractsWithSize;
    use InteractsWithStepper;
    use InteractsWithTable;
    use InteractsWithToast;
    use InteractsWithTooltip;
    use InteractsWithUpload;
    use InteractsWithUrl;
    use InteractsWithUser;

    public const PREFIX = 'tallkit';

    /**
     * Internal: the <script> tag of the package's JavaScript, as @tallkitScripts writes it (see
     * AssetManager::scripts()); marks the request so the tag isn't injected again.
     */
    public function scripts(?array $options = null): string
    {
        return AssetManager::scripts($options);
    }

    /**
     * Internal: a ClassBuilder over the given classes (strings, lists, or ['class' => $condition] maps), for views that
     * build a class list step by step; cast to a string, the names are split and deduplicated, not merged with
     * tailwind-merge.
     */
    public function classes(...$classes)
    {
        return new ClassBuilder($classes);
    }

    /**
     * Internal: a request-scoped store of the package (ids, field bags, lookups, the assets flags), created on first
     * use in the tallkit.state binding, which Octane and queue workers flush between requests and AssetInjector forgets
     * after each response.
     *
     * @return ($name is 'livewire-queries' ? \WeakMap : \ArrayObject)
     */
    public function state(string $name): \ArrayObject|\WeakMap
    {
        return app('tallkit.state')[$name] ??= match ($name) {
            'assets' => new \ArrayObject(['scripts' => false, 'components' => false]),
            'livewire-queries' => new \WeakMap,
            default => new \ArrayObject,
        };
    }
}
