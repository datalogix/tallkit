<?php

namespace TALLKit;

use Illuminate\Support\Facades\Session;
use Illuminate\View\ComponentSlot;
use TALLKit\Assets\AssetManager;
use TALLKit\Concerns\InteractsWithAlert;
use TALLKit\Concerns\InteractsWithAttributes;
use TALLKit\Concerns\InteractsWithAvatar;
use TALLKit\Concerns\InteractsWithColor;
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
use TALLKit\Concerns\InteractsWithOptions;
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
    use InteractsWithOptions;
    use InteractsWithSize;
    use InteractsWithStepper;
    use InteractsWithTable;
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

    protected function isSessionStarted(): bool
    {
        return app()->bound('session') && Session::isStarted();
    }

    protected function withTypeProxy(string $target)
    {
        $names = collect((new \ReflectionMethod($this, $target))->getParameters())
            ->map(fn (\ReflectionParameter $parameter) => $parameter->getName())
            ->reject(fn (string $name) => $name === 'type')
            ->sortBy(fn (string $name) => match ($name) {
                'message' => 0,
                'title' => 1,
                default => 2,
            })
            ->values()
            ->all();

        return new class($this, $target, $names)
        {
            public function __construct(
                protected TALLKit $tallkit,
                protected string $target,
                protected array $names,
            ) {}

            public function __call(string $method, array $arguments)
            {
                if ($this->target === 'toast' && $method === 'close') {
                    return (fn () => $this->toastClose(...$arguments))->call($this->tallkit);
                }

                $named = ['type' => $method];

                foreach ($arguments as $key => $value) {
                    if (is_int($key) && ! isset($this->names[$key])) {
                        throw new \ArgumentCountError("Too many arguments to {$this->target}()->{$method}(): it takes at most ".\count($this->names).'.');
                    }

                    $named[is_int($key) ? $this->names[$key] : $key] = $value;
                }

                return $this->tallkit->{$this->target}(...$named);
            }
        };
    }

    public function isSlot(mixed $slot): bool
    {
        return $slot instanceof ComponentSlot;
    }

    public function hasContent($value): bool
    {
        return $this->isSlot($value) ? $value->hasActualContent() : $value !== false && filled($value);
    }
}
