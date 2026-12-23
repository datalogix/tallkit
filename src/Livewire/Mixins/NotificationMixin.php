<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Livewire\NotificationActions;

class NotificationMixin
{
    public function notificationMarkAsRead()
    {
        return function (string $id, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->notifications()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        };
    }

    public function notificationMarkAllAsRead()
    {
        return function (?array $ids = null, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->unreadNotifications()
                ->when($ids !== null, fn ($query) => $query->whereKey($ids))
                ->update(['read_at' => now()]);
        };
    }

    public function notificationDelete()
    {
        return function (string $id, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->notifications()->whereKey($id)->whereNotNull('read_at')->delete();
        };
    }
}
