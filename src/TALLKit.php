<?php

namespace TALLKit;

use TALLKit\Assets\AssetManager;
use TALLKit\Concerns\InteractsWithAlert;
use TALLKit\Concerns\InteractsWithAttributes;
use TALLKit\Concerns\InteractsWithAvatar;
use TALLKit\Concerns\InteractsWithColor;
use TALLKit\Concerns\InteractsWithConfirm;
use TALLKit\Concerns\InteractsWithDebug;
use TALLKit\Concerns\InteractsWithDeprecated;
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
use TALLKit\Concerns\InteractsWithText;
use TALLKit\Concerns\InteractsWithTime;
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
    use InteractsWithDebug;
    use InteractsWithDeprecated;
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
    use InteractsWithText;
    use InteractsWithTime;
    use InteractsWithToast;
    use InteractsWithTooltip;
    use InteractsWithUpload;
    use InteractsWithUrl;
    use InteractsWithUser;

    public const PREFIX = 'tallkit';

    public function scripts(?array $options = null): string
    {
        return AssetManager::scripts($options);
    }

    public function classes(...$classes)
    {
        return new ClassBuilder($classes);
    }

    /** @return ($name is 'livewire-queries' ? \WeakMap : \ArrayObject) */
    public function state(string $name): \ArrayObject|\WeakMap
    {
        return app('tallkit.state')[$name] ??= match ($name) {
            'assets' => new \ArrayObject(['scripts' => false, 'components' => false]),
            'livewire-queries' => new \WeakMap,
            default => new \ArrayObject,
        };
    }
}
