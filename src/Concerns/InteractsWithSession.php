<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Facades\Session;
use TALLKit\TALLKit;

trait InteractsWithSession
{
    protected function isSessionStarted(): bool
    {
        return app()->bound('session') && Session::isStarted();
    }

    protected function withTypeProxy(string $target)
    {
        static $parameters = [];

        $names = $parameters[$target] ??= collect((new \ReflectionMethod($this, $target))->getParameters())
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
}
