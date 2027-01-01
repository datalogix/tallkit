# Upload

A file field with a drop area, previews of the chosen files, progress while they upload through Livewire, limits on type, size and count, and a preview modal for images, videos, audio and PDFs. It comes in several layouts: a dropzone, a button, a list, a gallery of tiles, a round avatar and a square logo.

## Usage

```blade
<tk:form wire:submit="savePhoto">
    <tk:upload
        wire:model="photo"
        label="Photo"
        accept="image/*"
    />

    <tk:submit
        icon="mdi:content-save"
        label="Save photo"
    />
</tk:form>
```

```php live
use Illuminate\Support\Number;
use Livewire\WithFileUploads;

use WithFileUploads;

public $photo;

public ?string $savedPhoto = null;

public function savePhoto(): void
{
    $this->validate(['photo' => 'required|image|max:1024']);

    $this->savedPhoto = $this->photo->getClientOriginalName().' ('.Number::fileSize($this->photo->getSize()).')';

    $this->reset('photo');
}
```

A dashed box reading "Drag or click to select". Dropping an image on it, or choosing one, shows a tile with its thumbnail, name and size, and a progress bar while Livewire uploads it; `$photo` then holds the temporary file. A hint under the box tells the accepted types and the size limit, and the tile has buttons to preview and remove the file. `savePhoto()` validates the file and keeps its name; storing it is up to the app (see [Storing and pruning uploads](#storing-and-pruning-uploads)).

### Several files

```blade
<tk:upload
    wire:model="docs"
    multiple
    max-files="5"
    max-size="10240"
    accept=".pdf,.docx"
    label="Documents"
/>
```

```php live
use Livewire\WithFileUploads;

use WithFileUploads;

public array $docs = [];
```

Up to five files of up to 10 MB each. Each file is a tile; they can be reordered by dragging, or with Alt and an arrow key, and `$docs` follows the order. Files over the limits are refused with a message.

### Layouts

```blade
<tk:upload
    wire:model="avatar"
    variant="avatar"
/>
<tk:upload
    wire:model="attachments"
    variant="button"
    multiple
/>
<tk:upload
    wire:model="files"
    variant="list"
    multiple
/>
<tk:upload
    wire:model="photos"
    variant="gallery"
    multiple
    accept="image/*"
/>
```

```php live
use Livewire\WithFileUploads;

use WithFileUploads;

public $avatar;

public array $attachments = [];

public array $files = [];

public array $photos = [];
```

A round avatar with a camera icon that shows the chosen photo; a "Select files" button with each file as a chip under it; an "Add files" button over a list of files with their sizes; and a grid of image tiles.

### A logo

```blade
<tk:upload
    wire:model="logo"
    variant="logo"
    label="Company logo"
    initials="Acme Corp"
    size="xl"
    accept="image/*"
    dropzone:remove:wire:click="removeLogo"
/>
```

```php live
use Livewire\WithFileUploads;

use WithFileUploads;

public $logo;

public bool $logoRemoved = false;

public function removeLogo(): void
{
    $this->logoRemoved = true;
}
```

`logo` is a square, rounded by its size, that shows the whole image on white, as [`tk:avatar logo square`](avatar.md): the stored logo (the bound path, or `value`) until a file is chosen, then the chosen file before the form is saved. Without an image it shows the initials of `initials` ("AC"), or an image icon without it; `initials` works on `avatar` too. Its remove button sets the bound property to `null` and takes an action of the app through the `dropzone:remove:` prefix, to delete the stored file right away:

```php
public function removeLogo(): void
{
    TALLKit::uploadPrune([$this->company->logo], [], 'public');

    $this->company->update(['logo' => null]);
}
```

### One line, and required documents

```blade
<tk:upload
    wire:model="invoice"
    variant="inline"
    label="Invoice"
    accept=".pdf"
/>

<div class="grid gap-4 sm:grid-cols-3">
    @foreach ($types as $type => $label)
        <tk:upload
            wire:model="documents.{{ $type }}"
            variant="document"
            :$label
            wire:key="document-{{ $type }}"
        />
    @endforeach
</div>
```

```php live
use Livewire\WithFileUploads;

use WithFileUploads;

public $invoice;

public array $documents = [];

public function with(): array
{
    return ['types' => [
        'contract' => 'Articles of association',
        'tax' => 'Tax certificate',
        'bank' => 'Bank details',
    ]];
}
```

`inline` is a field with the height of an input: a "Select file" button, then the file name (or "No file selected", or "3 files" with `multiple`), with buttons to view, cancel and remove, and a thin progress bar along its bottom edge while it uploads. `document` is a card per document: a file icon, the label as title and "Pending" until a file is chosen or stored; then a green border, the file name and buttons to view, replace and remove. Replace only opens the file picker: the file stays until a new one is chosen. With `multiple` that button adds files instead. Both take files dropped on them.

### Hint and drop area

```blade
<tk:upload
    wire:model="contract"
    label="Contract"
    accept=".pdf"
    max-size="5120"
    hint="Signed PDF, up to 5 MB."
    :droppable="false"
/>

<tk:upload
    wire:model="receipt"
    label="Receipt"
    :hint="false"
>
    <span class="grid justify-items-center gap-1 text-sm text-zinc-500 dark:text-zinc-400">
        <tk:icon
            name="mdi:receipt-text-outline"
            class="size-8"
        />
        <span>Drop the receipt here</span>
    </span>
</tk:upload>

<tk:upload
    wire:model="media"
    label="Media"
    multiple
/>
```

```php live
use Livewire\WithFileUploads;

use WithFileUploads;

public $contract;

public $receipt;

public array $media = [];
```

`hint` replaces the text built from the limits (`false` removes it), `droppable` set to `false` only opens the file dialog, and the slot replaces the content of the drop area.

The built hint always tells the size limit. When the accepted types have different limits, it gives the one of each group: without `accept` or `max-size`, the default configuration reads "Images up to 5 MB, videos up to 50 MB, other files up to 20 MB"; with `accept="image/*,.pdf"`, "Images up to 5 MB, PDF up to 20 MB". With a single limit it stays short: "Max 5 MB each · Images". Sizes are written in the app locale ("Máx. 1,5 MB" in `pt_BR`) and rounded down, so 2047 KB reads 1.9 MB; the message for a file over the limit writes the size the same way.

### Limits from the Livewire rules

```blade
<tk:upload
    wire:model="headshot"
    label="Headshot"
    accept="image/*"
/>

<tk:upload
    wire:model="gallery"
    label="Gallery"
    accept="image/*"
    multiple
/>
```

```php live
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;

use WithFileUploads;

#[Validate('nullable|image|max:2048')]
public $headshot;

#[Validate(['gallery' => 'array|max:4', 'gallery.*' => 'image|max:1024'])]
public array $gallery = [];
```

Inside a Livewire component, an upload without `max-size` takes it from the `max` of the field's rule (of `field.*` with `multiple`), from `rules()`, `$rules` or `#[Validate]` of the component, or of its Form object with `wire:model="form.photo"`, in a string (`'image|max:2048'`) or an array, or from a `File` rule (`File::types(['pdf'])->max(5120)`). It shows in the hint and is checked in the browser, still up to the configured limit of each kind of file. With `multiple` and no `max-files`, the `max` of the array's rule (`'gallery' => 'array|max:4'`) is the number of files. Here the hints read "Max 2 MB · Images" and "Up to 4 files · max 1 MB each · Images". An item of an array (`wire:model="documents.0"`, `items.0.photo`) without a rule of its own reads the wildcard one (`documents.*`, `items.*.photo`). `max-size` and `max-files` on the tag win over the rules, and the component's `rules()` runs at render only when one of them is missing: give both on the tag when `rules()` needs state the render may not have yet (`Rule::unique(...)->ignore($this->post->id)`) or queries the database.

### Texts, size and disabled

```blade
<tk:upload
    name="cover"
    label="Cover image"
    description="Shown at the top of the article."
    help="At least 1200 × 630 pixels."
    size="sm"
    accept="image/*"
/>

<tk:upload
    name="attachment"
    label="Attachment"
    disabled
/>
```

`description`, `help` and `size` work as on any field; `disabled` blocks the area, and dropped files are ignored.

### Files already stored

```blade
<tk:upload
    name="photo"
    :value="$user->photo_path"
    disk="s3"
    stored="avatars"
/>
```

A path (or a list of paths) on the disk is shown as an existing file, with its preview. With `stored`, only paths under that directory are looked up, so a path sent back by the browser cannot point anywhere else on the disk.

## Props

### `tk:upload`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | string | `dropzone` | `dropzone`, `button`, `list`, `gallery`, `avatar`, `logo` (a square that shows the whole image), `inline` (one line, the height of an input) or `document` (a card for a required document, with its label as title and a pending or sent state). |
| `multiple` | bool | `false` | Lets several files be chosen. Off for `avatar` and `logo`. |
| `accept` | string | `null` | Accepted types, as the native attribute: `image/*`, `.pdf,.docx`... |
| `maxSize` | int | per type | The size limit in KB, up to the configured limit for each kind of file (`tallkit.upload.max_size`), which applies without it. Inside Livewire, the `max` of the field's rule when not given. |
| `maxFiles` | int | `null` | How many files can be chosen, with `multiple`. Inside Livewire, the `max` of the field's array rule when not given. |
| `droppable` | bool | `true` | Accepts files dropped on the area. |
| `sortable` | bool | with `multiple` | Lets the files be reordered. Not for `button`, `avatar` and `logo`. |
| `hint` | string \| false | from the limits | The text under the area: a string replaces the one built from the limits (the number of files, the size limit, per group of types when they differ, and the accepted types), `false` removes it. |
| `disk` | string | the configured disk | The disk where stored paths are looked up. |
| `stored` | string \| bool | `false` | Shows stored paths only when they are under this directory (`true`: the upload directory). `false` shows any path given. |
| `initials` | string | `null` | A name whose initials (`Acme Corp`: "AC") show in the `logo` or `avatar` variant without an image. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`label`, `description`, `help`, `value`, `size`, `color`...). `wire:model` binds the uploaded file (or an array of them) through Livewire's file uploads; a native form sends the files under the field's `name`.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:upload` | default | Content inside the drop area, in place of its default text and icon. |

## Customization

Classes go to the element around everything (the one `control:` reaches) and other attributes to the file input. Besides the prefixes of the [field props](../guides/shared-props.md#field-props):

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `control:` | `tk:upload` | The element around everything: input, drop area, hint and modal. |
| `dropzone:` | `tk:upload` | The drop area (the box, the button, the avatar circle or the logo square). |
| `tile:` | `tk:upload` | Each file's tile, chip or list item. |
| `progress:` | `tk:upload` | The overall progress bar, shown while several files upload. |
| `preview:` | `tk:upload` | The image inside the `avatar` and `logo` variants. |
| `error-message:` | `tk:upload` | The error under the `avatar` and `logo` variants. |
| `dropzone:edit:`, `dropzone:remove:`, `dropzone:cancel:` | `tk:upload` | The change, remove and cancel buttons of the `avatar` and `logo` variants. |
| `hint:` | `tk:upload` | The text under the area. |
| `modal:` | `tk:upload` | The preview modal (not rendered by the `avatar` and `logo` variants, which have no View button). |

```blade
<tk:upload
    wire:model="docs"
    multiple
    class="max-w-lg"
    tile:class="bg-zinc-50 dark:bg-zinc-800"
/>
```

## Accessibility

The native file input, visually hidden, takes the focus and opens the file dialog with Enter or Space; the drop area shows its focus. Files added, removed, rejected or moved are announced in a live region. Reordering works from the keyboard with Alt and the arrow keys, and each file's buttons are named with the file ("View photo.png", "Replace photo.png", "Cancel upload of photo.png", "Retry upload of photo.png", "Remove photo.png"), the avatar's and the logo's progress is named "Upload progress", and their buttons are named "Upload logo", "Change logo" and "Remove logo" ("photo" on the avatar), also when the logo shows initials. Removing a file moves the focus to the next one, or back to the input. View opens the preview modal for images, videos, audio and PDFs, named by the file; other files open in a new tab. A disabled upload also ignores dropped files.

## Behavior notes

- Removing a file uploaded through Livewire also removes the temporary upload.
- With `required`, any file listed without an error (uploaded through Livewire, picked, or stored and kept) satisfies it once it has finished uploading: the browser blocks the submit only when no such file is left.
- While a file is uploading, its form isn't submitted (a click on its submit button, Enter in a field, `wire:submit`): the form's submit buttons with a loading state ([`tk:submit`](submit.md), a `tk:button type="submit"`) are disabled and show their spinner until the uploads end, then the form can be sent with the file in it.
- An upload the network cuts (the connection drops mid-upload, or Livewire can't reach the server to finish it) is listed with "The file could not be uploaded." and a retry button, instead of staying at its last progress.
- Without `multiple`, a new file that breaks a limit (size, type) is listed with its error next to the current one, which is kept; a valid one replaces it.
- Files dropped on a listed file are added as on the drop area (without `multiple`, they replace the file). Folders are left out, and dragging anything other than files does not highlight the area.
- Without `sortable`, dragging a preview image does not reorder the files.
- Inside a Livewire component, the bound property is the value; `value` shows stored files when there is no binding.
- Paths sent back by the browser are only looked up when the server rendered them before, so a crafted path cannot reveal another file. The check sees only what the browser sent to this component: a path that reaches the property another way (a `#[Reactive]` or `#[Modelable]` property filled by a parent, or a method that takes it as an argument) is looked up as given, so use `stored` there.
- A PDF shows its file icon in the tile; the document itself is shown only in the preview modal. `tk:upload.preview` embeds PDFs unless `:embed-pdf="false"`, which the tiles pass.
- The previews and type icons are rendered only for the types `accept` names (`image/*` renders the image preview alone, `.pdf` the PDF one); without `accept`, or when one of its rules names no known type (`application/*`, `.svg`), every type is rendered. A file of another type, such as one rejected by `accept`, shows the generic file icon.

## Storing and pruning uploads

The field only uploads; storing the files is up to the app. A field that already has stored files holds a mix: the paths kept (strings) and the new files (Livewire's temporary files, or the request's files in a native form). `uploadKept()` keeps only the paths that were really stored before, so a path written by the browser is dropped, and `uploadPrune()` deletes from the disk the paths that are gone.

```php
use TALLKit\Facades\TALLKit;

public function save(): void
{
    $original = $this->post->photos;

    $this->validate(TALLKit::uploadRules('photos', type: 'image', multiple: true, maxFiles: 5, original: $original));

    $photos = collect($this->uploadKept($original, $this->photos))
        ->map(fn ($file) => is_string($file) ? $file : $file->store('photos', 'public'))
        ->all();

    $this->uploadPrune($original, $photos, 'public');
    $this->post->update(['photos' => $photos]);
}
```

- `$this->uploadKept($original, $current, $disk = null)` and `$this->uploadPrune($original, $current, $disk = null)` are Livewire component macros; outside Livewire call `TALLKit::uploadKept()` and `TALLKit::uploadPrune()`. `uploadPrune()` returns the deleted paths and fails on a disk that is not configured.
- `TALLKit::uploadRules($field, type:, maxSize:, maxFiles:, multiple:, original:, disk:)` returns the rules for the field: the allowed extensions of `type` (from `tallkit.upload.allowed_extensions`), its size limit, and, with `multiple`, an array of at most `maxFiles`. A path in `original` passes as it is. The rule itself is `new TALLKit\Rules\Upload($rules, $original, $disk, $type, $maxSize)`, where `$rules` must have a `mimes:` or `mimetypes:` rule as its own array item (not inside a `|` string) and `$original` the stored paths (not a boolean).
- Outside Livewire, the stored files the user kept arrive in `<name>_kept[]` (`photos_kept[]`, or `photo_kept[]` for a single file) and the new ones under `name`:

```php
$original = $post->photos;

$request->validate(TALLKit::uploadRules('photos', type: 'image', multiple: true, original: $original));

$photos = [
    ...TALLKit::uploadKept($original, $request->input('photos_kept', [])),
    ...collect($request->file('photos', []))->map->store('photos', 'public'),
];

TALLKit::uploadPrune($original, $photos, 'public');
```

The editors send their files to `tallkit.upload.route` through a signed link in the page. It lasts `tallkit.upload.url_ttl` minutes and works only for the user it was made for: another signed-in user gets a 403, a guest a 401. An editor with `guest` gets a link anyone with the page can use, for `guest_url_ttl` minutes; the server then accepts only the kinds in `tallkit.upload.guest_types` and files up to `guest_max_size` KB, even on a link the app signed itself. `null` in either key lifts that limit. On a link signed with a size per type, a file of a kind the map does not name gets the smallest size in it.

The images and videos the editors ([Quill](quill.md), [Tiptap](tiptap.md), [TinyMCE](tinymce.md)) send to the upload route are stored under `tallkit.upload.directory` as soon as they are inserted. `php artisan tallkit:prune-uploads` deletes the ones nothing uses anymore (older than `--days`, 1 by default; `--disk`, `--dry-run`), only inside that directory. It refuses to run until the app tells it which files are in use, in a service provider:

```php
use TALLKit\Facades\TALLKit;

TALLKit::resolveUploadsInUseUsing(fn (array $paths, string $disk) => Post::pluck('body')
    ->flatMap(fn ($body) => TALLKit::editorUploadPaths($body, $disk))
    ->intersect($paths)
    ->all());
```

The callback receives a chunk of candidate paths and must return the ones in use. `TALLKit::editorUploadPaths($html, $disk = null)` reads the paths of the upload directory from an editor's HTML: `src`, `href`, `poster` and every candidate of `srcset`, including absolute URLs on another host (`www.`, an old `APP_URL`).

> Never add `svg`, `html` or `js` to `tallkit.upload.allowed_extensions` or `tallkit.upload.file_types` when the disk is public: served from your domain, those files run scripts (stored XSS).

## Related

- [Input](input.md): `type="file"` renders this tag.
- [Avatar](avatar.md): shows a person's photo.
- [Quill](quill.md), [Tiptap](tiptap.md), [TinyMCE](tinymce.md): upload images placed in the text.
