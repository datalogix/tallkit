<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

trait InteractsWithAvatar
{
    /**
     * Internal: the picture of an email or username for tk:avatar: a URL as given; otherwise, with
     * tallkit.avatar.unavatar on, the unavatar.io URL cached for $ttl seconds (30 days by default). A value not cached
     * yet is null for this request: the lookup runs after the response (deferred, 10 at a time) and the next request
     * has it. Null without the setting, which sends the value to a third party.
     */
    public function avatarUrl(?string $value, ?int $ttl = null): ?string
    {
        if (! $value) {
            return null;
        }

        // Str::isUrl() runs a long regex: a URL always holds "://", an email or a username never does.
        if (str_contains($value, '://') && Str::isUrl($value)) {
            return $value;
        }

        // Sends the email/username to unavatar.io, a third party.
        if (! config('tallkit.avatar.unavatar', false)) {
            return null;
        }

        $hash = hash('xxh128', $value);
        $avatars = $this->state('avatars');

        if ($avatars->offsetExists($hash)) {
            return $avatars[$hash];
        }

        $store = Cache::store();
        $key = $this->storageKey('avatar', $hash);
        $cached = $store->get($key);

        if ($cached !== null) {
            return $avatars[$hash] = $cached !== '' ? $cached : null;
        }

        $avatars[$hash] = null;

        if ($store->add($this->storageKey('avatar', 'pending', $hash), true, 60)) {
            $lookups = $this->state('avatar-lookups');

            if (! count($lookups)) {
                defer(fn () => $this->runAvatarLookups($store, $lookups));
            }

            $lookups[$key] = [$value, $ttl];
        }

        return null;
    }

    protected function runAvatarLookups(Repository $store, \ArrayObject $lookups): void
    {
        foreach (array_chunk($lookups->getArrayCopy(), 10, true) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($key) => $pool->as($key)->connectTimeout(2)->timeout(3)
                    ->get('https://unavatar.io/'.rawurlencode($chunk[$key][0]).'?json'),
                array_keys($chunk),
            ));

            foreach ($chunk as $key => [$value, $ttl]) {
                [$url, $answered] = $this->avatarFromResponse($responses[$key] ?? null);

                $store->put($key, $url ?? '', $answered ? ($ttl ?? 60 * 60 * 24 * 30) : 60 * 60);
            }
        }

        $lookups->exchangeArray([]);
    }

    protected function avatarFromResponse(mixed $response): array
    {
        if (! $response instanceof Response) {
            if ($response instanceof \Throwable) {
                report($response);
            }

            return [null, false];
        }

        if ($response->notFound()) {
            return [null, true];
        }

        if (! $response->successful()) {
            return [null, false];
        }

        $url = (string) $response->json('url');

        return [$url !== '' && ! Str::contains($url, 'fallback', true) ? $url : null, true];
    }

    /**
     * Internal: up to two initials of a name, email (the part before @) or username: the first and last word's, one
     * with $singleInitials, or a single word's first two letters ("Jo"). Null when there are no letters or digits.
     */
    public function avatarInitials(?string $value, ?bool $singleInitials = null): ?string
    {
        $value = Str::contains((string) $value, '@') ? Str::of($value)->before('@')->replace(['.', '_', '-'], ' ') : $value;
        $parts = Str::of($value)->title()->ucsplit()
            // A second "initial" taken from o'neil would be the apostrophe.
            ->map(fn ($part) => preg_replace('/[^\p{L}\p{N}]+/u', '', $part))->filter()->values();

        if ($parts->isEmpty()) {
            return null;
        }

        $first = $parts[0];

        if ($singleInitials || ($parts->count() === 1 && mb_strlen($first) === 1)) {
            return mb_strtoupper(mb_substr($first, 0, 1));
        }

        if ($parts->count() > 1) {
            return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($parts->last(), 0, 1));
        }

        return mb_strtoupper(mb_substr($first, 0, 1)).mb_strtolower(mb_substr($first, 1, 1));
    }
}
