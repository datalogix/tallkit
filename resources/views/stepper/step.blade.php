@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'vertical' => null,
    'index' => null,
    'total' => null,
    'status' => null,
    'color' => null,
    'icon' => null,
    'iconCompleted' => null,
    'iconActive' => null,
    'label' => null,
])
@php
    if ($index === null) {
        // Read from the nearest stepper: aware would climb to an outer stepper when the inner one omits them.
        $stepper = TALLKit::stepperData();
        // What @aware does, read from Blade's component stack: under Blaze, @aware only reads Blaze's own stack, which the
        // stepper (kept on Blade) is not on.
        $size ??= app('view')->getConsumableComponentData('size');
        $vertical ??= app('view')->getConsumableComponentData('vertical');
        $current = (int) ($stepper['current'] ?? 0);
        $position = TALLKit::advanceStepperPosition() + collect($stepper['items'] ?? null)->filter()->count();
        $status ??= match (true) {
            $position < $current => 'completed',
            $position === $current => 'active',
            default => 'pending',
        };
        // The stepper's compact line names the step in progress, and it renders after its steps.
        TALLKit::recordStepperStatus(position: $position, status: $status, label: $label);
    }

    $stepState = __(match ($status) {
        'completed' => '(completed)',
        'active' => '(current)',
        default => '(pending)',
    });

    $vertical = (bool) $vertical;
    $iconClass = TALLKit::classes(
        '
            flex items-center justify-center shrink-0
            rounded-full border-2
        ',
        TALLKit::widthHeight(size: $size, mode: 'large'),
        match ($status) {
            'completed' => match ($color) {
                'accent' => 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]',
                default => TALLKit::isColor($color)
                    ? TALLKit::background(color: $color).' '.TALLKit::border(color: $color)
                    : 'border-zinc-900 dark:border-white bg-zinc-900 dark:bg-white text-white dark:text-zinc-900',
            },
            'active' => match ($color) {
                'accent' => 'border-[var(--color-accent)]',
                default => TALLKit::border(color: $color) ?? 'border-zinc-900 dark:border-white',
            },
            default => match ($color) {
                'accent' => 'border-[var(--color-accent)]/30',
                default => 'border-zinc-200 dark:border-zinc-600 bg-transparent',
            }
        },
    );
@endphp
<div
    role="listitem"
    class="contents"
>
    @if ($index && $total)
        <span class="sr-only">{{ __('Step :current of :total', ['current' => $index, 'total' => $total]) }}:</span>
    @endif
    <tk:element
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['current', 'as'])->whereDoesntStartWith(['icon:', 'bullet:', 'line:'])
            ->classes([
                '
                    flex flex-col items-center gap-2
                    text-center font-medium
                    text-zinc-900 dark:text-white
                ',
                'flex-row' => $vertical,
                TALLKit::fontSize(size: $size),
            ])
            ->merge([TALLKit::dataKey('stepper-step') => true])
        "
        :data-status="$status ?? 'pending'"
        :content:class="match ($status) {
            'completed' => 'opacity-100',
            'active' => 'opacity-100',
            default => 'opacity-75',
        }"
        :current="$status === 'active' ? 'step' : false"
        :icon:class="$iconClass"
        :$label
        as="div"
    >
        <x-slot:icon>
            @if ($icon || ($status === 'completed' && $iconCompleted) || ($status === 'active' && $iconActive))
                <tk:icon
                    :attributes="$attributes->prefixed('icon:')"
                    size="sm"
                    :icon="match ($status) {
                        'completed' => $iconCompleted,
                        'active' => $iconActive,
                        default => $icon,
                    } ?? $icon"
                />
            @elseif ($index)
                {{ $index }}
            @else
                <span
                    {{
                        $attributes->prefixed('bullet:')->classes(
                            ['bg-current rounded-full', 'invisible' => $status === 'pending'],
                            TALLKit::widthHeight(size: $size, mode: 'smallest'),
                        )
                    }}
                ></span>
            @endif
        </x-slot:icon>
    </tk:element>
    <span class="sr-only">{{ $stepState }}</span>

    @if ($slot->hasActualContent())
        <tk:stepper.line
            :attributes="$attributes->prefixed('line:')
                ->classes(match ($status) {
                    'completed' => match ($color) {
                        'accent' => 'bg-[var(--color-accent)]',
                        default => TALLKit::background(color: $color) ?? 'bg-zinc-900 dark:bg-white',
                    },
                    default => '',
                }, 'py-2')
            "
            :$size
            :$vertical
        />
    @endif

    {{ $slot }}

    <tk:stepper.line
        :attributes="$attributes->prefixed('line:')
            ->classes([
                'py-2' => $slot->hasActualContent(),
                match ($status) {
                    'completed' => match ($color) {
                        'accent' => 'bg-[var(--color-accent)]',
                        default => TALLKit::background(color: $color) ?? 'bg-zinc-900 dark:bg-white',
                    },
                    default => '',
                }
            ])
        "
        :$size
        :$vertical
    />
</div>
