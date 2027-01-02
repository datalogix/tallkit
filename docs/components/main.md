# Main

The main content area of a page, and the piece that turns its parent into the page grid. With `tk:main` inside it, an element lays its children out in the header, sidebar, main, aside and footer areas, so [`tk:header`](header.md), [`tk:sidebar`](sidebar.md), [`tk:aside`](aside.md) and [`tk:footer`](footer.md) find their places by themselves.

## Usage

```blade
<div class="min-h-screen">
    <tk:header>Acme</tk:header>

    <tk:main>
        <tk:heading
            level="1"
            label="Dashboard"
        />
    </tk:main>

    <tk:footer>© 2026 Acme</tk:footer>
</div>
```

The parent `<div>` becomes a grid: the header across the top, the main area filling the remaining height, the footer at the bottom. The `<main>` has padding (`p-6`, `p-8` from `lg`).

### Centered column

```blade
<tk:main container="lg">
    <tk:heading
        level="1"
        label="Orders"
    />
    <tk:text label="Every order placed in the last 30 days." />
</tk:main>
```

The content is held in a centered column of that width, as [`tk:container`](container.md) sizes it. `container` alone (`true`) uses the container's default width.

### With header, aside and footer

```blade
<div class="min-h-screen">
    <tk:header
        variant="subtle"
        class="border-b border-zinc-200 dark:border-white/10"
    >
        <tk:brand
            name="Acme"
            size="sm"
        />
    </tk:header>

    <tk:main id="article-main">
        <tk:heading
            level="2"
            label="Release notes"
        />
        <tk:text label="The main area takes the space left between the header, the aside and the footer." />
    </tk:main>

    <tk:aside aria-label="Related">
        <tk:text
            size="sm"
            variant="subtle"
            label="Related articles"
        />
    </tk:aside>

    <tk:footer>© 2026 Acme</tk:footer>
</div>
```

The header, aside and footer only need to be siblings of `tk:main` to find their places: the aside takes the column to the right of the main area, and moves under it below the `lg` breakpoint.

### Livewire content

```blade
<div class="min-h-screen">
    <tk:header variant="subtle">
        <tk:brand
            :logo="false"
            name="Team"
            size="sm"
        />
    </tk:header>

    <tk:main
        container="xs"
        class="grid content-start gap-4"
    >
        <tk:input
            wire:model.live="search"
            icon="mdi:magnify"
            placeholder="Search users"
        />

        <div class="divide-y divide-zinc-200 dark:divide-white/10">
            @forelse ($this->users as $user)
                <tk:content
                    wire:key="user-{{ $user->id }}"
                    icon="mdi:account"
                    :title="$user->name"
                    :description="$user->email"
                    class="py-2"
                />
            @empty
                <tk:text
                    variant="subtle"
                    label="No users found."
                />
            @endforelse
        </div>
    </tk:main>
</div>
```

```php live
use App\Models\User;
use Livewire\Attributes\Computed;

public string $search = '';

#[Computed]
public function users()
{
    return User::query()
        ->when($this->search, fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
        ->orderBy('name')
        ->limit(5)
        ->get();
}
```

The main area holds any Livewire content and is rendered again with it: here the search, bound with `wire:model.live`, filters the users listed under it as the user types.

## Props

### `tk:main`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `container` | bool \| string | `false` | Centers the content in a column: `true` for the default width, or a size (`xs`, `sm`, `md`, `lg`, `xl`, `2xl`, `3xl`, `full`). |
| `id` | string | `main-content` | The element id, the target of a "skip to content" link. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:main` | default | The page content. |

## Customization

Classes and attributes go to the `<main>` element.

```blade
<tk:main
    container="xl"
    class="space-y-8"
>
    <tk:heading
        level="1"
        label="Orders"
    />
    <p>Twelve orders are waiting to ship.</p>
</tk:main>
```

Inside a [`tk:container`](container.md), the main area drops its own horizontal padding, so the container's applies.

## Accessibility

A native `<main>`, the `main` landmark, with `tabindex="-1"` and the id `main-content`, so a skip link (`<a href="#main-content">`) can move the focus to it.

## Behavior notes

- The grid is set on the direct parent of `tk:main`: header, sidebar, aside and footer must be its siblings.
- With the sidebar written right before the header, the sidebar takes the full height and the header sits beside it; otherwise the header spans the top, over the sidebar.
- Below the `lg` breakpoint the aside moves under the main content, and the footer under the aside.
- Use one `tk:main` per page.

## Related

- [Layout](layout.md): ready-made layouts with the main area already in place.
- [Header](header.md), [Sidebar](sidebar.md), [Aside](aside.md), [Footer](footer.md): the other areas of the grid.
- [Container](container.md): the centered column the `container` prop uses.
