<?php

namespace TALLKit\Tests\Feature\Livewire;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\Livewire;

trait NotificationActionsEnvironment
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('auth.providers.users.model', NotifiableUser::class);
        $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
    }
}

uses(NotificationActionsEnvironment::class);

beforeEach(function () {
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });

    $this->user = NotifiableUser::create(['name' => 'Ana']);
    $other = NotifiableUser::create(['name' => 'Bia']);

    foreach (['n1' => $this->user, 'n2' => $this->user, 'n3' => $this->user, 'r1' => $this->user, 'o1' => $other, 'ro1' => $other] as $id => $owner) {
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'test',
            'notifiable_type' => NotifiableUser::class,
            'notifiable_id' => $owner->id,
            'data' => '{}',
            'read_at' => str_starts_with($id, 'r') ? now() : null,
        ]);
    }
});

function unread(): array
{
    return DB::table('notifications')->whereNull('read_at')->orderBy('id')->pluck('id')->all();
}

function ids(): array
{
    return DB::table('notifications')->orderBy('id')->pluck('id')->all();
}

function notificationComponent(?string $guard = null)
{
    $component = $guard === null ? new class extends Component
    {
        public function ping()
        {
            return 'pong';
        }

        public function render()
        {
            return '<div></div>';
        }
    } : new class extends Component
    {
        public $notificationGuard = 'unknown';

        public function render()
        {
            return '<div></div>';
        }
    };

    return Livewire::test($component);
}

test('mark as read', function () {
    $this->actingAs($this->user);

    notificationComponent()->call('notificationMarkAsRead', 'n1');

    $this->assertSame(['n2', 'n3', 'o1'], unread());
});

test('mark as read only touches the user notifications', function () {
    $this->actingAs($this->user);

    notificationComponent()->call('notificationMarkAsRead', 'o1');

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
});

test('invalid arguments return early', function () {
    $this->actingAs($this->user);

    $component = notificationComponent();

    foreach ([
        ['notificationMarkAsRead', ['n1']],
        ['notificationMarkAsRead', null],
        ['notificationMarkAsRead', 'n1', 123],
        ['notificationDelete', 1.5],
        ['notificationMarkAllAsRead', 'n1'],
        ['notificationMarkAllAsRead', ['a' => 'n1']],
        ['notificationMarkAllAsRead', ['n1', ['n2']]],
        ['notificationMarkAllAsRead', array_fill(0, 1001, 'n1')],
        ['notificationMarkAllAsRead', null, ['web']],
    ] as $arguments) {
        $this->assertSame([null], $component->call(...$arguments)->effects['returns'], $arguments[0]);
    }

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
});

test('mark all as read', function () {
    $this->actingAs($this->user);

    notificationComponent()->call('notificationMarkAllAsRead', ['n1', 2]);
    $this->assertSame(['n2', 'n3', 'o1'], unread());

    notificationComponent()->call('notificationMarkAllAsRead');
    $this->assertSame(['o1'], unread());
});

test('delete removes only read notifications', function () {
    $this->actingAs($this->user);

    $component = notificationComponent();
    $component->call('notificationDelete', 'n1');
    $component->call('notificationDelete', 'r1');

    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'ro1'], ids());
});

test('numeric id is cast to string', function () {
    $this->actingAs($this->user);

    DB::table('notifications')->where('id', 'r1')->update(['id' => '7']);

    notificationComponent()->call('notificationDelete', 7);

    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'ro1'], ids());
});

test('guard from the browser must exist', function () {
    $this->actingAs($this->user);
    $this->actingAs($this->user, 'admin');

    notificationComponent()->call('notificationMarkAsRead', 'n1', 'missing');
    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());

    notificationComponent()->call('notificationMarkAsRead', 'n1', 'admin');
    $this->assertSame(['n2', 'n3', 'o1'], unread());
});

test('component guard overrides the browser guard', function () {
    $this->actingAs($this->user);

    notificationComponent('unknown')->call('notificationMarkAllAsRead', null, 'web');

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
});

test('a protected component guard is used', function () {
    $this->actingAs($this->user, 'admin');

    Livewire::test(new class extends Component
    {
        protected ?string $notificationGuard = 'admin';

        public function render()
        {
            return '<div></div>';
        }
    })->call('notificationMarkAsRead', 'n1');

    $this->assertSame(['n2', 'n3', 'o1'], unread());
});

test('a private component guard on a parent class is used', function () {
    $this->actingAs($this->user, 'admin');

    Livewire::test(new class extends AdminNotificationComponent
    {
        public function render()
        {
            return '<div></div>';
        }
    })->call('notificationMarkAsRead', 'n1');

    $this->assertSame(['n2', 'n3', 'o1'], unread());
});

test('a component guard that is not a string is ignored', function () {
    $this->actingAs($this->user);

    Livewire::test(new class extends Component
    {
        public $notificationGuard = 1;

        public function render()
        {
            return '<div></div>';
        }
    })->call('notificationMarkAsRead', 'n1');

    $this->assertSame(['n2', 'n3', 'o1'], unread());
});

test('guest and users without notifications are ignored', function () {
    notificationComponent()->call('notificationMarkAllAsRead');
    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());

    $this->actingAs(new PlainUser(['id' => $this->user->id]));
    notificationComponent()->call('notificationMarkAllAsRead');
    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
});

test('read and unread notifications of other users are untouched', function () {
    $this->actingAs($this->user);

    notificationComponent()->call('notificationDelete', 'ro1');
    notificationComponent()->call('notificationMarkAllAsRead', ['o1']);

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'r1', 'ro1'], ids());
});

test('guest calls change nothing', function () {
    notificationComponent()->call('notificationMarkAsRead', 'n1');
    notificationComponent()->call('notificationDelete', 'r1');

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'r1', 'ro1'], ids());
});

test('a component notificationUser method is never used', function () {
    $this->actingAs($this->user);

    $component = Livewire::test(new class extends Component
    {
        public function notificationUser()
        {
            return NotifiableUser::where('name', 'Bia')->first();
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $component->call('notificationMarkAsRead', 'o1');
    $component->call('notificationDelete', 'ro1');

    $this->assertSame(['n1', 'n2', 'n3', 'o1'], unread());
    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'r1', 'ro1'], ids());
});

test('a component method with an action name is called instead', function () {
    $this->actingAs($this->user);

    $component = Livewire::test(new class extends Component
    {
        public function notificationDelete(array $ids)
        {
            return $ids;
        }

        public function render()
        {
            return '<div></div>';
        }
    });

    $this->assertSame([['n1', 'r1']], $component->call('notificationDelete', ['n1', 'r1'])->effects['returns']);
    $this->assertSame(['n1', 'n2', 'n3', 'o1', 'r1', 'ro1'], ids());
});

test('other methods are not intercepted', function () {
    $this->assertSame(['pong'], notificationComponent()->call('ping')->effects['returns']);
});

class NotifiableUser extends User
{
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    public $timestamps = false;
}

class PlainUser extends User
{
    protected $guarded = [];
}

abstract class AdminNotificationComponent extends Component
{
    private ?string $notificationGuard = 'admin';
}
