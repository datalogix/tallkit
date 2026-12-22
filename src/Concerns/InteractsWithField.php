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
    /**
     * Internal: the props every field declares with ...TALLKit::fieldProps() and forwards to tk:field with
     * withFieldProps() (see shared-props.md); PropsCompiler writes them out as literal keys for Blaze.
     */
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

    /**
     * Internal: the props of the control inside a field (prepend, append, icons, kbd, loading), declared with
     * ...TALLKit::fieldControlProps() and forwarded with withFieldControlProps().
     */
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

    /**
     * Internal: what a field works out from its bag, pulling name, placeholder, bag, invalid and wire-model out of it
     * (a $scope, the view's get_defined_vars(), wins over the bag): [name, the dotted field name, label (from the name
     * when true or null), placeholder (the label when true), invalid (whether it has an error unless given), the
     * Livewire property to wire:model (false when there is none to bind), id]. Also records the field's bag and whether
     * it has an error, for fieldErrorBag() and fieldShowsError().
     */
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

        $label = $label === true || $label === null ? $this->labelFromName($fieldName) : $label;

        $placeholder = $scope['placeholder'] ?? $attributes->pull('placeholder');
        $placeholder = $placeholder === true ? $label : $placeholder;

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
            && $this->inLivewire()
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

    /**
     * Internal: a label from a field or column name, as a field without a label shows it: the last part that isn't an
     * index or *, without an _id (or Id) ending, in words: user_id => "User", items.0.unit_price => "Unit Price",
     * user.name => "Name". The name as given when it has no such part, null when it is blank.
     */
    public function labelFromName(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        $part = collect(explode('.', $name))->reject(fn ($part) => $part === '*' || is_numeric($part))->last();

        return $part ? Str::headline(preg_replace('/(_id|(?<=[a-z])Id)$/', '', $part)) : $name;
    }

    /**
     * Internal: the error bag fieldContext() resolved for the field $id, for its tk:error; null when it used the
     * default.
     */
    public function fieldErrorBag(?string $id): ?string
    {
        return $id !== null ? ($this->state('field-bags')[$id] ?? null) : null;
    }

    /**
     * Internal: the outer corners of the controls in a field group (roundedSize large), for a button, prefix or suffix
     * at either end: the radius the group's row gives its children through --tallkit-group-radius.
     */
    public function fieldGroupRadius(?string $size): string
    {
        return match ($size) {
            'xs', 'sm' => '[--tallkit-group-radius:var(--radius-md)]',
            'xl', '2xl' => '[--tallkit-group-radius:var(--radius-xl)]',
            '3xl' => '[--tallkit-group-radius:var(--radius-2xl)]',
            default => '[--tallkit-group-radius:var(--radius-lg)]',
        };
    }

    /**
     * Internal: keeps the error of a field without a row of its own (no label, prefix...) for the field group around
     * it, which shows the errors of its fields once, under its row. False outside a field group: the field shows it
     * itself.
     */
    public function deferFieldGroupError(?string $id, ?string $name, mixed $size, ComponentAttributeBag $attributes): bool
    {
        if (($scope = $this->scopeData('tallkitFieldGroup')['scope']) === null) {
            return false;
        }

        $groups = $this->state('component-state');
        $groups['field-group-errors|'.$scope] = [
            ...$groups['field-group-errors|'.$scope] ?? [],
            ['id' => $id, 'name' => $name, 'size' => $size, 'attributes' => $attributes],
        ];

        return true;
    }

    /**
     * Internal: the errors deferFieldGroupError() kept for a field group, and forgets them. Runs in group.blade, after
     * its slot.
     */
    public function pullFieldGroupErrors(?int $scope): array
    {
        $groups = $this->state('component-state');
        $key = 'field-group-errors|'.$scope;
        $errors = $groups[$key] ?? [];

        unset($groups[$key]);

        return $errors;
    }

    protected function fieldId(?string $fieldName = null): string
    {
        return $this->stableId('field', $fieldName);
    }

    /**
     * Internal: the old input of a field after a failed validation redirect, else $value. Never for a password or file,
     * nor inside Livewire (which keeps its state); a field sent empty still counts as sent.
     */
    public function fieldOldValue(?string $fieldName, mixed $value = null, ?string $type = null): mixed
    {
        if (blank($fieldName) || in_array($type, ['password', 'file'], true) || ! $this->hasOldInput()) {
            return $value;
        }

        // session()->hasOldInput($key) is false for a field sent empty (null after ConvertEmptyStringsToNull).
        return Arr::has((array) request()->session()->getOldInput(), $fieldName) ? request()->old($fieldName) : $value;
    }

    /**
     * Internal: a date value as a date input writes it ($format, in app.timezone): a DateTimeInterface, a DateRange as
     * [start, end], each item of a list, or a "Y-m-d H..." string read with parseDate(). Anything else as given.
     */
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

    /**
     * Internal: whether a checkbox or radio is checked after a failed validation redirect: its value ("on" by default)
     * is the old input or in it; $checked without old input or inside Livewire.
     */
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
        return ! $this->inLivewire()
            && request()->hasSession()
            && request()->session()->has('_old_input');
    }

    /**
     * Internal: false once fieldContext() found no error (and no error:message) for the field $id, whose tk:error would
     * render nothing; true for an unknown id.
     */
    public function fieldShowsError(?string $id): bool
    {
        return $id === null || ($this->state('field-errors')[$id] ?? true);
    }

    /**
     * Internal: the aria-describedby of a field's control: the ids of its description, help, hint and, when invalid and
     * the error shows, its error (each "{$id}-part"). Null without an id or any of them.
     */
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

        $ids = collect([
            $this->hasContent($description) ? "{$id}-description" : null,
            $this->hasContent($help) ? "{$id}-help" : null,
            $this->hasContent($hint) ? "{$id}-hint" : null,
            $invalid && $showError !== false && $this->fieldShowsError($id) ? "{$id}-error" : null,
        ])->filter();

        return $ids->isNotEmpty() ? $ids->implode(' ') : null;
    }

    /**
     * Internal: the id tk:label gives itself for the control $id (its `for`), for an aria-labelledby; null without an
     * id or when $label, the control's label, is empty.
     */
    public function fieldLabelId(?string $id, mixed $label = true): ?string
    {
        return $id && ($label === true || $this->hasContent($label)) ? "{$id}-label" : null;
    }

    /**
     * Internal: aria-invalid and data-invalid for an invalid control; both null (left out by a merge) when it is valid.
     */
    public function fieldInvalidAttributes(mixed $invalid): array
    {
        return [
            'aria-invalid' => $invalid ? 'true' : null,
            'data-invalid' => $invalid ? true : null,
        ];
    }

    /**
     * Internal: the element around the options of tk:radio.group and tk:checkbox.group in their `cards` and `segmented`
     * variants, styling each option's field from outside, so options written in the slot get it too. The inputs
     * stay native radios and checkboxes: the label covers the tile (a click checks it), and in `segmented` the
     * control is visually hidden but keeps the focus, the arrow keys and its name for screen readers.
     */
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
            ',
            default => null,
        };
    }

    /**
     * Internal: the input type a field name suggests, by its last word ("user_email" => email, "published_at" =>
     * datetime-local, "phone_number" => tel); "text" when none matches.
     */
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

    /**
     * Internal: the mask of an input. A string is a name from tallkit.masks (mask="cpf", any locale's set) or the mask
     * itself. Without one, only for text and tel inputs: a card mask from autocomplete (cc-number, cc-exp, cc-csc),
     * else the mask of the app's locale whose names match the field name or type. Null for mask=false or no match.
     */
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
