<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Livewire\NotificationActions;

class NotificationMixin
{
    /**
     * $this->notificationMarkAsRead($id, $guard): marks the user's unread notification $id as read. Callable from the
     * browser (NotificationActions checks the arguments); does nothing without a user that has notifications.
     */
    public function notificationMarkAsRead()
    {
        return function (string $id, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->notifications()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        };
    }

    /**
     * $this->notificationMarkAllAsRead($ids, $guard): marks the user's unread notifications as read, only those in $ids
     * when given.
     */
    public function notificationMarkAllAsRead()
    {
        return function (?array $ids = null, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->unreadNotifications()
                ->when($ids !== null, fn ($query) => $query->whereKey($ids))
                ->update(['read_at' => now()]);
        };
    }

    /**
     * $this->notificationDelete($id, $guard): deletes the user's notification $id, only once it is read.
     */
    public function notificationDelete()
    {
        return function (string $id, ?string $guard = null) {
            NotificationActions::user($this, $guard)?->notifications()->whereKey($id)->whereNotNull('read_at')->delete();
        };
    }
}
