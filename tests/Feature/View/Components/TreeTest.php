<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;

$items = [
    ['id' => 'users', 'label' => 'Users', 'icon' => 'mdi:star', 'children' => [
        ['id' => 'users.view', 'label' => 'View users'],
        ['id' => 'users.edit', 'label' => 'Edit users', 'disabled' => true],
    ]],
    ['id' => 5, 'label' => 'Reports', 'expanded' => true, 'children' => [
        ['value' => 6, 'label' => 'Sales'],
    ]],
    ['id' => 'settings', 'label' => 'Settings'],
];

test('tree renders nested treeitems and groups from items', function () use ($items) {
    $html = Blade::render('<tk:tree label="Permissions" :items="$items" />', ['items' => $items]);

    $this->assertMatchesRegularExpression('/<ul[^>]*role="tree"[^>]*aria-labelledby="[^"]+-label"/', $html);
    $this->assertSame(6, substr_count($html, 'role="treeitem"'));
    $this->assertSame(2, substr_count($html, 'role="group"'));
    $this->assertMatchesRegularExpression('/data-tallkit-tree-item="users"[^>]*>|aria-expanded="false"[^>]*data-tallkit-tree-item="users"/', $html);
    $this->assertMatchesRegularExpression('/aria-expanded="false"\s+data-tallkit-tree-item="users"/', $html);
    $this->assertMatchesRegularExpression('/aria-expanded="true"\s+data-tallkit-tree-item="5"/', $html);
    $this->assertMatchesRegularExpression('/aria-disabled="true"\s+data-tallkit-tree-item="users.edit"/', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-tree-item="6"/', $html);
    $this->assertMatchesRegularExpression('/<ul\s+role="group" hidden="hidden"/', $html);
    $this->assertMatchesRegularExpression('/role="treeitem" tabindex="-1"\s+data-tallkit-tree-item="settings"/', $html);
    $this->assertStringNotContainsString('data-tallkit-tree-check', $html);
    $this->assertStringNotContainsString('type="hidden"', $html);
    $this->assertStringContainsString('<svg', $html);
});

test('tree takes its items from the slot, nested', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:tree aria-label="Files" selectable>
            <tk:tree.item value="docs" label="Documents" expanded>
                <tk:tree.item value="a" label="Report.pdf" />
            </tk:tree.item>
            <tk:tree.item label="Notes" />
        </tk:tree>
    BLADE);

    $this->assertMatchesRegularExpression('/aria-label="Files"[^>]*role="tree"|role="tree"[^>]*aria-label="Files"/', $html);
    $this->assertMatchesRegularExpression('/aria-expanded="true"\s+data-tallkit-tree-item="docs"/', $html);
    $this->assertStringContainsString('data-tallkit-tree-item="Notes"', $html);
    $this->assertStringContainsString('data-tallkit-tree-selectable', $html);
    $this->assertStringNotContainsString('data-tallkit-tree-checkable', $html);
    $this->assertMatchesRegularExpression('/<ul\s+role="group"\s+class/', $html);
});

test('tree renders nothing without items', function () {
    $this->assertSame('', trim(Blade::render('<tk:tree />')));
    $this->assertSame('', trim(Blade::render('<tk:tree :items="[]" />')));
});

test('checkable tree draws a box on every item and posts the checked leaves', function () use ($items) {
    $html = Blade::render('<tk:tree name="permissions" checkable :value="[\'users.view\', 6]" :items="$items" />', ['items' => $items]);

    $this->assertSame(6, preg_match_all('/data-tallkit-tree-check\s+aria-hidden/', $html));
    $this->assertStringContainsString('data-tallkit-tree-checkable', $html);
    $this->assertMatchesRegularExpression('/id="tallkit-field-permissions-label"[^>]*>\s*<span[^>]*>Permissions</', $html);
    $this->assertStringContainsString('aria-labelledby="tallkit-field-permissions-label"', $html);
    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+value="users.view,6" data-tallkit-tree-field/', $html);
    $this->assertStringContainsString('name="permissions[]"', $html);
    $this->assertStringContainsString('x-for="item in value"', $html);
    $this->assertStringContainsString('\u0022value\u0022:[\u0022users.view\u0022,\u00226\u0022]', $html);
    $this->assertStringContainsString('\u0022checkable\u0022:true', $html);
});

test('checkable tree reads a comma list and the old input', function () use ($items) {
    $html = Blade::render('<tk:tree name="permissions" checkable value="users.view,settings" :items="$items" />', ['items' => $items]);
    $this->assertStringContainsString('value="users.view,settings"', $html);

    session()->flash('_old_input', ['permissions' => ['settings']]);
    request()->setLaravelSession(session()->driver());

    $html = Blade::render('<tk:tree name="permissions" checkable :value="[\'users.view\']" :items="$items" />', ['items' => $items]);
    $this->assertStringContainsString('value="settings"', $html);
});

test('selectable tree holds one value and wins over checkable only when checkable is off', function () use ($items) {
    $html = Blade::render('<tk:tree name="folder" selectable value="settings" persist="files" expanded :items="$items" />', ['items' => $items]);

    $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+name="folder"\s+value="settings"/', $html);
    $this->assertStringContainsString('\u0022selectable\u0022:true', $html);
    $this->assertStringContainsString('\u0022persist\u0022:\u0022files\u0022', $html);
    $this->assertStringContainsString('\u0022expanded\u0022:true', $html);
    $this->assertStringNotContainsString('name="folder[]"', $html);

    $both = Blade::render('<tk:tree name="folder" selectable checkable :value="[]" :items="$items" />', ['items' => $items]);
    $this->assertStringContainsString('\u0022selectable\u0022:false', $both);

    $array = Blade::render('<tk:tree name="folder" selectable :value="[1]" :items="$items" />', ['items' => $items]);
    $this->assertMatchesRegularExpression('/name="folder"\s+data-tallkit-tree-field/', $array);
});

test('tree without selection keeps no field, even with a name', function () use ($items) {
    $html = Blade::render('<tk:tree name="menu" :items="$items" />', ['items' => $items]);

    $this->assertStringNotContainsString('data-tallkit-tree-field', $html);
});

test('tree items inherit the size of the tree, nested', function () {
    $html = Blade::render('<tk:tree size="lg"><tk:tree.item label="A"><tk:tree.item label="B" /></tk:tree.item></tk:tree>');

    $this->assertSame(2, substr_count($html, '[:where(&)]:ps-4.5') + substr_count($html, 'data-tallkit-tree-item="B"'));
    $this->assertSame(2, substr_count($html, '[:where(&)]:text-base [&_[data-tallkit-icon]]'));
});

test('tree forwards its prefixed attributes', function () use ($items) {
    $html = Blade::render('<tk:tree class="w-64" tree:class="gap-1" item:class="font-bold" :items="$items" />', ['items' => $items]);

    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*w-64/', $html);
    $this->assertStringContainsString('class="flex flex-col gap-1"', $html);
    $this->assertSame(3, substr_count($html, 'class="font-bold"'));
});

test('tree binds to a livewire property', function () {
    Livewire::test(new class extends Component
    {
        public array $permissions = ['b'];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:tree wire:model.live="permissions" checkable>
                        <tk:tree.item value="a" label="A" />
                        <tk:tree.item value="b" label="B" />
                    </tk:tree>
                    <tk:tree name="permissions" checkable :items="[['id' => 'a', 'label' => 'A']]" />
                </div>
            BLADE;
        }
    })->tap(function ($test) {
        $html = $test->html();

        $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+data-tallkit-tree-field="data-tallkit-tree-field" wire:model.live="permissions"/', $html);
        $this->assertMatchesRegularExpression('/<input\s+type="hidden"\s+wire:model="permissions" data-tallkit-tree-field/', $html);
        $this->assertStringNotContainsString('name="permissions[]"', $html);
        $this->assertMatchesRegularExpression('/aria-labelledby="[^"]*permissions[^"]*-label"/', $html);
    });
});

test('tree keys the items it renders from data inside livewire', function () {
    Livewire::test(new class extends Component
    {
        public array $groups = [
            ['id' => 'users', 'label' => 'Users', 'children' => [['id' => 'users.view', 'label' => 'View users']]],
            ['id' => 'settings', 'label' => 'Settings'],
        ];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    <tk:tree id="perms" :items="$groups" />
                    <tk:tree.item label="Docs" :items="[['id' => 'a', 'label' => 'A']]" />
                </div>
            BLADE;
        }
    })->tap(function ($test) {
        $html = $test->html();

        $this->assertMatchesRegularExpression('/data-tallkit-tree-item="users" wire:key="tallkit-tree-item-users"/', $html);
        $this->assertMatchesRegularExpression('/data-tallkit-tree-item="users.view" wire:key="tallkit-tree-item-users-users.view"/', $html);
        $this->assertMatchesRegularExpression('/data-tallkit-tree-item="settings" wire:key="tallkit-tree-item-settings"/', $html);
        $this->assertMatchesRegularExpression('/data-tallkit-tree-item="a" wire:key="tallkit-tree-item-Docs-a"/', $html);
    });

    $this->assertStringNotContainsString('wire:key', Blade::render('<tk:tree :items="[[\'id\' => \'a\', \'label\' => \'A\']]" />'));
});

test('tree keys its items by their value path, not by a generated id that moves with the fields before it', function () {
    $render = fn (bool $extra) => Livewire::test(new class extends Component
    {
        public bool $extra = false;

        public array $items = [
            ['id' => 'users', 'label' => 'Users', 'children' => [['id' => 'view', 'label' => 'View']]],
            ['id' => 'reports', 'label' => 'Reports', 'children' => [['id' => 'view', 'label' => 'View']]],
        ];

        public function render()
        {
            return <<<'BLADE'
                <div>
                    @if ($extra)
                        <tk:input />
                    @endif
                    <tk:tree :items="$items" />
                </div>
            BLADE;
        }
    })->set('extra', $extra)->html();

    preg_match_all('/data-tallkit-tree-item="[^"]+" wire:key="([^"]+)"/', $render(false), $keys);

    $this->assertSame(['tallkit-tree-item-users', 'tallkit-tree-item-users-view', 'tallkit-tree-item-reports', 'tallkit-tree-item-reports-view'], $keys[1]);

    preg_match_all('/data-tallkit-tree-item="[^"]+" wire:key="([^"]+)"/', $render(true), $shifted);

    $this->assertSame($keys[1], $shifted[1]);

    // Livewire's morph keys an element by its id without a wire:key: the generated id would swap the list.
    $this->assertMatchesRegularExpression('/<ul id="[^"]+" role="tree" wire:key="tallkit-tree-list"/', $render(true));
});

test('tree shows its label, description and help as a field and is named by them', function () use ($items) {
    $html = withoutClasses(Blade::render('<tk:tree id="files" label="Files" description="Pick folders" help="Any number" :items="$items" />', ['items' => $items]));

    $this->assertMatchesRegularExpression('/<span[^>]*id="files-label"[^>]*>/', $html);
    $this->assertStringNotContainsString('<label', $html);
    $this->assertStringContainsString('Files', $html);
    $this->assertMatchesRegularExpression('/id="files-description"/', $html);
    $this->assertMatchesRegularExpression('/id="files-help"/', $html);
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-labelledby="files-label"/', $html);
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-describedby="files-description files-help"/', $html);
    $this->assertDoesNotMatchRegularExpression('/<ul[^>]*aria-label=/', $html);
});

test('tree without a visible label keeps an accessible name', function () use ($items) {
    $hidden = withoutClasses(Blade::render('<tk:tree name="permissions" :label="false" checkable :items="$items" />', ['items' => $items]));
    $this->assertDoesNotMatchRegularExpression('/id="[^"]*-label"/', $hidden);
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-label="Permissions"/', $hidden);

    $own = withoutClasses(Blade::render('<tk:tree aria-label="Menu" label="Files" :items="$items" />', ['items' => $items]));
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-label="Menu"/', $own);
    $this->assertDoesNotMatchRegularExpression('/<ul[^>]*aria-labelledby/', $own);
});

test('tree marks itself invalid and shows the error of its leaves', function () use ($items) {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['permissions.0' => ['Pick a valid permission']])));

    $html = withoutClasses(Blade::render('<tk:tree name="permissions" checkable :items="$items" />', ['items' => $items]));

    $this->assertStringContainsString('Pick a valid permission', $html);
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-invalid="true"/', $html);
    $this->assertMatchesRegularExpression('/<ul[^>]*data-invalid/', $html);
    $this->assertMatchesRegularExpression('/<ul[^>]*aria-describedby="tallkit-field-permissions-error"/', $html);
    $this->assertMatchesRegularExpression('/id="tallkit-field-permissions-error"/', $html);
});

test('tree items leave their state styles to the stylesheet and draw both marks with one svg', function () use ($items) {
    $html = Blade::render('<tk:tree checkable :items="$items" />', ['items' => $items]);

    $this->assertStringNotContainsString('[[aria-', $html);
    $this->assertSame(6, preg_match_all('/data-tallkit-tree-check[^>]*>\s*<svg[^>]*>\s*<path[^>]*>\s*<path[^>]*>\s*<\/svg>\s*<\/span>/', $html));
    $this->assertSame(9, substr_count($html, '<svg'));
});
