<?php

use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use RectorLaravel\Rector\FuncCall\DispatchNonShouldQueueToDispatchSyncRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withPhpSets()
    ->withComposerBased(laravel: true)
    ->withSkip([
        // Mixin closures run bound to ComponentAttributeBag, not to the mixin class.
        RemoveExtraParametersRector::class => [__DIR__.'/src/View/ComponentAttributeBagMixin.php'],
        // Fires on a local closure named $dispatch.
        DispatchNonShouldQueueToDispatchSyncRector::class => [__DIR__.'/tests/Unit/Concerns/InteractsWithModalTest.php'],
        // The closure is rebound with ->call(), which a first-class callable ignores.
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class => [__DIR__.'/tests/Feature/ServiceProviderTest.php'],
        // The Pest test proxy has no __isset, so ??= would always assign.
        IfToNullCoalescingAssignRector::class => [__DIR__.'/tests/Feature/ServiceProviderTest.php'],
    ]);
