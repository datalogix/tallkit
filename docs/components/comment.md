# Comment

A comment in a thread: the author's photo or initials, their name, a note such as their role, and when they wrote it, the text with its line breaks, and actions under it. `tk:comment.group` stacks the comments of a thread and puts the reply form under them. Use it for the comments of a document or a request; for a history of events, use [Timeline](timeline.md).

```
tk:comment.group
├── tk:comment ...
└── reply slot
```

## Usage

```blade
<tk:comment
    author="Ana Souza"
    meta="team"
    :time="now()->subHour()"
    avatar="https://i.pravatar.cc/80?img=5"
>
    Sent the new layout.
    Can you check the menu?
</tk:comment>
```

Ana's photo on the left. Beside it, "**Ana Souza** · team 1 hour ago", with the name in bold and the rest muted, and the text under it on two lines, as written.

### A thread with a reply form

```blade
<tk:comment.group aria-label="Comments">
    @foreach ($comments as $index => $comment)
        <tk:comment
            wire:key="comment-{{ $index }}"
            :author="$comment['author']"
            :meta="$comment['role']"
            :time="now()->subMinutes($comment['minutes'])"
        >
            {{ $comment['body'] }}
        </tk:comment>
    @endforeach

    <x-slot:reply>
        <form wire:submit="addComment">
            <tk:composer
                wire:model="body"
                submit
                placeholder="Write a comment..."
                aria-label="Comment"
            >
                <x-slot:actions-trailing>
                    <tk:button
                        type="submit"
                        icon="mdi:send"
                        aria-label="Send"
                    />
                </x-slot:actions-trailing>
            </tk:composer>
        </form>
    </x-slot:reply>
</tk:comment.group>
```

```php live
public string $body = '';

public array $comments = [
    ['author' => 'Ana Souza', 'role' => 'team', 'body' => 'Sent the new layout.', 'minutes' => 90],
    ['author' => 'Bruno Reis', 'role' => 'client', 'body' => 'Looks good, but the logo is small.', 'minutes' => 30],
];

public function addComment(): void
{
    $this->validate(['body' => 'required']);

    $this->comments[] = ['author' => 'You', 'role' => null, 'body' => $this->body, 'minutes' => 0];

    $this->reset('body');
}
```

Two comments, each with the author's initials, as there is no image. Under them, past a line, a box to write in: Enter sends it, `addComment` adds it to the end of the thread as "You · just now", and the box empties.

### From the user, with actions

```blade
<tk:comment
    :user="$author"
    :time="now()->subMinutes(5)"
>
    Approved.

    <x-slot:actions>
        <tk:button
            size="xs"
            variant="ghost"
            icon="mdi:reply"
            label="Reply"
        />
        <tk:button
            size="xs"
            variant="ghost"
            icon="mdi:pencil-outline"
            label="Edit"
        />
    </x-slot:actions>
</tk:comment>
```

```php live
public function with(): array
{
    return [
        'author' => (object) ['name' => 'Bruno Reis', 'email' => 'bruno@example.com'],
    ];
}
```

With `user`, the name comes from it and the avatar is the user's, as on [Avatar](avatar.md): its `image`, a picture found from the e-mail when `tallkit.avatar.unavatar` is on, or the initials. The buttons sit in a row under the text.

## Props

### `tk:comment`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `author` | string \| slot | the user's `name` | Who wrote it, in bold. Not translated. |
| `meta` | string \| slot | `null` | A note after the author, muted, such as their role or the page commented on: "· team". |
| `time` | string \| DateTimeInterface \| int | `null` | When it was written, as a relative [Time](time.md) ("5 minutes ago") with the full date on hover. |
| `user` | object \| array | `null` | The author: gives the avatar and, without `author`, the name. |
| `avatar` | string | `null` | The URL of the avatar image, over the user's. Without either, the avatar shows the author's initials. |
| `actions` | slot | `null` | Buttons or links in a row under the text. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited from the group. |

### `tk:comment.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `reply` | slot | `null` | Content under the comments, past a line: the form to write a new one. |
| `size` | string | `md` | Passed to every comment. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:comment` | default | The text. Its line breaks are kept. |
| `tk:comment` | `actions` | Buttons or links under the text. |
| `tk:comment.group` | default | The comments. |
| `tk:comment.group` | `reply` | The reply form. |

## Customization

Classes and attributes on `tk:comment` go to its `<article>`, and on `tk:comment.group` to its `<section>`. The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `avatar:` | `tk:comment` | The [avatar](avatar.md) (`avatar:square`). |
| `author:` | `tk:comment` | The author's name. |
| `meta:` | `tk:comment` | The note after the author. |
| `time:` | `tk:comment` | The [time](time.md) (`time:format="LL"`). |
| `body:` | `tk:comment` | The text. |
| `actions:` | `tk:comment` | The row of actions. |
| `reply:` | `tk:comment.group` | The box around the reply slot. |

```blade
<tk:comment
    author="Ana Souza"
    meta="internal note"
    class="rounded-lg bg-amber-50 p-3 dark:bg-amber-950/40"
    meta:class="text-amber-700 dark:text-amber-400"
>
    Waiting for the client's logo.
</tk:comment>
```

## Accessibility

Each comment is an `<article>` named by its header, so a screen reader announces it as "Ana Souza · team 1 hour ago" and moves from one comment to the next. The avatar is an image named after the author. The group is a `<section>`: with an `aria-label` (or `aria-labelledby`), it becomes a region with that name, which screen readers list among the landmarks of the page.

## Behavior notes

- The text keeps its line breaks and drops the spaces and breaks around it that come from the template: write the text right in the slot, or print it with `{{ }}`, which escapes it.
- `avatar` wins over the user's image; `avatar:name` replaces the name used for the initials and the image's description.
- A comment needs no group: on its own it renders the same `<article>`.

## Related

- [Timeline](timeline.md): a history of events, with an author per event and the older ones collapsed.
- [Item](item.md): rows of records, with a title, a description and actions.
- [Composer](composer.md): the text box for the reply form.
