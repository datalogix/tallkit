@aware(['guard'])
@props([
    'unread' => null,
    'read' => null,
    'unreadCount' => 0,
    'size' => null,
    'grouped' => null,
    'compact' => null,
    'tabs' => null,
    'markAll' => null,
    'actions' => false,
    'guard' => null,
    'markAllIds' => null,
])
@if ($tabs !== false)
    <tk:tab.group
        :attributes="$attributes->prefixed('tab-group:')"
        :$size
    >
        <tk:section
            :attributes="$attributes->prefixed('section:')->except('header:class')"
            title="Notifications"
            :size="TALLKit::shiftSize(size: $size)"
            :header:class="TALLKit::classes('p-3 pb-0 items-center', $attributes->get('section:header:class'))"
        >
            <x-slot:actions>
                <tk:tab.tabs
                    :attributes="$attributes->prefixed('tabs:')"
                    :size="TALLKit::shiftSize(size: $size)"
                    variant="segmented"
                >
                    <tk:tab
                        :attributes="$attributes->prefixed('tab-unread:')"
                        label="Unread"
                        :size="TALLKit::shiftSize(size: $size)"
                        variant="segmented"
                        name="unread"
                        :badge="$unreadCount ? (string) min($unreadCount, 99) : null"
                        :badge:size="TALLKit::shiftSize(size: $size)"
                    />
                    <tk:tab
                        :attributes="$attributes->prefixed('tab-read:')"
                        label="Read"
                        :size="TALLKit::shiftSize(size: $size)"
                        variant="segmented"
                        name="read"
                    />
                </tk:tab.tabs>
            </x-slot:actions>

            <tk:tab.panels :attributes="$attributes->prefixed('tab-panels:')">
                <tk:tab.panel
                    :attributes="$attributes->prefixed('tab-panel-unread:')"
                    name="unread"
                >
                    @if ($actions && $unreadCount && $markAll !== false)
                        <div class="-mt-1 flex justify-end px-2 pb-1">
                            <tk:button
                                :attributes="$attributes->prefixed('mark-all:')->withDataKey('notification-mark-all')"
                                label="Mark all as read"
                                :size="TALLKit::shiftSize(size: $size)"
                                action="notificationMarkAllAsRead({{ Js::from($markAllIds) }}{{ $guard ? ', '.Js::from($guard) : '' }})"
                                variant="none"
                            />
                        </div>
                    @endif

                    <tk:notification.list
                        :attributes="$attributes->prefixed('list-unread:')"
                        empty="No new notifications"
                        :$size
                        :items="$unread"
                        :$actions
                        :$grouped
                        :$compact
                    />
                </tk:tab.panel>

                <tk:tab.panel
                    :attributes="$attributes->prefixed('tab-panel-read:')"
                    name="read"
                >
                    <tk:notification.list
                        :attributes="$attributes->prefixed('list-read:')"
                        empty="No read notifications yet"
                        :$size
                        :items="$read"
                        :$actions
                        :$grouped
                        :$compact
                    />
                </tk:tab.panel>
            </tk:tab.panels>
        </tk:section>
    </tk:tab.group>
@else
    <tk:section
        :attributes="$attributes->prefixed('section:')->except('header:class')"
        :size="TALLKit::shiftSize(size: $size)"
        :title="$compact ? null : 'Notifications'"
        :header:class="TALLKit::classes('p-3 pb-0 items-center', $attributes->get('section:header:class'))"
    >
        @if ($actions && $unreadCount && $markAll !== false)
            <div class="-mt-1 flex justify-end px-2 pb-1">
                <tk:button
                    :attributes="$attributes->prefixed('mark-all:')->withDataKey('notification-mark-all')"
                    label="Mark all as read"
                    :size="TALLKit::shiftSize(size: $size)"
                    action="notificationMarkAllAsRead({{ Js::from($markAllIds) }}{{ $guard ? ', '.Js::from($guard) : '' }})"
                    variant="none"
                />
            </div>
        @endif

        <tk:notification.list
            :attributes="$attributes->prefixed('list-unread:')"
            empty="No new notifications"
            :$size
            :items="$unread"
            :$actions
            :$grouped
            :$compact
        />
    </tk:section>
@endif
