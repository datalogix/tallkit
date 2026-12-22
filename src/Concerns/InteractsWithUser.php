<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;

trait InteractsWithUser
{
    /**
     * Internal: pulls guard, user, name, email and username from the bag and gives [$user, $name, $email, $username].
     * Without a user attribute (and none of the three texts), the logged-in user of the guard; a user given as null
     * stays null. A text attribute beats the user's field.
     */
    public function userContext(ComponentAttributeBag $attributes): array
    {
        $guard = $attributes->pull('guard');
        // A user passed as null (a post without author) must not fall back to the logged-in one.
        $user = $attributes->has('user')
            ? $attributes->pull('user')
            : ($attributes->hasAny(['name', 'email', 'username']) ? null : auth($guard)->user());
        // Not props, so they arrive escaped: decode only what e() produced, never the model's value.
        $decode = fn ($value) => is_string($value) && e($candidate = htmlspecialchars_decode($value, ENT_QUOTES)) === $value ? $candidate : $value;
        $pick = fn ($key) => $attributes->has($key) ? $decode($attributes->pull($key)) : data_get($user, $key);

        return [$user, $pick('name'), $pick('email'), $pick('username')];
    }
}
