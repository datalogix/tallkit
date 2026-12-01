<?php

namespace TALLKit\Tests\Unit\Concerns;

use Carbon\Carbon;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use TALLKit\Facades\TALLKit;

enum InteractsWithTableStatus: string
{
    case Active = 'active';

    public function label(): string
    {
        return 'Is active';
    }
}

enum InteractsWithTablePriority: int
{
    case High = 3;
}

enum InteractsWithTableKind
{
    case Admin;
}

class InteractsWithTableUser extends Model
{
    protected $table = 'table_users';

    protected $guarded = [];

    protected $hidden = ['password'];

    public function team(): BelongsTo
    {
        return $this->belongsTo(InteractsWithTableUser::class);
    }
}

class InteractsWithTableFillable extends Model
{
    protected $fillable = ['name', 'email', 'password', 'api_key'];

    protected $hidden = ['email'];
}

class InteractsWithTableNoTimestamps extends Model
{
    public $timestamps = false;

    protected $fillable = ['name'];
}

class InteractsWithTableVisible extends Model
{
    protected $visible = ['id', 'name', 'remember_token'];
}

trait InteractsWithTableEnvironment
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.default', 'testing');
    }
}

uses(InteractsWithTableEnvironment::class);

function createUsers(): void
{
    Schema::create('table_users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('password')->nullable();
        $table->string('remember_token')->nullable();
        $table->unsignedBigInteger('team_id')->nullable();
        $table->timestamps();
    });

    InteractsWithTableUser::create(['name' => 'Bob']);
    InteractsWithTableUser::create(['name' => 'Ann']);
    InteractsWithTableUser::create(['name' => 'Cid']);
}

function withTableRequest(string $uri): void
{
    app()->instance('request', Request::create($uri));
}

test('column attributes without name', function () {
    $this->assertSame([], TALLKit::tableColumnAttributes(null)->getAttributes());
    $this->assertSame([], TALLKit::tableColumnAttributes('', toggleable: true)->getAttributes());
});

test('column attributes for a plain column', function () {
    $this->assertSame(['data-tallkit-column-key' => 'a&amp;b'], TALLKit::tableColumnAttributes('a&b')->getAttributes());
});

test('column attributes hidden and toggleable', function () {
    $attributes = TALLKit::tableColumnAttributes('name', toggleable: true, hidden: true)->getAttributes();

    $this->assertTrue($attributes['hidden']);
    $this->assertTrue($attributes['data-tallkit-column-hidden']);
    $this->assertSame('isColumnHidden(\'name\')', $attributes['x-bind:hidden']);
});

test('column attributes sticky left', function () {
    $attributes = TALLKit::tableColumnAttributes('user.name', sticky: 'left')->getAttributes();

    $this->assertSame('left', $attributes['data-tallkit-column-sticky']);
    $this->assertTrue($attributes['data-tallkit-column-pinned']);
    $this->assertSame('inset-inline-start: var(--tallkit-column-left-user-name, 0px)', $attributes['style']);
    $this->assertArrayNotHasKey('x-bind:data-tallkit-column-pinned', $attributes);
});

test('column attributes pinnable and css variable escaping', function () {
    $attributes = TALLKit::tableColumnAttributes('ação 😀_x-y', pinnable: true)->getAttributes();

    // Laravel 12 escapes unicode in Js::from, Laravel 13 does not: same JS string either way.
    $this->assertMatchesRegularExpression('/^isColumnPinned\(\'(.+)\'\)$/', $attributes['x-bind:data-tallkit-column-pinned']);
    $this->assertSame('ação 😀_x-y', json_decode('"'.substr($attributes['x-bind:data-tallkit-column-pinned'], 16, -2).'"'));
    $this->assertSame('inset-inline-start: var(--tallkit-column-left-a--o---_x-y, 0px)', $attributes['style']);
    $this->assertArrayNotHasKey('data-tallkit-column-sticky', $attributes);
});

test('column attributes sticky other than left is ignored', function () {
    $this->assertSame(['data-tallkit-column-key' => 'name'], TALLKit::tableColumnAttributes('name', sticky: true)->getAttributes());
});

test('table columns without id and with relation keys listed once', function () {
    $cols = TALLKit::tableColumns(['id', 'name', 'customer', 'customer_id'], idColumn: false);

    $this->assertSame(['name', 'customer'], array_keys($cols));
    $this->assertSame('customer', $cols['customer']['_name']);
});

test('table columns keep a column with an empty label and drop the ones turned off', function () {
    $cols = TALLKit::tableColumns(['name' => 'Name', 'email' => null, 'role' => false, '', 'actions' => '']);

    $this->assertSame(['name', 'actions'], array_keys($cols));
    $this->assertSame('', $cols['actions']['label']);
    $this->assertFalse($cols['actions']['sortable']);
});

test('table columns with a dot are never sortable', function () {
    $cols = TALLKit::tableColumns(['customer.name' => ['sortable' => true], 'name' => ['sortable' => true], 'email'], sortable: true);

    $this->assertFalse($cols['customer.name']['sortable']);
    $this->assertTrue($cols['name']['sortable']);
    $this->assertTrue($cols['email']['sortable']);
});

test('sort state', function () {
    withTableRequest('/users');
    $this->assertSame([null, 'asc'], TALLKit::tableSortState());

    withTableRequest('/users?sortBy=name&sortDirection=desc');
    $this->assertSame(['name', 'desc'], TALLKit::tableSortState());

    withTableRequest('/users?sortBy=&sortDirection=other');
    $this->assertSame([null, 'asc'], TALLKit::tableSortState());

    withTableRequest('/users?sortBy[]=name');
    $this->assertSame([null, 'asc'], TALLKit::tableSortState());
});

test('sort href keeps query and drops page', function () {
    withTableRequest('/users?search=bob&page=3&sortBy=id');

    $this->assertSame(
        'http://localhost/users?search=bob&sortBy=name&sortDirection=desc',
        TALLKit::tableSortHref('name', 'desc'),
    );
});

test('sort query without sort returns query untouched', function () {
    withTableRequest('/users');
    $query = InteractsWithTableUser::query();

    $this->assertSame($query, TALLKit::applyTableSort($query, []));
    $this->assertSame([], $query->getQuery()->orders ?? []);
});

test('sort query with default columns', function () {
    createUsers();

    withTableRequest('/users?sortBy=name&sortDirection=desc');
    $this->assertSame(['Cid', 'Bob', 'Ann'], TALLKit::applyTableSort(InteractsWithTableUser::query(), null)->pluck('name')->all());

    withTableRequest('/users?sortBy=password');
    $this->assertSame([], TALLKit::applyTableSort(InteractsWithTableUser::query(), [])->getQuery()->orders ?? []);
});

test('a column sortable on its own sorts the query', function () {
    createUsers();
    withTableRequest('/users?sortBy=name&sortDirection=desc');

    $html = Blade::render('<tk:table :rows="$query" :cols="[\'name\' => [\'label\' => \'Name\', \'sortable\' => true]]" />', ['query' => InteractsWithTableUser::query()]);

    $this->assertStringContainsString('aria-sort="descending"', $html);
    $this->assertMatchesRegularExpression('/Cid.*Bob.*Ann/s', $html);
});

test('a table that is not sortable sorts only by its sortable columns', function () {
    createUsers();
    withTableRequest('/users?sortBy=name&sortDirection=desc');

    $this->assertSame([], TALLKit::applyTableSort(InteractsWithTableUser::query(), ['name', 'id' => ['sortable' => true]], false)->getQuery()->orders ?? []);
    $this->assertSame([], TALLKit::applyTableSort(InteractsWithTableUser::query(), [], false)->getQuery()->orders ?? []);
    $this->assertStringNotContainsString('aria-sort', Blade::render('<tk:table :rows="$query" />', ['query' => InteractsWithTableUser::query()]));
});

test('sort query with explicit columns', function () {
    createUsers();
    $orders = function (array $columns, string $by): array {
        withTableRequest("/users?sortBy={$by}");

        return collect(TALLKit::applyTableSort(InteractsWithTableUser::query(), $columns)->getQuery()->orders ?? [])
            ->pluck('column')
            ->all();
    };

    $this->assertSame(['name'], $orders(['id', 'name'], 'name'));
    $this->assertSame(['name'], $orders(['name' => 'Name'], 'name'));
    $this->assertSame(['name'], $orders(['label' => ['name' => 'name']], 'name'));
    $this->assertSame(['name'], $orders(['name' => ['label' => 'Name']], 'name'));
    $this->assertSame([], $orders(['name' => ['sortable' => false]], 'name'));
    $this->assertSame([], $orders(['team.name'], 'team.name'));
    $this->assertSame([], $orders(['id', null], 'name'));
    $this->assertSame([], $orders([1 => ['name' => 5]], '5'));
    $this->assertSame([], $orders(['name', 'actions'], 'actions'));
    $this->assertSame(['actions'], $orders(['actions' => ['sortable' => true]], 'actions'));
});

test('default columns of arrays and collections', function () {
    $this->assertSame(
        ['id', 'name'],
        TALLKit::tableDefaultColumns(['id' => 1, 'name' => 'A', 'password' => 'x', 'api_key' => 'k', 'two_factor_secret' => 's', 0 => 'z']),
    );
    $this->assertSame([], TALLKit::tableDefaultColumns(['otp_code' => 1, 'recovery_codes' => 2]));
    $this->assertSame(['footprint', 'hotpot', 'remembered_at'], TALLKit::tableDefaultColumns(['footprint' => 1, 'hotpot' => 2, 'remembered_at' => 3]));
    $this->assertSame([], TALLKit::tableDefaultColumns(['passwordHash' => 1, 'apiToken' => 2, 'API_KEY' => 3, 'tokens' => 4]));
    $this->assertSame(['secretary'], TALLKit::tableDefaultColumns(['accesstoken' => 1, 'authtoken' => 2, 'secretkey' => 3, 'refreshtoken' => 4, 'passwordhash' => 5, 'secretary' => 6]));
    $this->assertSame([], TALLKit::tableDefaultColumns(null));
});

test('default columns of a model with visible', function () {
    $this->assertSame(['id', 'name'], TALLKit::tableDefaultColumns(new InteractsWithTableVisible));
});

test('default columns of a model with fillable', function () {
    $this->assertSame(['id', 'name', 'created_at', 'updated_at'], TALLKit::tableDefaultColumns(new InteractsWithTableFillable));
    $this->assertSame(['id', 'name'], TALLKit::tableDefaultColumns(new InteractsWithTableNoTimestamps));
});

test('default columns of a model from attributes or schema', function () {
    createUsers();

    $this->assertSame(
        ['id', 'name', 'team_id', 'created_at', 'updated_at'],
        TALLKit::tableDefaultColumns(new InteractsWithTableUser),
    );
    $this->assertSame(['name', 'id'], TALLKit::tableDefaultColumns(new InteractsWithTableUser(['name' => 'x', 'id' => 1, 'password' => 'p'])));
});

test('default columns from schema are listed once per request', function () {
    createUsers();
    TALLKit::tableDefaultColumns(new InteractsWithTableUser);

    Schema::drop('table_users');

    $this->assertSame(
        ['id', 'name', 'team_id', 'created_at', 'updated_at'],
        TALLKit::tableDefaultColumns(new InteractsWithTableUser),
    );
});

test('cell value reads formatted custom key and key', function () {
    $this->assertSame('F', TALLKit::tableCellValue(['name' => 'N', 'name_formatted' => 'F'], 'name', []));
    $this->assertSame('Nested', TALLKit::tableCellValue(['user' => ['name' => 'Nested']], 'name', ['_key' => 'user.name']));
    $this->assertSame('N', TALLKit::tableCellValue(['name' => 'N'], 'name', ['_key' => 'missing']));
});

test('cell value returns scalars untouched', function () {
    $this->assertNull(TALLKit::tableCellValue([], 'x', []));
    $this->assertTrue(TALLKit::tableCellValue(['x' => true], 'x', []));
    $this->assertSame(5, TALLKit::tableCellValue(['x' => 5], 'x', []));
    $this->assertSame(1.5, TALLKit::tableCellValue(['x' => 1.5], 'x', []));
});

test('cell value escapes strings and keeps html', function () {
    $this->assertSame('&lt;b&gt;a&lt;/b&gt;<br />'."\n".'b', TALLKit::tableCellValue(['x' => "<b>a</b>\nb"], 'x', []));
    $this->assertSame('<i>ok</i>', TALLKit::tableCellValue(['x' => new HtmlString('<i>ok</i>')], 'x', []));
});

test('cell value translates only when asked', function () {
    app('translator')->addLines(['*.Active' => '<b>Ativo</b>'], 'en');

    $this->assertSame('<b>Ativo</b>', TALLKit::tableCellValue(['x' => 'Active'], 'x', ['translate' => true]));
    $this->assertSame('Active', TALLKit::tableCellValue(['x' => 'Active'], 'x', []));
    $this->assertSame('&lt;b&gt;', TALLKit::tableCellValue(['x' => '<b>'], 'x', ['translate' => true]));
});

test('cell value of models', function () {
    createUsers();
    $user = InteractsWithTableUser::find(1);

    $this->assertSame('Bob', TALLKit::tableCellValue(['author' => $user], 'author', []));
    $this->assertSame('Bob', TALLKit::tableCellValue(['team' => $user], 'team', []));
    $this->assertSame('Own', TALLKit::tableCellValue(['other' => new InteractsWithTableUser(['other' => 'Own'])], 'other', []));
    $this->assertSame('T', TALLKit::tableCellValue(['x' => new InteractsWithTableUser(['title' => 'T'])], 'x', []));
    $this->assertSame('Tx', TALLKit::tableCellValue(['x' => new InteractsWithTableUser(['text' => 'Tx'])], 'x', []));
    $this->assertSame('7', TALLKit::tableCellValue(['x' => new InteractsWithTableUser(['id' => 7])], 'x', []));

    $nested = (new InteractsWithTableUser(['name' => 'Outer']))->setRelation('x', $user);
    $this->assertSame('Outer', TALLKit::tableCellValue(['x' => $nested], 'x', []));

    $this->assertSame('Bob<br />Ann', TALLKit::tableCellValue(['users' => InteractsWithTableUser::whereKey([1, 2])->get()], 'users', []));
});

test('cell value of dates', function () {
    $this->assertSame('10/15/2026 2:30 PM', TALLKit::tableCellValue(['x' => Carbon::parse('2026-10-15 14:30:00')], 'x', []));
    $this->assertSame('10/15/2026', TALLKit::tableCellValue(['x' => new \DateTimeImmutable('2026-10-15 00:00:00')], 'x', []));
    $this->assertSame('2:30 PM', TALLKit::tableCellValue(['x' => Carbon::parse('1970-01-01 14:30:00')], 'x', []));
    $this->assertSame('01/01/1970', TALLKit::tableCellValue(['x' => Carbon::parse('1970-01-01')], 'x', []));
});

test('cell value of enums', function () {
    $this->assertSame('Is active', TALLKit::tableCellValue(['x' => InteractsWithTableStatus::Active], 'x', []));
    $this->assertSame('3', TALLKit::tableCellValue(['x' => InteractsWithTablePriority::High], 'x', []));
    $this->assertSame('Admin', TALLKit::tableCellValue(['x' => InteractsWithTableKind::Admin], 'x', []));
});

test('cell value of objects', function () {
    $formattable = new class
    {
        public function format(): string
        {
            return '<1.00>';
        }
    };
    $needsArguments = new class
    {
        public $a = 'b';

        public function format(string $pattern): string
        {
            return $pattern;
        }
    };
    $arrayable = new class implements Arrayable
    {
        public function toArray(): array
        {
            return ['a', 'b'];
        }
    };
    $stringable = new class
    {
        public function __toString(): string
        {
            return 'S&S';
        }
    };

    $this->assertSame('&lt;1.00&gt;', TALLKit::tableCellValue(['x' => $formattable], 'x', []));
    $this->assertSame('{&quot;a&quot;:&quot;b&quot;}', TALLKit::tableCellValue(['x' => $needsArguments], 'x', []));
    $this->assertSame('a<br />b', TALLKit::tableCellValue(['x' => $arrayable], 'x', []));
    $this->assertSame('S&amp;S', TALLKit::tableCellValue(['x' => $stringable], 'x', []));
});

test('cell value of lists', function () {
    $this->assertSame(
        'a<br /><br />Yes<br />No<br />1<br />2.5<br />{&quot;k&quot;:&quot;v/é&quot;}<br />[1,2]',
        TALLKit::tableCellValue(['x' => ['a', null, true, false, 1, 2.5, ['k' => 'v/é'], collect([1, 2])]], 'x', []),
    );
});
