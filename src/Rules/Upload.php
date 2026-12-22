<?php

namespace TALLKit\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator as ValidationValidator;
use TALLKit\Facades\TALLKit;

class Upload implements ValidationRule, ValidatorAwareRule
{
    protected ?ValidationValidator $validator = null;

    /**
     * $rules must hold a mimes: or mimetypes: rule as its own item (they check the content); $original is the field's
     * stored value (paths, not a boolean), so those paths pass without a file. $type and $maxSize narrow the size
     * limit, as TALLKit::uploadMaxSize() reads them.
     */
    public function __construct(
        protected array $rules,
        protected mixed $original = null,
        protected ?string $disk = null,
        protected ?string $type = null,
        protected ?int $maxSize = null,
    ) {
        // "mimes" and "mimetypes" check the content and block a .php; "extensions" trusts the client's file name.
        if (! collect($rules)->contains(fn ($rule) => is_string($rule) && Str::startsWith($rule, ['mimes:', 'mimetypes:']))) {
            throw new \InvalidArgumentException('The upload rule needs a "mimes" or "mimetypes" rule as its own array item.');
        }

        // The field's original value, not a directory like tk:upload's "stored" prop.
        if (is_bool($original)) {
            throw new \InvalidArgumentException('The upload rule takes the original paths, not a boolean.');
        }
    }

    /**
     * Gives the outer validator, whose custom messages and attribute names the inner check uses.
     */
    public function setValidator($validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    /**
     * Passes a path already stored for this field ($original on $disk); validates a new file with $rules plus the size
     * limit, and anything else as a file, under the attribute's displayable name.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && TALLKit::isUploadStored($value, $this->original, $this->disk)) {
            return;
        }

        $rules = $value instanceof UploadedFile
            ? [...$this->rules, 'max:'.TALLKit::uploadMaxSize($this->type ?? TALLKit::uploadTypeOfFile($value), $this->maxSize)]
            : ['file'];

        $check = Validator::make(
            // As null: the inner validator would skip an empty string instead of failing it.
            Arr::undot([$attribute => $value === '' ? null : $value]),
            [$attribute => $rules],
            $this->validator->customMessages ?? [],
            [$attribute => $this->attributeName($attribute)],
        );

        if ($check->fails()) {
            $fail($check->errors()->first($attribute));
        }
    }

    protected function attributeName(string $attribute): string
    {
        $named = $this->validator?->getDisplayableAttribute($attribute) ?? str_replace('_', ' ', Str::snake($attribute));

        if (! preg_match('/\.\d+(\.|$)/', $attribute)) {
            return $named;
        }

        // A name given for "photos.*" or "photos.0" is kept; otherwise "photos.0" reads as "photos".
        if (! in_array($named, [$attribute, str_replace('_', ' ', $attribute), str_replace('_', ' ', Str::snake($attribute))], true)) {
            return $named;
        }

        $parent = preg_replace('/\.\d+(?=\.|$)/', '', $attribute);
        $parentNamed = $this->validator?->getDisplayableAttribute($parent);

        if ($parentNamed !== null && ! in_array($parentNamed, [$parent, str_replace('_', ' ', $parent), str_replace('_', ' ', Str::snake($parent))], true)) {
            return $parentNamed;
        }

        $parts = array_filter(explode('.', $attribute), fn ($part) => ! ctype_digit($part));
        $last = (string) end($parts);

        return $this->validator?->getDisplayableAttribute($last) ?? str_replace('_', ' ', Str::snake($last));
    }
}
