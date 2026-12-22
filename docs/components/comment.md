# Comment

A comment in a thread: the author's photo or initials, their name, a note such as their role, and when they wrote it, the text, actions under it and the replies. `tk:comment.group` stacks the comments of a thread and puts the reply form under them. Use it for the comments of a document or a request; for a history of events, use [Timeline](timeline.md).

```
tk:comment.group
├── tk:comment ...
│   └── replies slot
│       └── tk:comment.group ...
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
    Sent the new layout. Can you check the menu?
</tk:comment>
```

Ana's photo on the left. Beside it, "**Ana Souza** · team 1 hour ago", with the name in bold and the rest muted, and the text under it.

### A thread with a reply form

```blade
<tk:comment.group aria-label="Comments">
    @foreach ($comments as $index => $comment)
        <tk:comment
            wire:key="comment-{{ $index }}"
            :author="$comment['author']"
            :meta="$comment['role']"
            :time="now()->subMinutes($comment['minutes'])"
            :body="$comment['body']"
        />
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
    ['author' => 'Bruno Reis', 'role' => 'client', 'body' => "Looks good.\nBut the logo is small.", 'minutes' => 30],
];

public function addComment(): void
{
    $this->validate(['body' => 'required']);

    $this->comments[] = ['author' => 'You', 'role' => null, 'body' => $this->body, 'minutes' => 0];

    $this->reset('body');
}
```

Two comments, each with the author's initials, as there is no image. `body` takes the text as the user typed it: escaped, with its line breaks, so Bruno's comment shows on two lines. Under them, past a line, a box to write in: Enter sends it, `addComment` adds it to the end of the thread as "You · just now", and the box empties.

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

### With replies

```blade
<tk:comment
    author="Ana Souza"
    meta="team"
    :time="now()->subHours(2)"
>
    Which logo goes on the cover?

    <x-slot:replies>
        <tk:comment.group size="sm">
            <tk:comment
                author="Bruno Reis"
                meta="client"
                :time="now()->subHour()"
            >
                The blue one.
            </tk:comment>
        </tk:comment.group>
    </x-slot:replies>
</tk:comment>
```

Ana's comment, and under its text, lined up with it rather than with the avatar, Bruno's reply in a smaller size. The `replies` slot comes after the text and the actions, outside the text's styles, so any comments, or a whole `tk:comment.group` with its own reply form, fit in it.

### Variants

```blade
<div class="space-y-8">
    <tk:comment.group variant="bubble">
        <tk:comment
            author="Bruno Reis"
            meta="client"
            :time="now()->subMinutes(12)"
            body="Can we move the call to Friday?"
        />
        <tk:comment
            author="Ana Souza"
            :time="now()->subMinutes(5)"
            body="Friday at 10 works for us."
            own
        />
        <tk:comment
            author="Ana Souza"
            meta="internal note"
            :time="now()->subMinutes(4)"
            body="Remember to send the agenda."
            color="amber"
        />
    </tk:comment.group>

    <tk:comment
        author="Carla Dias"
        :time="now()->subDays(3)"
        body="Clear brief and quick answers."
        variant="card"
    />

    <tk:comment.group variant="ghost">
        <tk:comment
            author="System"
            :time="now()->subHour()"
            body="Moved the task to Review."
        />
        <tk:comment
            author="System"
            :time="now()->subHours(2)"
            body="Assigned the task to Ana Souza."
        />
    </tk:comment.group>
</div>
```

`bubble` puts each text in a balloon, as in a chat: `own` moves the comment of whoever is reading to the other side, in the accent color, and `color` tints a balloon, here an internal note in amber. `card` boxes a comment with a border, as a review on a page. `ghost` drops the avatar and tightens the spacing, for dense lists such as the system's notes. A `variant` on the group reaches every comment in it, the replies included.

## Props

### `tk:comment`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `author` | string \| slot | the user's `name` | Who wrote it, in bold. Not translated. |
| `meta` | string \| slot | `null` | A note after the author, muted, such as their role or the page commented on: "· team". |
| `time` | string \| DateTimeInterface \| int | `null` | When it was written, as a relative [Time](time.md) ("5 minutes ago") with the full date on hover. |
| `user` | object \| array | `null` | The author: gives the avatar and, without `author`, the name. |
| `body` | string | `null` | The text as plain text, such as what a user typed: escaped, with its line breaks kept. Shown before the default slot. |
| `avatar` | string \| `false` | `null` | The URL of the avatar image, over the user's. Without either, the avatar shows the author's initials. `false` renders no avatar. |
| `actions` | slot | `null` | Buttons or links in a row under the text. |
| `replies` | slot | `null` | The replies, under the text and the actions: comments or a `tk:comment.group`. |
| `variant` | string | `null` | `bubble` (the text in a balloon), `card` (the comment in a box with a border) or `ghost` (no avatar, tighter spacing); without it, the text sits under the header. Inherited from the group. |
| `own` | bool | `false` | With `bubble`, the comment of whoever is reading: on the other side, its balloon in the accent color (or the solid shade of `color`). |
| `color` | string | `null` | With `bubble` or `card`, a color of the palette (`amber`, `blue`...) that tints the balloon or the box. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited from the group. |

### `tk:comment.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `reply` | slot | `null` | Content under the comments, past a line: the form to write a new one. |
| `variant` | string | `null` | Passed to every comment in it, the replies included: `bubble`, `card` or `ghost`. |
| `size` | string | `md` | Passed to every comment. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:comment` | default | The text, as HTML: paragraphs, links, other components. Rendered as written; for plain text with line breaks, use `body`. |
| `tk:comment` | `actions` | Buttons or links under the text. |
| `tk:comment` | `replies` | The replies, under the actions. |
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
| `replies:` | `tk:comment` | The box around the replies slot. |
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

Each comment is an `<article>` named by its header, so a screen reader announces it as "Ana Souza team 1 hour ago" (the "·" is hidden from it) and moves from one comment to the next; a comment without author, meta or time has no header and no name. Beside the author's name the avatar is hidden from screen readers, so the name is not read twice; without an author, it is an image named after `avatar:name` or the user. `avatar:alt` gives it a name of its own. The group is a `<section>`: with an `aria-label` (or `aria-labelledby`), it becomes a region with that name, which screen readers list among the landmarks of the page.

## Behavior notes

- The default slot is HTML and the template's line breaks and indentation in it do not show. Text from a user goes in `body`, which escapes it and turns its line breaks into `<br>`; `body` and the slot can be used together.
- The "·" before `meta` shows only after an author.
- `avatar` wins over the user's image; `avatar:name` replaces the name used for the initials and the image's description.
- A comment needs no group: on its own it renders the same `<article>`.
- A comment takes `variant` from the nearest group or comment that has one, so the replies look like their thread; a variant of its own wins. Any other value (such as another component's variant around it) is ignored.
- `own` and `color` are the comment's own, never inherited. `own` only changes a `bubble`; `color` only a `bubble` or a `card`.

## Related

- [Timeline](timeline.md): a history of events, with an author per event and the older ones collapsed.
- [Item](item.md): rows of records, with a title, a description and actions.
- [Composer](composer.md): the text box for the reply form.
