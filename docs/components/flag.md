# Flag

A country's flag from its two-letter code, as an image sized to sit beside text: a phone or language picker, a list of countries, a user's location.

## Usage

```blade
<tk:flag country="br" />
```

The Brazilian flag, 4:3, as tall as small text, with slightly rounded corners. Screen readers skip it, as it usually sits beside the country name.

### Named, round or larger

```blade
<tk:flag
    country="pt"
    alt="Portugal"
    size="lg"
/>
<tk:flag
    country="us"
    circle
    size="xl"
/>
```

A larger Portuguese flag that screen readers read as "Portugal", and a round American flag.

### Countries

```blade
@foreach (['br', 'pt', 'us', 'jp', 'de', 'ar'] as $country)
    <tk:flag :$country />
@endforeach
```

`country` takes any two-letter country code: here Brazil, Portugal, the United States, Japan, Germany and Argentina.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <tk:flag
        country="br"
        :$size
    />
@endforeach
@foreach (['md', 'xl', '3xl'] as $size)
    <tk:flag
        country="br"
        circle
        :$size
    />
@endforeach
```

`size` sets the height, from `xs` (0.75rem) to `3xl` (2rem); the width follows the shape, 4:3 or round.

### An image of your own

```blade
<tk:flag
    src="https://upload.wikimedia.org/wikipedia/commons/c/ce/Flag_of_Catalonia.svg"
    alt="Catalonia"
/>
```

For a region, a subdivision or a historical flag, `src` shows an image with the same sizes and shape.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `country` | string | `null` | The ISO 3166-1 alpha-2 code (`br`, `US`), in any case. Anything else renders nothing. |
| `src` | string | `null` | An image URL to show instead of a country's flag. |
| `alt` | string | `null` | The accessible name, translated. Without it the flag is decorative. |
| `circle` | bool | `false` | A round flag (a square image cut to a circle) instead of a 4:3 one. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the height, from 0.75rem to 2rem. |

## Customization

Classes and attributes go to the `<svg>` (or the `<img>` with `src`).

```blade
<tk:flag
    country="jp"
    class="shadow-sm"
/>
```

## Accessibility

Without `alt` the flag is decorative: `aria-hidden` on the SVG, `alt=""` on an image from `src`; with it, it is an image with that name.

## Behavior notes

- The flags are [icons](icon.md) from the `flag` and `circle-flags` collections of Iconify (both MIT licensed). Like any icon not in your app yet, a flag is fetched after the first response that uses it and shows from the next page on; `php artisan tallkit:icons flag:br-4x3 circle-flags:br` fetches the ones you use ahead of time.

## Related

- [Phone](phone.md): a phone field with a country picker.
- [Icon](icon.md): any other icon.
