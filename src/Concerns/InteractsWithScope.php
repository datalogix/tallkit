<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Mechanisms\ExtendBlade\ExtendBlade;
use TALLKit\View\Compilers\ComponentTagCompiler;
use TALLKit\View\Compilers\PropsCompiler;

trait InteractsWithScope
{
    // The component slots open at this point of the render (ComponentTagCompiler), on Blade and on Blaze alike.
    public static int $slotDepth = 0;

    // Where the last request left it: an exception mid-render leaves it off, harmlessly (only differences count).
    public static int $slotDepthAtRest = 0;

    // In debug, a successful request that leaves it moved means a tag the compiler counted as opened was never closed
    // (or the reverse), which breaks the field group deferral: logged once, never thrown.
    public function checkSlotDepth(bool $failed = false): void
    {
        if (static::$slotDepth !== static::$slotDepthAtRest && ! $failed && config('app.debug')) {
            Log::warning('TALLKit: the component slot depth moved by '.(static::$slotDepth - static::$slotDepthAtRest).' during the request. A component tag was compiled as opened and never closed (or the reverse): clear the compiled views (php artisan view:clear) and, if it persists, report the template.');
        }

        static::$slotDepthAtRest = static::$slotDepth;
    }

    // A job renders from a clean state and gives back the one before it: a sync job runs in the middle of a web
    // render, and a worker's job may throw mid-render. Keyed by the job, since a failed job fires more than one event.
    protected static array $renderStates = [];

    public static function saveRenderState(object $job): void
    {
        static::$renderStates[spl_object_id($job)] = [static::$tagPath, static::$slotDepth, static::$slotDepthAtRest];
        static::resetRenderState();
    }

    public static function restoreRenderState(object $job): void
    {
        if (isset(static::$renderStates[$id = spl_object_id($job)])) {
            [static::$tagPath, static::$slotDepth, static::$slotDepthAtRest] = static::$renderStates[$id];
            unset(static::$renderStates[$id]);
        }
    }

    public static function resetRenderState(): void
    {
        static::$tagPath = [];
        static::$slotDepth = static::$slotDepthAtRest = 0;
    }

    // A new id for each stepper or field group of the request: what one that failed to render left in the state
    // (its steps, its children's errors) is never read by the next.
    public function nextScope(string $scope): int
    {
        $ids = $this->state('scope-ids');
        $id = $ids[$scope] = ($ids[$scope] ?? 0) + 1;
        $this->state('scope-owners')[$scope.'|'.$id] = $this->livewireRenderingId();

        return $id;
    }

    // A Livewire component is a boundary: its fields and steps neither defer to nor count in a group or stepper
    // written in the view that renders it, whose errors and steps belong to another component.
    protected function livewireRenderingId(): ?string
    {
        return $this->isRenderingLivewire() ? ExtendBlade::currentRendering()->getId() : null;
    }

    public function awareDefaults(string $component, array $keys, mixed $attributes = null): mixed
    {
        if ($attributes !== null && ! $attributes instanceof ComponentAttributeBag) {
            return $attributes;
        }

        $attributes ??= new ComponentAttributeBag;
        $defaults = PropsCompiler::defaults($component) + ComponentTagCompiler::awareProps($component);
        $inherited = $this->nestedInOwnKind($component) ? ComponentTagCompiler::NESTED_AWARE_PROPS[$component] : [];
        $missing = [];

        foreach ($keys as $key) {
            if (! $attributes->has($key) && ! $attributes->has(Str::kebab($key)) && ! in_array($key, $inherited, true)) {
                $missing[$key] = $defaults[$key] ?? null;
            }
        }

        // A nested accordion's headings sit one level below the outer ones, unless its tag writes one.
        if ($component === 'accordion' && in_array('level', $inherited, true) && in_array('level', $keys, true)) {
            $outer = $this->scopeData('tallkitAccordion', ['level'])['level'] ?? 2;

            if (is_numeric($outer)) {
                $missing['level'] = min(6, (int) $outer + 1);
            }
        }

        return $missing ? new ($attributes::class)($attributes->getAttributes() + $missing) : $attributes;
    }

    // Through its scope, so an outer one rendered by another Livewire component doesn't count.
    protected function nestedInOwnKind(string $component): bool
    {
        return isset(ComponentTagCompiler::NESTED_AWARE_PROPS[$component])
            && $this->scopeData('tallkit'.Str::studly($component))['scope'] !== null;
    }

    protected function scopeReaders(): array
    {
        // Read for every named field: the engines are looked up once per request.
        return app('tallkit.state')['scope-readers'] ??= [
            ...(app()->bound('blaze.runtime') ? [app('blaze.runtime')->getConsumableData(...)] : []),
            app('view')->getConsumableComponentData(...),
        ];
    }

    public function scopeData(string $scope, array $keys = []): array
    {
        $readers = $this->scopeReaders();

        foreach ($readers as $read) {
            if (($id = $read($scope)) !== null) {
                if (($this->state('scope-owners')[$scope.'|'.$id] ?? null) !== $this->livewireRenderingId()) {
                    return ['scope' => null] + array_fill_keys($keys, null);
                }

                return ['scope' => (int) $id] + array_combine($keys, array_map($read, $keys));
            }
        }

        $values = [];

        foreach ($keys as $key) {
            foreach ($readers as $read) {
                $values[$key] ??= $read($key);
            }
        }

        return ['scope' => null] + $values;
    }

    private function updateScopeState(string $kind, ?int $scope, mixed $default, \Closure $update): mixed
    {
        $state = $this->state('component-state');

        return $state[$kind.'|'.$scope] = $update($state[$kind.'|'.$scope] ?? $default);
    }

    private function pullScopeState(string $kind, ?int $scope, mixed $default): mixed
    {
        $state = $this->state('component-state');
        $value = $state[$kind.'|'.$scope] ?? $default;
        unset($state[$kind.'|'.$scope]);

        return $value;
    }
}
