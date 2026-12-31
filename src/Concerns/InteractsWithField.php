<?php

namespace TALLKit\Concerns;

use DateTimeInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Livewire\DateRange;

trait InteractsWithField
{
    public function fieldProps(): array
    {
        return [
            'value' => null,
            'id' => null,
            'size' => null,
            'label' => null,
            'labelAppend' => null,
            'labelPrepend' => null,
            'description' => null,
            'help' => null,
            'badge' => null,
            'info' => null,
            'prefix' => null,
            'suffix' => null,
            'showError' => null,
            'color' => null,
            'placeholder' => null,
            'invalid' => null,
            'bag' => null,
            'wireModel' => null,
        ];
    }

    public function fieldControlProps(): array
    {
        return [
            'prepend' => null,
            'append' => null,
            'icon' => null,
            'iconTrailing' => null,
            'kbd' => null,
            'loading' => null,
        ];
    }

    public function fieldContext(
        ComponentAttributeBag $attributes,
        mixed $label = null,
        ?string $id = null,
        array $scope = [],
    ): array {
        $wireModelAttribute = $attributes->whereStartsWith('wire:model')->first();
        $xModel = $attributes->whereStartsWith('x-model')->first();

        $name = $attributes->pull('name', $wireModelAttribute ?? $xModel);
        $fieldName = $name ? $this->errorKey($name) : $name;

        // An empty aria-label or aria-labelledby would leave the control nameless.
        foreach (['aria-label', 'aria-labelledby'] as $key) {
            if ($attributes->has($key) && ! $this->hasContent($attributes->get($key))) {
                $attributes->offsetUnset($key);
            }
        }

        $derivedLabel = $label === true || $label === null ? $this->labelFromName($fieldName) : null;
        // A caller's accessible name would differ from a label made up from the name (WCAG 2.5.3).
        $label = $label === true || ($label === null && ! $this->hasAriaName($attributes))
            ? $derivedLabel
            : $label;

        $placeholder = $scope['placeholder'] ?? $attributes->pull('placeholder');
        $placeholder = $placeholder === true ? ($label ?? $derivedLabel) : $placeholder;

        $bag = $this->errorBagName($scope['bag'] ?? $attributes->pull('bag') ?? $attributes->get('error:bag'));
        // The bag is resolved: without one, hasError() would read the component stacks again.
        $hasError = $name && $this->hasError($name, $bag ?? 'default');
        $invalid = $scope['invalid'] ?? $attributes->pull('invalid', $hasError);

        $autoWireModel = ($scope['wireModel'] ?? $attributes->pull('wire-model')) !== false;
        $wireModel = $autoWireModel
            && ! $wireModelAttribute
            && ! $xModel
            && $fieldName
            && ! Str::contains($fieldName, '*')
            && $this->isRenderingLivewire()
            && $this->isLivewirePropertyBindable($fieldName)
            ? $fieldName
            : false;
        $id ??= $this->fieldId($fieldName ?: null);

        if ($bag !== null) {
            $this->state('field-bags')[$id] = $bag;
        }

        // tk:error renders nothing without a message, so aria-describedby must not point at it.
        $this->state('field-errors')[$id] = $hasError || $this->hasContent($attributes->get('error:message'));

        return [
            $name,
            $fieldName,
            $label,
            $placeholder,
            $invalid,
            $wireModel,
            $id,
        ];
    }

    public function hasAriaName(ComponentAttributeBag $attributes): bool
    {
        return $this->hasContent($attributes->get('aria-label'), $attributes->get('aria-labelledby'));
    }

    public function labelFromName(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        $part = collect(explode('.', $name))->reject(fn ($part) => $part === '*' || is_numeric($part))->last();

        return $part ? Str::headline(preg_replace('/(_id|(?<=[a-z])Id)$/', '', $part)) : $name;
    }

    public function fieldErrorBag(?string $id): ?string
    {
        return $id !== null ? ($this->state('field-bags')[$id] ?? null) : null;
    }

    public function fieldGroupRadius(?string $size): string
    {
        return match ($size) {
            'xs', 'sm' => '[--tallkit-group-radius:var(--radius-md)]',
            'xl', '2xl' => '[--tallkit-group-radius:var(--radius-xl)]',
            '3xl' => '[--tallkit-group-radius:var(--radius-2xl)]',
            default => '[--tallkit-group-radius:var(--radius-lg)]',
        };
    }

    public function deferFieldGroupError(?string $id, ?string $name, mixed $size, ComponentAttributeBag $attributes): bool
    {
        ['scope' => $scope, 'tallkitFieldGroupDepth' => $depth] = $this->scopeData('tallkitFieldGroup', ['tallkitFieldGroupDepth']);

        // Only a field one slot down: in the slot of another component inside the group, it keeps its error.
        if ($scope === null || static::$slotDepth !== (int) $depth + 1) {
            return false;
        }

        $this->updateScopeState('field-group-errors', $scope, [], fn (array $errors) => [
            ...$errors,
            ['id' => $id, 'name' => $name, 'size' => $size, 'attributes' => $attributes],
        ]);

        return true;
    }

    // Without a scope (a view of v1.3 or earlier), the nearest field group's, which is what its view passes.
    public function pullFieldGroupErrors(?int $scope = null): array
    {
        $scope ??= $this->scopeData('tallkitFieldGroup')['scope'];

        return $this->pullScopeState('field-group-errors', $scope, []);
    }

    protected function fieldId(?string $fieldName = null): string
    {
        return $this->stableId('field', $fieldName);
    }

    public function fieldOldValue(?string $fieldName, mixed $value = null, ?string $type = null): mixed
    {
        if (blank($fieldName) || in_array($type, ['password', 'file'], true) || ! $this->hasOldInput()) {
            return $value;
        }

        // session()->hasOldInput($key) is false for a field sent empty (null after ConvertEmptyStringsToNull).
        return Arr::has((array) request()->session()->getOldInput(), $fieldName) ? request()->old($fieldName) : $value;
    }

    public function fieldDateValue(mixed $value, string $format = 'Y-m-d'): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => Carbon::instance($value)->setTimezone(config('app.timezone'))->format($format),
            $value instanceof DateRange => [
                'start' => $value->start()?->format($format),
                'end' => $value->end()?->format($format),
            ],
            is_iterable($value) => collect($value)->map(fn ($item) => $this->fieldDateValue($item, $format))->all(),
            is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d/', $value) => $this->parseDate($value)?->setTimezone(config('app.timezone'))->format($format) ?? $value,
            default => $value,
        };
    }

    public function fieldOldChecked(?string $fieldName, bool $checked, mixed $value = null): bool
    {
        if (blank($fieldName) || ! $this->hasOldInput()) {
            return $checked;
        }

        $old = request()->old($fieldName);
        $sent = (string) ($value ?? 'on');

        return is_array($old)
            ? in_array($sent, array_map(fn ($item) => is_scalar($item) ? (string) $item : null, $old), true)
            : $old !== null && (string) $old === $sent;
    }

    protected function hasOldInput(): bool
    {
        return ! $this->isRenderingLivewire()
            && request()->hasSession()
            && request()->session()->has('_old_input');
    }

    public function fieldShowsError(?string $id): bool
    {
        return $id === null || ($this->state('field-errors')[$id] ?? true);
    }

    public function fieldDescribedBy(
        ?string $id,
        mixed $description = null,
        mixed $help = null,
        mixed $invalid = null,
        mixed $showError = null,
        mixed $hint = null,
    ): ?string {
        if (! $id) {
            return null;
        }

        return $this->describedBy(
            $this->hasContent($description) ? "{$id}-description" : null,
            $this->hasContent($help) ? "{$id}-help" : null,
            $this->hasContent($hint) ? "{$id}-hint" : null,
            $invalid && $showError !== false && $this->fieldShowsError($id) ? "{$id}-error" : null,
        );
    }

    public function fieldLabelId(?string $id, mixed $label = true): ?string
    {
        return $id && ($label === true || $this->hasContent($label)) ? "{$id}-label" : null;
    }

    public function fieldRequiredMessage(bool $required): array
    {
        // On the control, which a Livewire update changes: the script checks it, or a proxy input for a button.
        return $required ? [$this->dataKey('required-message') => __('Fill in this field.')] : [];
    }

    public function fieldInvalidAttributes(mixed $invalid): array
    {
        return [
            'aria-invalid' => $invalid ? 'true' : null,
            'data-invalid' => $invalid ? true : null,
        ];
    }

    // Consecutive ungrouped options form one segment, a group another: a variant wraps each, its heading outside.
    public function choiceSegments(array $options): array
    {
        $segments = [];

        foreach ($options as $value => $label) {
            if (is_array($label)) {
                $segments[] = ['heading' => $value, 'options' => $label];

                continue;
            }

            if ($segments === [] || $segments[array_key_last($segments)]['heading'] !== null) {
                $segments[] = ['heading' => null, 'options' => []];
            }

            $segments[array_key_last($segments)]['options'][$value] = $label;
        }

        return $segments;
    }

    public function choiceGroupClasses(?string $variant): ?string
    {
        return match ($variant) {
            'cards' => '
                grid gap-2 [&_[data-tallkit-field]]:mb-0!
                [&_[data-tallkit-field]]:relative [&_[data-tallkit-field]]:p-4 [&_[data-tallkit-field]]:rounded-lg
                [&_[data-tallkit-field]]:border [&_[data-tallkit-field]]:border-zinc-200 dark:[&_[data-tallkit-field]]:border-white/10
                [&_[data-tallkit-field]]:bg-white dark:[&_[data-tallkit-field]]:bg-white/5 [&_[data-tallkit-field]]:transition-colors
                [&_[data-tallkit-field]:hover]:border-zinc-300 dark:[&_[data-tallkit-field]:hover]:border-white/20
                [&_[data-tallkit-field]:has(:checked)]:border-zinc-800 dark:[&_[data-tallkit-field]:has(:checked)]:border-white
                [&_[data-tallkit-field]:has(:checked)]:bg-zinc-50 dark:[&_[data-tallkit-field]:has(:checked)]:bg-white/10
                [&_[data-tallkit-field]:has(:disabled)]:opacity-60
                [&_[data-tallkit-field]>[data-tallkit-label]]:after:absolute [&_[data-tallkit-field]>[data-tallkit-label]]:after:inset-0
                [&_[data-tallkit-field]>[data-tallkit-label]]:after:rounded-[inherit]
                [&_[data-tallkit-field]>[data-tallkit-label]]:cursor-pointer
                [&_[data-tallkit-field]:has(:disabled)>[data-tallkit-label]]:cursor-default
            ',
            'segmented' => '
                inline-flex flex-wrap gap-1 p-1 rounded-lg bg-zinc-800/10 dark:bg-white/10 [&_[data-tallkit-field]]:mb-0!
                [&_[data-tallkit-field]]:relative [&_[data-tallkit-control]]:sr-only
                [&_[data-tallkit-field]>[data-tallkit-label]]:px-3 [&_[data-tallkit-field]>[data-tallkit-label]]:py-1
                [&_[data-tallkit-field]>[data-tallkit-label]]:rounded-md [&_[data-tallkit-field]>[data-tallkit-label]]:transition-colors
                [&_[data-tallkit-field]:hover>[data-tallkit-label]]:bg-white/50 dark:[&_[data-tallkit-field]:hover>[data-tallkit-label]]:bg-white/10
                [&_[data-tallkit-field]:has(:checked)>[data-tallkit-label]]:bg-white dark:[&_[data-tallkit-field]:has(:checked)>[data-tallkit-label]]:bg-white/20
                [&_[data-tallkit-field]:has(:checked)>[data-tallkit-label]]:shadow-xs
                [&_[data-tallkit-field]:has(:focus-visible)>[data-tallkit-label]]:outline-2
                [&_[data-tallkit-field]:has(:focus-visible)>[data-tallkit-label]]:outline-offset-1
                [&_[data-tallkit-field]:has(:focus-visible)>[data-tallkit-label]]:outline-zinc-800
                dark:[&_[data-tallkit-field]:has(:focus-visible)>[data-tallkit-label]]:outline-white
                [&_[data-tallkit-field]:has(:disabled)]:opacity-60
                [&_[data-tallkit-field]>[data-tallkit-label]]:cursor-pointer
                [&_[data-tallkit-field]:has(:disabled)>[data-tallkit-label]]:cursor-default
            ',
            default => null,
        };
    }

    public function fieldType(?string $name = null): string
    {
        if (blank($name)) {
            return 'text';
        }

        $types = [
            'color' => ['color'],
            'datetime-local' => ['datetime', 'date_time', '_at'],
            'date' => ['date', 'birthdate', '_on'],
            'email' => ['email'],
            'url' => ['url', 'website', 'youtube', 'vimeo', 'facebook', 'twitter', 'instagram', 'linkedin'],
            'file' => ['image', 'picture', 'photo', 'logo', 'background', 'audio', 'video', 'file'],
            'password' => ['password', 'password_confirmation'],
            'time' => ['time', 'hour'],
            'tel' => ['phone', 'telephone', 'cellphone', 'mobile', 'whatsapp'],
        ];

        foreach ($types as $type => $names) {
            if ($this->fieldNameMatches($name, $names)) {
                return $type;
            }
        }

        return 'text';
    }

    protected function fieldNameMatches(?string $name, array $needles): bool
    {
        if (blank($name)) {
            return false;
        }

        $words = $this->fieldNameWords($name);
        // The last word names the field; a trailing qualifier (phone_number, email_address) is skipped, but not a word
        // after it (phone_country_code, email_verified_at).
        $base = preg_replace('/_(number|address|link|path)_$/', '_', $words);

        foreach ($needles as $needle) {
            $needle = $this->fieldNameWords($needle);

            if (str_ends_with($words, $needle) || str_ends_with($base, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function fieldNameWords(string $name): string
    {
        static $memo = [];

        if (isset($memo[$name])) {
            return $memo[$name];
        }

        if (count($memo) >= 1000) {
            $memo = [];
        }

        $words = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name);
        $words = array_filter(preg_split('/[^a-z0-9]+/', Str::lower($words)), fn ($word) => $word !== '');

        return $memo[$name] = '_'.implode('_', $words).'_';
    }

    protected function fieldMasks(bool $all = false): array
    {
        $masks = (array) config('tallkit.masks', []);

        // By the value, not the key: a mask like "aaa-9999" looks like a locale.
        if (! is_array($first = reset($masks)) || array_is_list($first)) {
            return $all ? [$masks] : $masks;
        }

        if ($all) {
            return array_values(array_map(fn ($set) => (array) $set, $masks));
        }

        static $memo = null;

        $locale = $this->resolveLocale();

        if ($memo === null || $memo[0] !== $masks || $memo[1] !== $locale) {
            $sets = collect($masks)->mapWithKeys(fn ($set, $key) => [$this->resolveLocale($key) => (array) $set]);
            $memo = [$masks, $locale, $sets[$locale] ?? $sets[Str::before($locale, '-')] ?? []];
        }

        return $memo[2];
    }

    public function fieldMask(
        ?string $name = null,
        null|string|bool $mask = null,
        ?string $type = null,
        ?string $autocomplete = null,
    ): ?string {
        if ($mask === false) {
            return null;
        }

        $masks = $this->fieldMasks();

        if (is_string($mask)) {
            foreach ([$masks, ...$this->fieldMasks(all: true)] as $set) {
                foreach ($set as $maskValue => $names) {
                    if ($this->fieldNameMatches($mask, $names)) {
                        return (string) $maskValue;
                    }
                }
            }

            return $mask;
        }

        if (! in_array($type, ['text', 'tel'], true)) {
            return null;
        }

        $tokens = preg_split('/\s+/', (string) $autocomplete);

        foreach (['cc-number' => '9999 9999 9999 9999 999', 'cc-exp' => '99/99', 'cc-csc' => '9999'] as $token => $cardMask) {
            if (in_array($token, $tokens, true)) {
                return $cardMask;
            }
        }

        foreach ($masks as $maskValue => $names) {
            if ($this->fieldNameMatches($name, $names) || $this->fieldNameMatches($type, $names)) {
                return (string) $maskValue;
            }
        }

        return null;
    }
}
