# Testing

How an app tests the views and Livewire components that use TALLKit: what to assert in the rendered markup, fields bound with `wire:model`, validation errors, toasts and modals sent from PHP, and the JavaScript side in a browser.

## What runs in a test

Nothing special to set up: the package's service provider is registered by package discovery in your tests too, so `<tk:...>` tags compile in `$this->blade()`, in HTTP tests and in `Livewire::test()` as they do in the app. The script tag is injected into HTML responses as usual, but no JavaScript runs in a PHP test: what the components do in the browser (opening a modal, the toasts of `tk:form`, a combobox's search) is checked in a [browser test](#the-javascript-side).

The examples use [Pest](https://pestphp.com/); the assertions are Laravel's and Livewire's, so they read the same in PHPUnit.

## Asserting on the markup

Assert on what the user sees and on the attributes that carry meaning, rather than on classes, which change with the styling:

- **Texts**: labels, validation messages, button labels, empty states (`assertSee()`, `assertSeeText()`).
- **Form attributes**: `name`, `value`, `type`, `wire:model`, `disabled`, `required`.
- **Accessibility attributes**: a field with an error has `aria-invalid="true"`; buttons, dialogs and tabs carry their roles and `aria-*` state.
- **Component markers**: the main element of most components has a `data-tallkit-<name>` attribute: `data-tallkit-button`, `data-tallkit-input`, `data-tallkit-field`, `data-tallkit-error`, `data-tallkit-badge`... ([Element](../components/element.md), `kind`). Use them to check that a component rendered, or as selectors in a browser test.

The generated `id`s (`tallkit-field-email`) are internal and may change; reach a field through its `name` or its label.

```php
test('the email field shows its validation error', function () {
    $this->withViewErrors(['email' => 'The email field is required.'])
        ->blade('<tk:input name="email" label="Email" />')
        ->assertSee('Email')
        ->assertSee('The email field is required.')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('data-tallkit-error', false);
});
```

`withViewErrors()` shares an error bag with the view, as a redirect back with errors does. `false` as the second argument of `assertSee()` compares the HTML as written, without escaping it first.

## Forms without Livewire

A classic form posts, fails validation and redirects back. Follow the redirect to assert on the page the user lands on: the messages under the fields and the values they typed, which the fields fill from `old()`.

```php
test('a failed submit keeps what the user typed', function () {
    $this->followingRedirects()
        ->from('/contact')
        ->post('/contact', ['name' => 'Ana', 'email' => 'not-an-email'])
        ->assertSee('The email field must be a valid email address.')
        ->assertSee('value="not-an-email"', false);
});
```

`toast()` and `alert()` outside Livewire flash their message to the session, and the next page rendered shows it: the toast area of [`tk:html`](../guides/html.md) (or your own `<tk:toast />`) and [`tk:alert.session`](../components/alert.md) (which `tk:form` includes). The page carries the text, so the same redirect-following test sees it:

```php
test('sending the form confirms it', function () {
    $this->followingRedirects()
        ->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.com'])
        ->assertSee('Message sent.');
});
```

## Livewire components

`Livewire::test()` renders the component with its view, so the same markup assertions work on it, and Livewire's own check the state, the validation and what the component sent to the browser.

The component of the [first form](../getting-started/installation.md#a-first-form):

```php
use App\Livewire\ContactForm;
use Livewire\Livewire;

test('the fields are bound to the component', function () {
    Livewire::test(ContactForm::class)
        ->assertSeeHtml('wire:model="name"')
        ->assertSeeHtml('wire:model="email"');
});

test('an empty form shows the validation messages', function () {
    Livewire::test(ContactForm::class)
        ->call('send')
        ->assertHasErrors(['name' => 'required', 'email' => 'required'])
        ->assertSee('The name field is required.')
        ->assertSeeHtml('aria-invalid="true"');
});
```

A field bound by its `name` alone (a `<tk:input name="email" />` in a component with a public `$email`) renders the same `wire:model="email"`, so `assertSeeHtml('wire:model="email"')` catches a renamed property that the field would silently stop following.

`set()` fills the bound properties as the user typing would, and the form's method runs with `call()`:

```php
test('a valid message is sent and the form emptied', function () {
    Livewire::test(ContactForm::class)
        ->set('name', 'Ana')
        ->set('email', 'ana@example.com')
        ->set('message', 'Hello there, team!')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('name', '')
        ->assertJs('$tallkit.toast', ['message' => 'Thanks, we will be in touch.', 'type' => 'success']);
});
```

### Toasts

Inside a Livewire action, `$this->toast()` (and `toast()`) runs the JavaScript `$tallkit.toast(...)` with the toast's options in the same response. Livewire's `assertJs()` checks it with the exact options sent, the ones the call set and nothing else:

| PHP | `assertJs('$tallkit.toast', ...)` |
|-----|-----------------------------------|
| `$this->toast()->success('Saved.')` | `['message' => 'Saved.', 'type' => 'success']` |
| `$this->toast()->error('Declined.', 'Payment failed')` | `['message' => 'Declined.', 'title' => 'Payment failed', 'type' => 'error']` |
| `$this->toast('Archived.', duration: 8000)` | `['message' => 'Archived.', 'duration' => 8000]` |

A toast with a `method` action also carries the id of the component that sent it, which the test can't know ahead: check it through the effects instead, as in `expect($component->effects['xjs'][0]['params'][0]['actions'][0]['method'])->toBe('restoreMessage')`. `assertNoJs()` checks that nothing was sent.

The toasts [`tk:form`](../components/form.md) shows after a submit (`success-message`, the error toast) are made in the browser, not by the component: test them in a browser test.

### Modals

`$this->modal($name)->show()` and `->close()` dispatch the `tallkit:modal-show` and `tallkit:modal-close` browser events with the modal's `name`; `$this->modals()->close()` dispatches `tallkit:modal-close` without one. Assert them with Livewire's `assertDispatched()`, here on a `Team` component like the one of the [modal recipe](../getting-started/recipes.md#modal-with-a-form):

```php
test('a valid invite closes the modal', function () {
    Livewire::test(Team::class)
        ->set('email', 'caio@example.com')
        ->call('inviteMember')
        ->assertDispatched('tallkit:modal-close', name: 'invite-member')
        ->assertJs('$tallkit.toast', ['message' => 'Invite sent.', 'type' => 'success']);
});

test('an invalid invite keeps the modal open', function () {
    Livewire::test(Team::class)
        ->call('inviteMember')
        ->assertHasErrors('email')
        ->assertNotDispatched('tallkit:modal-close');
});
```

The modal's content is always in the markup, open or not, so `assertSee()` finds its texts either way. A [`tk:modal.confirm`](../components/modal.md#asking-for-confirmation) or a `confirm="..."` on a button asks in the browser before calling its method: in a Livewire test, call the method directly (`->call('deleteMessage', 1)`), and check the question itself in a browser test.

### Other features

- Notification actions: `notificationMarkAsRead()`, `notificationMarkAllAsRead()` and `notificationDelete()` are callable as Livewire methods, `->call('notificationMarkAsRead', $id)` ([Notification](../components/notification.md)).
- Uploads: fill a [`tk:upload`](../components/upload.md) field with Livewire's `UploadedFile::fake()` through `set()`, as for a native file input, and check what your method stored with `Storage::fake()`.
- `DateRange` properties: set each end, `->set('period.start', '2026-10-12')->set('period.end', '2026-10-15')`, as the date picker does ([DateRange properties](../components/date-picker.md#daterange-properties)).

## The JavaScript side

What the script does (a modal opening and keeping the focus, a toast appearing and closing, the search of a combobox, a confirmation dialog) needs a real browser. Two tools run one from a Laravel test suite:

- [Pest's browser plugin](https://pestphp.com/docs/browser-testing) (`pestphp/pest-plugin-browser`, Pest 4 or later, with Playwright), which serves the app from the test process:

```php
test('the contact form answers in the browser', function () {
    visit('/contact')
        ->click('Send message')
        ->assertSee('The name field is required.')
        ->fill('name', 'Ana')
        ->fill('email', 'ana@example.com')
        ->fill('message', 'Hello there, team!')
        ->click('Send message')
        ->assertSee('Thanks, we will be in touch.')
        ->assertNoJavaScriptErrors();
});
```

- [Laravel Dusk](https://laravel.com/docs/dusk), with Chrome and a running app: `$browser->visit('/contact')->press('Send message')->waitForText('The name field is required.')`.

A few things to keep in mind:

- The fields bound with `wire:model` have the property's name as their `name`, so `fill('email', ...)` reaches them; labels and button texts are translated, so a test in another locale looks for the translated text.
- Toasts close by themselves after a few seconds, longer for longer texts: assert on one right after the action that shows it. A toast with actions stays until it is closed.
- The script defines `window.tallkit` and dispatches `tallkit:init` on the document; a test script that calls it (`tallkit.modal('invite-member').show()`) runs once the page has loaded ([JavaScript](../guides/javascript.md)).
- Pages that load libraries from a CDN (charts, editors, the calendar) need network access in the browser that runs the tests, or they stay empty.
- The package logs its problems to the console with a `[tallkit]` prefix, such as Alpine starting before the script or not being found: check the console when a component stays inert ([Troubleshooting](troubleshooting.md#components-render-but-do-nothing)).
