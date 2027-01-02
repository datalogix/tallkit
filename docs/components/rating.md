# Rating

Stars to give a rating, or to show one: a review form, a satisfaction survey, the score of an item in a list.

## Usage

```blade
<tk:rating
    wire:model.live="score"
    label="Your rating"
/>
```

```php live
public ?int $score = null;
```

"Your rating" over five empty stars. Moving the pointer over them fills the stars up to the one under it; clicking the third sets `$score` to `3` and leaves three stars filled in yellow.

### Showing a rating

```blade
<tk:rating
    :value="$product->rating"
    readonly
    size="sm"
/>
```

```php live
public function with(): array
{
    return ['product' => (object) ['name' => 'Wireless headphones', 'rating' => 4.5]];
}
```

Only the stars, with no field: 4.5 shows four full stars and a half one. Screen readers read "4.5 of 5".

### Clearable, with other icons

```blade
<tk:rating
    wire:model="love"
    max="3"
    clearable
    icon="mdi:heart"
    icon-half="mdi:heart-half-full"
    icon-empty="mdi:heart-outline"
    color="red"
/>
```

```php live
public ?int $love = null;
```

Three hearts. With `clearable`, clicking the checked heart again clears the rating and sets `$love` to `null`.

### Sizes

```blade
@foreach (['sm', 'md', 'lg'] as $size)
    <tk:rating
        :$size
        value="3"
        readonly
    />
@endforeach
```

`size` scales the stars, which take the size above the one given.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | int \| float | `null` | The rating. With `readonly` it may have a half (`3.5`); in the field it checks the star with that value. |
| `max` | int | `5` | The number of stars. |
| `readonly` | bool | `false` | Shows the rating as stars, with no field and no interaction. |
| `clearable` | bool | `false` | Clicking the checked star clears the rating. |
| `label` | string \| slot | `null` | The title of the group, translated. |
| `description` | string \| slot | `null` | Text under the title. |
| `icon` | string | `mdi:star` | The filled star. |
| `iconHalf` | string | `mdi:star-half-full` | The half star, with `readonly`. |
| `iconEmpty` | string | `mdi:star-outline` | The empty star. |
| `color` | string | `yellow` | A color name for the filled stars, in its bright shade (400). |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. The stars are one size above it. |

`wire:model` and `x-model` bind the rating, or `null` once cleared; `name` sends it with a form. Livewire casts it by the property's type (`3` for an `int`); `x-model` gets the radio's text (`'3'`) unless written `x-model.number`. `required` goes on every star, so a form can't be sent without a rating.

## Customization

Classes go to the `<fieldset>` (to the `<span>` with `readonly`). The parts take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `star:` | `tk:rating` | Each star's `<label>`. |
| `error:` | `tk:rating` | The validation error. |

```blade
<tk:rating
    wire:model="score"
    star:class="p-0.5"
/>
```

## Accessibility

It follows the [WAI-ARIA radio group pattern](https://www.w3.org/WAI/ARIA/apg/patterns/radio/) with native radios: a `<fieldset>` named by its label, and one radio per star, named "1 of 5", "2 of 5"... The focus ring shows around the star that has the focus. With `readonly`, the stars are a single `role="img"` named "4.5 of 5", or by the `aria-label` given, translated.

| Key | Action |
|-----|--------|
| Tab | Moves the focus into the group, to the checked star or the first one. |
| Arrow Right / Arrow Down | Checks the next star. |
| Arrow Left / Arrow Up | Checks the previous star. |
| Space | Checks the star that has the focus; with `clearable`, on the checked star it clears the rating. |
| Delete / Backspace | With `clearable`, clears the rating. |

## Behavior notes

- A cleared rating sends `null` to the binding. A Livewire property declared with another default (`public ?int $score = 2`) goes back to that default on the next request: declare it as `public ?int $score = null` and set the starting value in `mount()`.
- Outside Livewire, the old input after a failed submit wins over `value`.
- Inside a [readonly form](form.md) the stars are locked and keep their colors.

## Related

- [Radio](radio.md): a choice between options with labels.
- [Slider](slider.md): a number on a scale.
