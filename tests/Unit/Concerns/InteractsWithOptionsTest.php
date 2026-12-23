<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\ComponentAttributeBag;
use TALLKit\Facades\TALLKit;

enum InteractsWithOptionsStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return ucfirst($this->value).'!';
    }
}

enum InteractsWithOptionsSize
{
    case Small;
    case Large;
}

class InteractsWithOptionsColor extends Model
{
    protected $table = 'options_colors';

    protected $guarded = [];

    public $timestamps = false;

    protected function display(): Attribute
    {
        return Attribute::make(get: fn () => 'Color '.$this->name);
    }
}

trait InteractsWithOptionsEnvironment
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.default', 'testing');
    }
}

uses(InteractsWithOptionsEnvironment::class);

function parse(array $attributes): array
{
    return TALLKit::parseOptions(new ComponentAttributeBag($attributes));
}

function createColors(): void
{
    Schema::create('options_colors', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
    });

    InteractsWithOptionsColor::create(['name' => 'Red']);
    InteractsWithOptionsColor::create(['name' => 'Blue']);
    InteractsWithOptionsColor::create(['name' => null]);
}

test('options attributes are removed from the bag', function () {
    $attributes = new ComponentAttributeBag(['options' => ['a'], 'option-label' => 'x', 'id' => 'y']);

    TALLKit::parseOptions($attributes);

    $this->assertSame(['id' => 'y'], $attributes->getAttributes());
});

test('enum class lists its cases', function () {
    $this->assertSame(
        ['active' => 'Active!', 'inactive' => 'Inactive!'],
        parse(['options' => InteractsWithOptionsStatus::class]),
    );
    $this->assertSame(
        ['Small' => 'Small', 'Large' => 'Large'],
        parse(['options' => InteractsWithOptionsSize::class]),
    );
});

test('enum cases inside a list', function () {
    $this->assertSame(
        ['inactive' => 'Inactive!', 'Large' => 'Large'],
        parse(['options' => [InteractsWithOptionsStatus::Inactive, InteractsWithOptionsSize::Large]]),
    );
});

test('strings', function () {
    $this->assertSame([], parse(['options' => '']));
    $this->assertSame(['Only' => 'Only'], parse(['options' => 'Only']));
    $this->assertSame(['stdClass' => 'stdClass'], parse(['options' => \stdClass::class]));
    $this->assertSame([], parse([]));
});

test('scalar lists use the value as key', function () {
    $this->assertSame(['a' => 'a', 'b' => 'b', 1 => 1], parse(['options' => ['a', 'b', 1]]));
});

// As keys they would be cut (0.5 → 0): kept as text, so each option's value is its own.
test('float and bool lists use the value as key', function () {
    $this->assertSame(['0.5' => 0.5, '0.25' => 0.25, '1.5' => 1.5], parse(['options' => [0.5, 0.25, 1.5]]));
    $this->assertSame([1 => true, 0 => false], parse(['options' => [true, false]]));
});

test('associative arrays keep their keys', function () {
    $this->assertSame(['br' => 'Brazil', 'us' => 'USA'], parse(['options' => ['br' => 'Brazil', 'us' => 'USA']]));
    $this->assertSame([2 => 'Two', 5 => 'Five'], parse(['options' => collect([2 => 'Two', 5 => 'Five'])]));
});

test('arrays use default value and label fields', function () {
    $this->assertSame(
        [1 => 'One', 'v' => 'Label', 't' => 'Title', 'x' => 'Text'],
        parse(['options' => [
            ['id' => 1, 'name' => 'One'],
            ['value' => 'v', 'label' => 'Label'],
            ['value' => 't', 'title' => 'Title'],
            ['value' => 'x', 'text' => 'Text'],
        ]]),
    );
});

test('arrays with custom value and label fields', function () {
    $this->assertSame(
        ['br' => 'Brazil', 'us' => 'USA'],
        parse([
            'options' => [['code' => 'br', 'country' => ['name' => 'Brazil']], ['code' => 'us', 'country' => ['name' => 'USA']]],
            'option-value' => 'code',
            'option-label' => 'country.name',
        ]),
    );
});

test('arrays without value fall back to key and without label to the item', function () {
    $object = (object) ['other' => 1];

    $this->assertSame(['k' => 'Name'], parse(['options' => ['k' => ['name' => 'Name']], 'option-label' => 'name']));
    $this->assertSame([0 => $object], parse(['options' => [$object]]));
});

test('models query and class name', function () {
    createColors();

    $this->assertSame([1 => 'Red', 2 => 'Blue', 3 => 3], parse(['options' => InteractsWithOptionsColor::class]));
    $this->assertSame([2 => 'Blue'], parse(['options' => InteractsWithOptionsColor::where('name', 'Blue')]));
    $this->assertSame(
        [1 => 'Color Red', 2 => 'Color Blue'],
        parse(['options' => InteractsWithOptionsColor::whereNotNull('name')->get(), 'option-label' => 'display']),
    );
});

test('a single model instance is one option', function () {
    createColors();

    $this->assertSame([1 => 'Red'], parse(['options' => InteractsWithOptionsColor::find(1)]));
});

test('groups', function () {
    $this->assertSame(
        [
            'Fruits' => ['apple' => 'Apple', 'pear' => 'Pear'],
        ],
        parse([
            'options' => [
                ['name' => 'Fruits', 'items' => [['id' => 'apple', 'name' => 'Apple'], ['id' => 'pear', 'name' => 'Pear']]],
                ['name' => 'Empty', 'items' => []],
                ['name' => 'Fruits', 'items' => [['id' => 'apple', 'name' => 'Apple'], ['id' => 'pear', 'name' => 'Pear']]],
            ],
            'option-group-children' => 'items',
        ]),
    );
});

test('groups of scalar lists use the value as key', function () {
    $this->assertSame(
        ['Fruits' => ['Apple' => 'Apple', 'Banana' => 'Banana'], 'Sizes' => ['0.5' => 0.5, '1.5' => 1.5]],
        parse(['options' => ['Fruits' => ['Apple', 'Banana'], 'Sizes' => [0.5, 1.5]]]),
    );
});

test('groups with custom fields and models', function () {
    createColors();

    $this->assertSame(
        ['Warm' => [1 => 'Red'], 1 => [2 => 'Blue', 3 => 3]],
        parse([
            'options' => [
                ['title' => 'Warm', 'colors' => InteractsWithOptionsColor::whereKey(1)->get()],
                ['colors' => InteractsWithOptionsColor::whereKey([2, 3])->get()],
            ],
            'option-group-label' => 'title',
            'option-group-children' => 'colors',
        ]),
    );
});

test('group children fields and key fallback', function () {
    $this->assertSame(
        ['Letters' => ['a' => 'Alpha', 1 => 'Beta']],
        parse([
            'options' => [['label' => 'Letters', 'children' => [['code' => 'a', 'text' => 'Alpha'], ['text' => 'Beta']]]],
            'option-label' => 'label',
            'option-group-children' => 'children',
            'option-group-children-value' => 'code',
            'option-group-children-label' => 'text',
        ]),
    );
});

test('nested associative arrays become groups', function () {
    $this->assertSame(
        ['Fruits' => ['a' => 'Apple', 'p' => 'Pear'], 'Other' => 'Other'],
        parse(['options' => ['Fruits' => ['a' => 'Apple', 'p' => 'Pear'], 'Other' => 'Other']]),
    );
});

test('keyed arrays are groups even when an option has a reserved key', function () {
    $this->assertSame(
        ['User' => ['name' => 'Name', 'email' => 'Email'], 'Post' => ['slug' => 'Slug']],
        parse(['options' => ['User' => ['name' => 'Name', 'email' => 'Email'], 'Post' => ['slug' => 'Slug']]]),
    );
});

test('groups of booleans keep distinct keys', function () {
    $this->assertSame(['Flags' => [1 => true, 0 => false]], parse(['options' => ['Flags' => [true, false]]]));
});

test('a loose scalar option is kept next to groups with children', function () {
    $this->assertSame(
        [0 => 'flat', 'G' => ['a' => 'a', 'b' => 'b']],
        parse(['options' => ['flat', ['name' => 'G', 'items' => ['a', 'b']]], 'option-group-children' => 'items']),
    );
});

test('lazy collections are unwrapped like collections', function () {
    $this->assertSame(['x' => 'x', 'y' => 'y'], parse(['options' => collect(['x', 'y'])->lazy()]));
});

test('a single enum case is one option', function () {
    $this->assertSame(['inactive' => 'Inactive!'], parse(['options' => InteractsWithOptionsStatus::Inactive]));
});

test('valueDisplay reads label, color and icon from an object, its name from an enum, a scalar as the label', function () {
    $this->assertSame(['label' => 'Active!', 'color' => null, 'icon' => null], TALLKit::valueDisplay(InteractsWithOptionsStatus::Active));
    $this->assertSame(['label' => 'Small', 'color' => null, 'icon' => null], TALLKit::valueDisplay(InteractsWithOptionsSize::Small));
    $this->assertSame(['label' => 'Draft', 'color' => null, 'icon' => null], TALLKit::valueDisplay('Draft'));
    $this->assertSame(['label' => null, 'color' => null, 'icon' => null], TALLKit::valueDisplay(new \stdClass));

    $object = new class
    {
        public function label(): string
        {
            return 'Shipped';
        }

        public function color(): string
        {
            return 'blue';
        }

        public function icon(): int
        {
            return 1;
        }
    };

    $this->assertSame(['label' => 'Shipped', 'color' => 'blue', 'icon' => null], TALLKit::valueDisplay($object));
});
