@props([
    'size' => null,
    'vertical' => null,
    'current' => null,
    'items' => null,
    'iconCompleted' => null,
    'iconActive' => null,
    'color' => null,
])
@php
    $vertical = (bool) $vertical;
    $currentStep = (int) $current;
    $items = collect($items)->filter()->values();
    // Hand-written steps in the slot render before this view, so their count is complete here.
    $totalSteps = $items->count() + TALLKit::resetStepperPosition();
@endphp
<div
    {{
        $attributes
            ->whereDoesntStartWith(['step:', 'line:'])
            ->classes([
                '
                    flex items-start justify-between w-full mx-auto
                    [&>:last-child>[data-tallkit-stepper-line]:last-child]:hidden
                ',
                'inline-flex flex-col' => $vertical,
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
