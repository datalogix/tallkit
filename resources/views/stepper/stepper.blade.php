@props([
    'size' => null,
    'vertical' => null,
    'current' => null,
    'items' => null,
    'iconCompleted' => null,
    'iconActive' => null,
    'color' => null,
    'compact' => null,
])
@php
    $vertical = (bool) $vertical;
    $currentStep = (int) $current;
    $items = collect($items)->filter()->values();
    // Hand-written steps in the slot render before this view, so their count is complete here.
    $totalSteps = $items->count() + TALLKit::resetStepperPosition();
    // Compact: one line ("Step 2 of 5 · Shipping") in place of the steps, always or below a breakpoint.
    [$compactClass, $listClass] = match ($compact) {
        true => ['', 'hidden'],
        'sm' => ['sm:hidden', 'max-sm:hidden'],
        'md' => ['md:hidden', 'max-md:hidden'],
        'lg' => ['lg:hidden', 'max-lg:hidden'],
        'xl' => ['xl:hidden', 'max-xl:hidden'],
        default => [null, null],
    };
    $compactPosition = min(max($currentStep, 1), max($totalSteps, 1));
    $compactLabel = data_get($items->get($compactPosition - 1), 'label');
    $compactText = collect([
        __('Step :current of :total', ['current' => $compactPosition, 'total' => $totalSteps]),
        is_string($compactLabel) && filled($compactLabel) ? TALLKit::translate($compactLabel) : null,
    ])->filter()->join(' · ').($currentStep > $totalSteps ? ' '.__('(completed)') : '');
@endphp
@if ($compactClass !== null)
    <tk:text
        :attributes="$attributes->prefixed('compact:')->dataKey('stepper-compact')->classes('font-medium', $compactClass)"
        :$size
    >
        {{ $compactText }}
    </tk:text>
@endif
<div
    {{
        $attributes
            ->whereDoesntStartWith(['step:', 'line:', 'compact:'])
            ->classes([
                '
                    flex items-start justify-between w-full mx-auto
                    [&>:last-child>[data-tallkit-stepper-line]:last-child]:hidden
                ',
                'inline-flex flex-col' => $vertical,
                // After the display classes, which it replaces when they meet.
                (string) $listClass,
            ])
    }}
    role="list"
>
    @foreach ($items as $index => $step)
        <tk:stepper.step
            :attributes="TALLKit::attributesMerge($attributes->whereStartsWith('line:'), $attributes->prefixed('step:'), TALLKit::attributesFromItem($step))
                ->wireKey(TALLKit::generateId(prefix: 'stepper-step', name: (string) $index))
            "
            :index="$index + 1"
            :total="$totalSteps"
            :status="match (true) { $currentStep === $index + 1 => 'active', $currentStep > $index + 1 => 'completed', default => 'pending' }"
            :$iconCompleted
            :$iconActive
            :$size
            :$vertical
            :$color
        />
    @endforeach

    {{ $slot }}
</div>
