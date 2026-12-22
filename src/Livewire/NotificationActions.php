<?php

namespace TALLKit\Livewire;

use function Livewire\on;

class NotificationActions
{
    protected const MAX_IDS = 1000;

    protected const ACTIONS = ['notificationMarkAsRead' => 'id', 'notificationMarkAllAsRead' => 'ids', 'notificationDelete' => 'id'];

    /**
     * Internal: lets the browser call the notification macros, which Livewire would refuse (they aren't real methods),
     * after checking their arguments: an id, or a list of at most 1000, and an optional guard name. A component's own
     * method of the same name wins.
     */
    public static function register()
    {
        on('call', function ($component, $method, $params, $componentContext, $returnEarly) {
            if (! array_key_exists($method, static::ACTIONS) || method_exists($component, $method)) {
                return;
            }

            [$first, $guard] = array_pad(array_values($params), 2, null);
            $isId = fn ($id) => is_string($id) || is_int($id);

            $valid = match (static::ACTIONS[$method]) {
                'ids' => $first === null || (
                    is_array($first)
                    && array_is_list($first)
                    && count($first) <= static::MAX_IDS
                    && count($first) === count(array_filter($first, $isId))
                ),
                default => $isId($first),
            };

            if (! $valid || ($guard !== null && ! is_string($guard))) {
                $returnEarly(null);

                return;
            }

            $params = [is_array($first) ? array_map(strval(...), $first) : ($first === null ? null : (string) $first), $guard];

            $returnEarly($component->{$method}(...$params));
        });
    }

    /**
     * Internal: the user whose notifications the macros change: from the component's $notificationGuard when it has
     * one, else $guard. Null for a guard the app doesn't define (it may come from the browser) or a user without
     * notifications().
     */
    public static function user($component, ?string $guard = null)
    {
        // By reflection: Livewire's __get throws for a protected property, and a private one may be on a parent class.
        $class = new \ReflectionObject($component);

        while ($class && ! $class->hasProperty('notificationGuard')) {
            $class = $class->getParentClass();
        }

        $property = $class ? $class->getProperty('notificationGuard') : null;
        $own = $property?->isInitialized($component) ? $property->getValue($component) : null;

        if (is_string($own)) {
            $guard = $own;
        }

        // The guard may come from the browser: auth() throws for one the app does not define.
        if ($guard !== null && ! array_key_exists($guard, (array) config('auth.guards', []))) {
            return null;
        }

        $user = auth($guard)->user();

        return $user && method_exists($user, 'notifications') ? $user : null;
    }
}
