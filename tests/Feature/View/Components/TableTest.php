<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Js;
use Livewire\Component;
use Livewire\Form;
use Livewire\Livewire;
use Livewire\WithPagination;
use TALLKit\Facades\TALLKit;

class TableToolbarFilters extends Form
{
    public string $role = 'any';
}

enum TableFilterStatus: string
{
    case Paid = 'paid';
    case Open = 'open';

    public function label(): string
    {
        return ucfirst($this->value).' status';
    }
}

enum TableFilterKind
{
    case Admin;
    case Guest;
}

beforeEach(function () {
    $this->rows = [['id' => 1, 'name' => 'Ana', 'active' => true, 'score' => 0], ['id' => 2, 'name' => 'Bia', 'active' => false, 'score' => 3]];
});

test('col renders a header as string closure or slot', function () {
    $string = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" col_name="Full name" row_name="X" />', ['rows' => $this->rows]);
    $closure = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" :col_name="fn ($col) => strtoupper($col[\'name\'])" />', ['rows' => $this->rows]);
    $slot = Blade::render(<<<'BLADE'
        <tk:table :rows="$rows" :cols="['name']">
            <x-slot:col_name>Slot name</x-slot:col_name>
        </tk:table>
        BLADE, ['rows' => $this->rows]);

    $this->assertStringContainsString('Full name', $string);
    $this->assertDoesNotMatchRegularExpression('/<table[^>]*(col_name|row_name)/', $string);
    $this->assertStringContainsString('NAME', $closure);
    $this->assertStringContainsString('Slot name', $slot);
});

test('related columns are not sortable by default', function () {
    $cols = TALLKit::tableColumns(['name', 'customer.name' => 'Customer', 'total' => ['sortable' => false]], sortable: true);

    $this->assertTrue($cols['name']['sortable']);
    $this->assertFalse($cols['customer.name']['sortable']);
    $this->assertSame('customer', $cols['customer.name']['name']);
    $this->assertFalse($cols['total']['sortable']);

    request()->query->set('sortBy', 'customer');

    $html = Blade::render('<tk:table sortable :rows="$rows" :cols="[\'customer.name\' => \'Customer\']" />', ['rows' => [['customer' => ['name' => 'Ana']]]]);

    $this->assertStringNotContainsString('aria-sort="ascending"', $html);
});

test('column data beats the general prefix and the key prefix beats both', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="$cols" cell:align="center" cell-score:align="left" />', [
        'rows' => $this->rows,
        'cols' => ['name' => ['align' => 'right'], 'score' => ['align' => 'right'], 'active'],
    ]);

    preg_match_all('/column-key="(\w+)"[^>]*>\s*<div class="[^"]*justify-(end|center|start)/', $html, $cells, PREG_SET_ORDER);
    $justify = collect($cells)->mapWithKeys(fn ($cell) => [$cell[1] => $cell[2]]);

    $this->assertSame('end', $justify['name']);
    $this->assertSame('start', $justify['score']);
    $this->assertSame('center', $justify['active']);
    $this->assertStringNotContainsString('translate="', Blade::render('<tk:table :rows="$rows" :cols="[\'name\' => [\'translate\' => true]]" />', ['rows' => $this->rows]));
});

test('cells escape labels and show booleans and zero', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\' => \'<img src=x onerror=alert(1)>\', \'active\', \'score\']" />', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('<img src=x', $html);
    $this->assertStringContainsString('Yes', $html);
    $this->assertStringContainsString('No', $html);
    $this->assertMatchesRegularExpression('/>\s*0\s*</', $html);
});

test('selection and details parts', function () {
    $true = tags(Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" :row-selection="true" :select-all="true" row-expanded="Details" cell-expanded:button:class="xx-btn" />', ['rows' => $this->rows]));

    $this->assertDoesNotMatchRegularExpression('/<th[^>]*>\s*1\s*<\/th>/', $true);
    $this->assertStringContainsString('$el.indeterminate = selectedIds.length > 0', $true);
    $this->assertSame(2, substr_count(Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-expanded="Details" cell-expanded:button:class="xx-btn" />', ['rows' => $this->rows]), 'xx-btn'));
    $this->assertSame(2, substr_count($true, 'Details'));
});

test('each row checkbox has its own id', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection />', ['rows' => $this->rows]);

    preg_match_all('/<input[^>]*\sid="([^"]+)"/', $html, $ids);

    $this->assertCount(3, $ids[1]);
    $this->assertCount(3, array_unique($ids[1]));
});

test('each row checkbox label points to its own checkbox', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection cell-selection:checkbox:label="Pick" />', ['rows' => $this->rows]);

    preg_match_all('/<input[^>]*\sid="([^"]+)"/', $html, $inputs);
    preg_match_all('/<label[^>]*\sfor="([^"]+)"/', $html, $labels);
    $rowIds = array_slice($inputs[1], 1);

    $this->assertCount(2, array_unique($rowIds));
    $this->assertSame($rowIds, array_slice($labels[1], -2));
});

test('cols without rows render the no records row', function () {
    $html = Blade::render('<tk:table :cols="[\'name\']" :rows="null" />');

    $this->assertStringContainsString('No records found', $html);
});

test('no records spans every column', function () {
    $html = Blade::render('<tk:table :rows="[]" :cols="[\'a\', \'b\']" row-selection />');

    $this->assertStringContainsString('colspan="3"', $html);
    $this->assertStringContainsString('No records found', $html);
});

test('colgroup renders only in a resizable table', function () {
    $html = Blade::render('<tk:table resizable><tk:table.colgroup class="xx-cols"><tk:table.col name="a" /></tk:table.colgroup></tk:table>');

    $this->assertMatchesRegularExpression('/<colgroup class="xx-cols">\s*<col /', $html);
    $this->assertStringNotContainsString('<colgroup', Blade::render('<tk:table><tk:table.colgroup><tk:table.col name="a" /></tk:table.colgroup></tk:table>'));
});

test('col binds its width by name', function () {
    $html = Blade::render('<tk:table resizable><tk:table.colgroup><tk:table.col name="a" /></tk:table.colgroup></tk:table>');

    $this->assertMatchesRegularExpression('/<col x-bind:style="columnStyle\(\'a\'\)" '.TALLKit::dataKey('column-key').'="a" \/>/', $html);
});

test('fixed col binds the fixed style', function () {
    $html = Blade::render('<tk:table resizable><tk:table.colgroup><tk:table.col fixed="start" /></tk:table.colgroup></tk:table>');

    $this->assertStringContainsString('<col '.TALLKit::dataKey('column-fixed').'="start" x-bind:style="columnFixedStyle(\'start\')" />', $html);
});

test('hidden col of a toggleable table starts hidden', function () {
    $html = Blade::render('<tk:table resizable toggleable><tk:table.colgroup><tk:table.col name="a" hidden /></tk:table.colgroup></tk:table>');

    $this->assertMatchesRegularExpression('/<col[^>]*\shidden="hidden"[^>]*x-bind:hidden="isColumnHidden\(\'a\'\)"/', $html);
});

test('toggleable table counts its hidden columns with plural forms', function () {
    $html = html_entity_decode(Blade::render('<tk:table toggleable :rows="$rows" />', ['rows' => $this->rows]));

    $this->assertStringContainsString("choice('Show :count hidden column|Show :count hidden columns', Object.values(columnVisibility).filter((visible) => visible === false).length", $html);

    app()->setLocale('pt_BR');

    $this->assertStringContainsString('Mostrar :count coluna oculta|Mostrar :count colunas ocultas', html_entity_decode(Blade::render('<tk:table toggleable :rows="$rows" />', ['rows' => $this->rows])));
});

test('footer wraps plain content in a row and a cell', function () {
    $html = Blade::render('<tk:table><tk:table.footer cell:class="xx-cell">Total</tk:table.footer></tk:table>');

    $this->assertMatchesRegularExpression('/<tfoot>\s*<tr data-role="row-foot" role="row"\s*>\s*<td\s*>.*Total.*<\/td>\s*<\/tr>\s*<\/tfoot>/s', tags($html));
    $this->assertMatchesRegularExpression('/<td[^>]*xx-cell/', $html);
});

test('footer wraps cells in a row and keeps rows as they are', function () {
    $cells = tags(Blade::render('<tk:table><tk:table.footer><td>A</td><td>B</td></tk:table.footer></tk:table>'));
    $rows = tags(Blade::render('<tk:table><tk:table.footer><tr><td>A</td></tr></tk:table.footer></tk:table>'));

    $this->assertMatchesRegularExpression('/<tr data-role="row-foot" role="row"\s*>\s*<td>A<\/td><td>B<\/td>\s*<\/tr>/', $cells);
    $this->assertMatchesRegularExpression('/<tfoot>\s*<tr><td>A<\/td><\/tr>\s*<\/tfoot>/', $rows);
});

test('an array footer puts each value under its column', function () {
    $html = Blade::render('<tk:table row-selection :rows="[[\'id\' => 1, \'name\' => \'A\', \'amount\' => 5]]" :cols="[\'name\' => \'Name\', \'amount\' => [\'label\' => \'Amount\', \'align\' => \'right\']]" :footer="[\'name\' => \'Total\', \'amount\' => \'R$ 5\']" />');
    preg_match('/<tfoot.*?<\/tfoot>/s', $html, $foot);

    $this->assertSame(3, substr_count($foot[0], '<td'));
    $this->assertMatchesRegularExpression('/data-tallkit-column-key="name"[^>]*>\s*<div[^>]*>\s*Total\s*</', $foot[0]);
    $this->assertMatchesRegularExpression('/data-tallkit-column-key="amount"[^>]*>\s*<div[^>]*justify-end[^>]*>\s*R\$ 5\s*</', $foot[0]);
});

test('columns named value and key show their own values', function () {
    $html = Blade::render('<tk:table row-key="id" :rows="[[\'id\' => 1, \'name\' => \'N\', \'value\' => 9, \'key\' => \'K\']]" :cols="[\'name\' => \'Name\', \'value\' => \'Value\', \'key\' => \'Key\']" />');

    $this->assertMatchesRegularExpression('/<td[^>]*data-tallkit-column-key="value"[^>]*>\s*<div[^>]*>\s*9\s*</', $html);
    $this->assertMatchesRegularExpression('/<td[^>]*data-tallkit-column-key="key"[^>]*>\s*<div[^>]*>\s*K\s*</', $html);
});

test('a tree table renders the children after their parent, hidden, with a toggle', function () {
    $rows = [['id' => 1, 'name' => 'Goal', 'children' => [['id' => 2, 'name' => 'Sub']]], ['id' => 3, 'name' => 'Other']];
    $html = Blade::render('<tk:table tree :$rows />', ['rows' => $rows]);
    preg_match_all('/<tr\s[^>]*?data-id="(\d+)"([^>]*)>/', $html, $trs);

    $this->assertSame(['1', '2', '3'], $trs[1]);
    $this->assertStringContainsString('data-tallkit-tree-parent="1"', $trs[2][1]);
    $this->assertStringContainsString('hidden', $trs[2][1]);
    $this->assertSame(1, substr_count($html, 'data-role="row-tree"'));
    $this->assertStringContainsString('x-data="table(', $html);
    $this->assertStringNotContainsString('data-tallkit-column-key="children"', $html);
});

test('a tree table keeps its first column from being hidden', function () {
    $rows = [['id' => 1, 'name' => 'A', 'v' => 2]];
    $html = Blade::render('<tk:table tree toggleable :rows="$rows" />', ['rows' => $rows]);

    $this->assertSame(substr_count(Blade::render('<tk:table toggleable :rows="$rows" />', ['rows' => $rows]), 'data-tallkit-column-hide') - 1, substr_count($html, 'data-tallkit-column-hide'));
});

test('a details row is shown only under a visible row', function () {
    $this->assertStringContainsString('[[data-expanded=open]:not([hidden])+&]:table-row', Blade::render('<tk:table.row.expanded>D</tk:table.row.expanded>'));
});

test('a column can be kept from being hidden', function () {
    $rows = [['id' => 1, 'name' => 'A', 'v' => 2]];
    $html = Blade::render('<tk:table toggleable :rows="$rows" column-name:toggleable="0" cell-name:toggleable="0" />', ['rows' => $rows]);

    $this->assertDoesNotMatchRegularExpression('/<th[^>]*data-tallkit-column-key="name"(?:(?!<\/th>).)*data-tallkit-column-hide/s', $html);
    $this->assertMatchesRegularExpression('/<th[^>]*data-tallkit-column-key="v"(?:(?!<\/th>).)*data-tallkit-column-hide/s', $html);
    $this->assertDoesNotMatchRegularExpression('/<td[^>]*data-tallkit-column-key="name"[^>]*x-bind:hidden/', $html);
});

test('no records row has no hover and takes actions', function () {
    $html = Blade::render('<tk:table hover><tk:table.rows><tk:table.row.no-records>Nothing<x-slot:actions><button>Clear</button></x-slot:actions></tk:table.row.no-records><tk:table.row><tk:table.cell>A</tk:table.cell></tk:table.row></tk:table.rows></tk:table>');

    $this->assertMatchesRegularExpression('/<tr(?![^>]*hover:bg-zinc-50)[^>]*data-role="no-records"/', $html);
    $this->assertStringContainsString('hover:bg-zinc-50', $html);
    $this->assertStringContainsString('<button>Clear</button>', $html);
});

test('stack shows each row as a card below the breakpoint, titled by the first column and labelled by the headings', function () {
    $html = Blade::render('<tk:table stack="sm" :rows="$rows" :cols="[\'name\' => \'Person\', \'score\' => \'Points & more\', \'actions\' => \'\']" :footer="[\'name\' => \'Total\', \'score\' => 3]" row-actions="Edit" />', ['rows' => $this->rows]);

    $this->assertMatchesRegularExpression('/<table[^>]*\bclass="[^"]*max-sm:tallkit-table-stack/', $html);
    $this->assertMatchesRegularExpression('/<table[^>]*\srole="table"/', $html);
    $this->assertSame(9, substr_count($html, 'role="cell"'));
    $this->assertSame(3, substr_count($html, 'data-tallkit-cell-title="'));
    $this->assertSame(3, substr_count($html, 'data-tallkit-cell-heading="'));
    $this->assertMatchesRegularExpression('/<td[^>]*\sdata-tallkit-cell-heading="Points &amp; more"/', $html);
    $this->assertDoesNotMatchRegularExpression('/data-tallkit-cell-heading="(Person|Actions)?"/', $html);
    $this->assertStringNotContainsString('<span data-tallkit-cell-heading', $html);

    $hand = Blade::render('<tk:table stack><tk:table.rows><tk:table.row><tk:table.cell heading="Due">Today</tk:table.cell><tk:table.cell>Plain</tk:table.cell></tk:table.row></tk:table.rows></tk:table>');

    $this->assertMatchesRegularExpression('/<table[^>]*\bclass="[^"]*(?<![:\w-])tallkit-table-stack/', $hand);
    $this->assertSame(1, substr_count($hand, 'data-tallkit-cell-heading="Due"'));

    $plain = Blade::render('<tk:table :rows="$rows"><tk:table.rows><tk:table.row><tk:table.cell heading="Due">Today</tk:table.cell></tk:table.row></tk:table.rows></tk:table>', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('tallkit-table-stack', $plain);
    $this->assertStringNotContainsString('role="table"', $plain);
    $this->assertStringNotContainsString('role="cell"', $plain);
    $this->assertStringNotContainsString('data-tallkit-cell-heading', $plain);
});

test('stack gives the header, the body and the footer their table roles', function () {
    $html = Blade::render('<tk:table stack="md" :rows="$rows" :cols="[\'name\' => [\'label\' => \'Person\', \'sortable\' => true], \'score\' => \'Points\']" :footer="[\'name\' => \'Total\']" row-selection />', ['rows' => $this->rows]);

    $this->assertMatchesRegularExpression('/<thead[^>]*\srole="rowgroup"/', $html);
    $this->assertMatchesRegularExpression('/<tbody[^>]*\srole="rowgroup"/', $html);
    $this->assertMatchesRegularExpression('/<tfoot[^>]*\srole="rowgroup"/', $html);
    $this->assertMatchesRegularExpression('/<thead[^\n]*>\s*<tr[^>]*\srole="row"/', $html);
    $this->assertSame(3, preg_match_all('/<th\b[^>]*\srole="columnheader"/', $html));

    $plain = Blade::render('<tk:table :rows="$rows" :cols="[\'name\' => \'Person\']" :footer="[\'name\' => \'Total\']" />', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('role="rowgroup"', $plain);
    $this->assertStringNotContainsString('role="columnheader"', $plain);
    $this->assertDoesNotMatchRegularExpression('/<thead[^\n]*>\s*<tr[^>]*\srole="row"/', $plain);
});

test('stack takes every breakpoint, and a value it does not take stacks none of the parts', function () {
    foreach (['sm', 'md', 'lg', 'xl', '2xl'] as $breakpoint) {
        $html = Blade::render('<tk:table stack="'.$breakpoint.'" :rows="$rows" :cols="[\'name\' => \'Person\']" />', ['rows' => $this->rows]);

        $this->assertStringContainsString('max-'.$breakpoint.':tallkit-table-stack', $html);
    }

    $html = Blade::render('<tk:table stack="3xl" :rows="$rows" :cols="[\'name\' => \'Person\', \'score\' => \'Points\']" />', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('tallkit-table-stack', $html);
    $this->assertStringNotContainsString('role="table"', $html);
    $this->assertStringNotContainsString('role="cell"', $html);
    $this->assertStringNotContainsString('role="rowgroup"', $html);
    $this->assertStringNotContainsString('data-tallkit-cell-heading', $html);

    expect(TALLKit::tableStacked(true))->toBeTrue()
        ->and(TALLKit::tableStacked('2xl'))->toBeTrue()
        ->and(TALLKit::tableStacked('xs'))->toBeFalse()
        ->and(TALLKit::tableStacked(false))->toBeFalse()
        ->and(TALLKit::tableStacked(null))->toBeFalse();
});

test('table headers come from the column names as field labels do', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'user_id\', \'unit_price\']" :map-relations-column="false" />', ['rows' => [['user_id' => 1, 'unit_price' => 2]]]);

    $this->assertMatchesRegularExpression('/<th[^>]*>.*User\s*</s', $html);
    $this->assertStringNotContainsString('User Id', $html);
    $this->assertStringContainsString('Unit Price', $html);
});

test('toolbar renders the search, the collapsible filters with their count, the clear link and the actions', function () {
    request()->query->replace(['search' => 'ana', 'status' => 'paid', 'sortBy' => 'name', 'page' => '3']);

    $html = Blade::render(<<<'BLADE'
        <tk:table.toolbar searchable :active="2" clearable>
            <x-slot:filters><span>Status filter</span></x-slot:filters>
            <x-slot:actions><span>Export</span></x-slot:actions>
        </tk:table.toolbar>
        BLADE);

    $this->assertStringContainsString('data-tallkit-table-toolbar', $html);
    $this->assertMatchesRegularExpression('/<form[^>]*method="GET"[^>]*role="search"/', $html);
    $this->assertMatchesRegularExpression('/<input[^>]*type="search"[^>]*name="search"[^>]*value="ana"/', $html);
    $this->assertStringContainsString('name="status" value="paid"', preg_replace('/\s+/', ' ', $html));
    $this->assertStringNotContainsString('name="page"', $html);
    $this->assertStringContainsString('Filters (2)', $html);
    $this->assertMatchesRegularExpression('/aria-controls="(tallkit-table-filters[^"]*)"/', $html);
    preg_match('/aria-controls="(tallkit-table-filters[^"]*)"/', $html, $match);
    $this->assertMatchesRegularExpression('/id="'.preg_quote($match[1], '/').'"[^>]*x-show="filtersOpen"/', $html);
    $this->assertStringContainsString('x-data="{ filtersOpen: false }"', $html);
    $this->assertStringContainsString('href="'.url('/').'?sortBy=name"', $html);
    $this->assertStringNotContainsString('aria-current', $html);
    $this->assertStringContainsString('Clear filters', $html);
    $this->assertStringContainsString('Export', $html);
});

test('toolbar shows inline filters, hides the clear button while nothing is filtered and keeps a search slot', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:table.toolbar :collapsible="false" :active="0" clearable="resetFilters" open>
            <x-slot:search><input aria-label="Find" /></x-slot:search>
            <x-slot:filters><span>Status filter</span></x-slot:filters>
        </tk:table.toolbar>
        BLADE);

    $this->assertMatchesRegularExpression('/<div\s+class="contents"\s+data-tallkit-table-toolbar-search-slot\s*>\s*<input aria-label="Find"/', $html);
    $this->assertStringContainsString('Status filter', $html);
    $this->assertStringNotContainsString('filtersOpen', $html);
    $this->assertStringNotContainsString('Clear filters', $html);

    $active = Blade::render('<tk:table.toolbar :active="1" clearable="resetFilters" />');

    $this->assertStringContainsString('wire:click="resetFilters"', $active);
    $this->assertMatchesRegularExpression('/wire:click="resetFilters"[^>]*data-tallkit-refocus="clear"|data-tallkit-refocus="clear"[^>]*wire:click="resetFilters"/', $active);

    $open = Blade::render('<tk:table.toolbar open><x-slot:filters>F</x-slot:filters></tk:table.toolbar>');

    $this->assertStringContainsString('x-data="{ filtersOpen: true }"', $open);
    $this->assertDoesNotMatchRegularExpression('/x-show="filtersOpen"[^>]*x-cloak/', $open);
});

test('toolbar reads collapsible and open written as text', function () {
    $html = Blade::render('<tk:table.toolbar collapsible="false" open="false"><x-slot:filters>F</x-slot:filters></tk:table.toolbar>');

    $this->assertStringNotContainsString('filtersOpen', $html);
    $this->assertStringNotContainsString('Filters', $html);

    $closed = Blade::render('<tk:table.toolbar open="false"><x-slot:filters>F</x-slot:filters></tk:table.toolbar>');

    $this->assertStringContainsString('x-data="{ filtersOpen: false }"', $closed);
    $this->assertMatchesRegularExpression('/x-show="filtersOpen"[^>]*x-cloak/', $closed);
});

test('toolbar lists the active filters as badges that drop their query parameter', function () {
    request()->query->replace(['role' => 'admin', 'status' => 'paid', 'sortBy' => 'name', 'page' => '2']);

    $html = Blade::render(<<<'BLADE'
        <tk:table.toolbar :active="['role' => 'Role: Admin', 'status' => 'Paid', 'city' => null]" active:class="chips-x">
            <x-slot:filters>F</x-slot:filters>
        </tk:table.toolbar>
        BLADE);

    $this->assertStringContainsString('Filters (2)', $html);
    $this->assertMatchesRegularExpression('/<div[^>]*chips-x/', $html);
    $this->assertStringContainsString('Role: Admin', $html);
    $this->assertStringContainsString('Remove Role: Admin', $html);
    $this->assertStringContainsString('href="'.url('/').'?status=paid&amp;sortBy=name"', $html);
    $this->assertStringContainsString('href="'.url('/').'?role=admin&amp;sortBy=name"', $html);
    $this->assertStringContainsString('x-on:dismissed="window.location.assign(', $html);
    $this->assertSame(2, substr_count($html, 'x-on:dismissed='));

    $none = Blade::render('<tk:table.toolbar :active="[]" clearable><x-slot:filters>F</x-slot:filters></tk:table.toolbar>');

    $this->assertStringNotContainsString('Filters (', $none);
    $this->assertStringNotContainsString('Clear filters', $none);
});

test('toolbar active filter badges reset the livewire property they name', function () {
    Livewire::test(new class extends Component
    {
        public string $role = '';

        public ?string $status = null;

        public array $filters = ['city' => null, 'tags' => []];

        public $untyped;

        public TableToolbarFilters $form;

        public function mount(): void
        {
            [$this->role, $this->status, $this->filters['city'], $this->untyped, $this->form->role] = ['Admin', 'paid', 'Recife', 'x', 'Editor'];
        }

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar :active="['role' => 'Admin', 'status' => 'Paid', 'filters.city' => 'Recife', 'untyped' => 'X', 'form.role' => 'Editor', 'missing' => 'M']" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('wire:click="$set(&#039;role&#039;, &#039;&#039;)"')
        ->assertSeeHtml('wire:click="$set(&#039;status&#039;, null)"')
        ->assertSeeHtml('wire:click="$set(&#039;filters.city&#039;, null)"')
        ->assertSeeHtml('wire:click="$set(&#039;untyped&#039;, null)"')
        ->assertSeeHtml('wire:click="$set(&#039;form.role&#039;, &#039;any&#039;)"')
        ->assertSeeHtml('wire:key="tallkit-active-filter-role"')
        ->assertSeeHtml('href="'.url('/'));
});

test('toolbar shows a badge per value of a filter with many, each dropping only its value', function () {
    request()->query->replace(['tags' => ['php', 'js', 'go'], 'role' => 'admin', 'page' => '3']);

    $html = Blade::render(<<<'BLADE'
        <tk:table.toolbar :active="['tags' => ['php' => 'PHP', 'js' => 'JavaScript'], 'role' => 'Admin', 'empty' => []]">
            <x-slot:filters>F</x-slot:filters>
        </tk:table.toolbar>
        BLADE);

    $this->assertStringContainsString('Filters (2)', $html);
    $this->assertStringContainsString('Remove PHP', $html);
    $this->assertStringContainsString('Remove JavaScript', $html);
    $this->assertStringContainsString('href="'.url('/').'?'.e(Arr::query(['tags' => ['js', 'go'], 'role' => 'admin'])).'"', $html);
    $this->assertStringContainsString('href="'.url('/').'?'.e(Arr::query(['tags' => ['php', 'go'], 'role' => 'admin'])).'"', $html);
    $this->assertSame(3, substr_count($html, 'x-on:dismissed='));

    request()->query->replace(['tags' => ['php']]);

    $this->assertStringContainsString('href="'.url('/').'"', Blade::render('<tk:table.toolbar :active="[\'tags\' => [\'php\' => \'PHP\']]" />'));
});

test('toolbar badges of a livewire filter with many values set it without their value', function () {
    Livewire::test(new class extends Component
    {
        public array $tags = ['php', 'js', 'go'];

        public array $filters = ['ids' => [1, 2]];

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar :active="['tags' => ['php' => 'PHP', 'js' => 'JS'], 'filters.ids' => [2 => 'Two']]" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('tags', 'php')).'"')
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('tags', 'js')).'"')
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('filters.ids', '2')).'"')
        // The remaining values are read when clicked: what the badge rendered with goes stale after another closes.
        ->assertDontSeeHtml('wire:click="$set(&#039;tags&#039;')
        ->assertSeeHtml('wire:key="tallkit-active-filter-tags-php"')
        ->assertSeeHtml('wire:key="tallkit-active-filter-tags-js"');
});

test('toolbar badges of a livewire collection filter set it without their value, and the set keeps a collection', function () {
    $component = Livewire::test(new class extends Component
    {
        public Collection $tags;

        public function mount(): void
        {
            $this->tags = collect(['php', 'js', 'go']);
        }

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar :active="['tags' => $tags->mapWithKeys(fn ($tag) => [$tag => strtoupper($tag)])]" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('tags', 'php')).'"')
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('tags', 'js')).'"');

    $component->set('tags', ['js', 'go']);

    $this->assertInstanceOf(Collection::class, $component->get('tags'));
    $this->assertSame(['js', 'go'], $component->get('tags')->all());
});

test('toolbar badges of livewire enum filters drop their case and show its label', function () {
    Livewire::test(new class extends Component
    {
        public array $statuses = [TableFilterStatus::Paid, TableFilterStatus::Open];

        public ?TableFilterStatus $status = TableFilterStatus::Open;

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar :active="['statuses' => $statuses, 'status' => $status]" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('statuses', 'paid')).'"')
        ->assertSeeHtml('x-on:click="'.e(tableFilterDropExpression('statuses', 'open')).'"')
        ->assertSeeHtml('wire:key="tallkit-active-filter-statuses-paid"')
        ->assertSeeHtml('aria-label="Remove Paid status"')
        ->assertSeeHtml('aria-label="Remove Open status"')
        ->assertSeeHtml('wire:click="$set(&#039;status&#039;, &#039;open&#039;)"')
        ->assertSeeHtml('wire:key="tallkit-active-filter-status"');
});

test('toolbar badges of enum filters outside livewire link without their case', function () {
    request()->query->replace(['statuses' => ['paid', 'open'], 'kinds' => ['Admin', 'Guest']]);

    $html = Blade::render('<tk:table.toolbar :active="$active" />', ['active' => [
        'statuses' => collect([TableFilterStatus::Paid]),
        'kinds' => [TableFilterKind::Guest],
    ]]);

    $this->assertStringContainsString('Remove Paid status', $html);
    $this->assertStringContainsString('Remove Guest', $html);
    $this->assertStringContainsString('href="'.url('/').'?'.e(Arr::query(['statuses' => ['open'], 'kinds' => ['Admin', 'Guest']])).'"', $html);
    $this->assertStringContainsString('href="'.url('/').'?'.e(Arr::query(['statuses' => ['paid', 'open'], 'kinds' => ['Admin']])).'"', $html);
    $this->assertSame(url('/').'?'.Arr::query(['statuses' => ['open'], 'kinds' => ['Admin', 'Guest']]), TALLKit::tableFilterRemoval('statuses', TableFilterStatus::Paid)['href']);
    $this->assertSame(url('/').'?'.Arr::query(['statuses' => ['paid', 'open'], 'kinds' => ['Guest']]), TALLKit::tableFilterRemoval('kinds', TableFilterKind::Admin)['href']);
});

test('toolbar badge of a label map on a single-valued livewire filter resets it to its default', function () {
    Livewire::test(new class extends Component
    {
        public string $status = 'open';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar :active="['status' => ['open' => 'Open']]" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('wire:click="$set(&#039;status&#039;, &#039;open&#039;)"')
        ->assertDontSeeHtml('$set(&#039;status&#039;, [])');
});

test('table empty state names the toolbar search that found nothing', function () {
    request()->query->replace(['find' => 'zz']);

    $html = Blade::render(<<<'BLADE'
        <tk:table :rows="[]" :cols="['name']">
            <x-slot:toolbar><tk:table.toolbar searchable="find" /></x-slot:toolbar>
        </tk:table>
        BLADE);

    $this->assertStringContainsString('No results for “zz”', $html);
    $this->assertStringContainsString('Clear search', $html);

    $custom = Blade::render(<<<'BLADE'
        <tk:table :rows="[]" :cols="['name']" no-records="No people">
            <x-slot:toolbar><tk:table.toolbar searchable="find" /></x-slot:toolbar>
        </tk:table>
        BLADE);

    $this->assertStringContainsString('No people', $custom);
    $this->assertStringContainsString('Clear search', $custom);

    $unsearched = Blade::render('<tk:table :rows="[]" :cols="[\'name\']"><x-slot:toolbar><tk:table.toolbar /></x-slot:toolbar></tk:table>');

    $this->assertStringContainsString('No records found', $unsearched);
});

test('toolbar search binds the livewire property it names', function () {
    Livewire::test(new class extends Component
    {
        public string $query = 'bia';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table.toolbar searchable="query" /></div>
            BLADE;
        }
    })
        ->assertSeeHtml('wire:model.live.debounce.300ms="query"')
        ->assertDontSeeHtml('<form');

    expect(TALLKit::tableSearch('search'))->toMatchArray(['model' => null, 'value' => '']);
});

test('table puts its toolbar and the columns menu inside its alpine scope', function () {
    $html = Blade::render(<<<'BLADE'
        <tk:table :rows="$rows" :cols="['name' => 'Person', 'score' => ['label' => 'Points', 'toggleable' => false]]" toggleable toolbar:class="toolbar-x">
            <x-slot:toolbar>
                <tk:button.menu><tk:table.columns-menu /></tk:button.menu>
            </x-slot:toolbar>
        </tk:table>
        BLADE, ['rows' => $this->rows]);

    $this->assertMatchesRegularExpression('/<div(?=[^<]*data-tallkit-table-container)[^<]*x-data="table\(/', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-table-toolbar-area[^<]*toolbar-x/', $html);
    $this->assertStringContainsString('x-for="column in columnsMenu()"', $html);
    $this->assertStringContainsString('x-model="columnVisibility[column.name]"', $html);
    $this->assertStringContainsString('x-on:click="columnReset()"', $html);
    $this->assertStringContainsString('Reset columns', $html);
    $this->assertMatchesRegularExpression('/<th(?=[^>]*data-tallkit-column-key="name")(?=[^>]*data-tallkit-column-toggleable)[^>]*data-tallkit-column-label="Person"/', $html);
    $this->assertDoesNotMatchRegularExpression('/<th(?=[^>]*data-tallkit-column-key="score")[^>]*data-tallkit-column-toggleable/', $html);
    $this->assertDoesNotMatchRegularExpression('/<table[^>]*toolbar/', $html);

    $plain = Blade::render('<tk:button.menu><tk:table.columns-menu :label="false" :reset="false" /></tk:button.menu>');

    $this->assertStringNotContainsString('Reset columns', $plain);
    $this->assertStringContainsString('data-tallkit-menu-group="data-tallkit-menu-group" aria-label="Columns"', $plain);

    app('translator')->addLines(['*.Columns' => 'Colunas'], 'en');

    $named = Blade::render('<tk:button.menu><tk:table.columns-menu :label="false" aria-label="Fields" /></tk:button.menu>');

    $this->assertStringContainsString('aria-label="Fields"', $named);
    $this->assertStringContainsString('aria-label="Colunas"', Blade::render('<tk:button.menu><tk:table.columns-menu :label="false" /></tk:button.menu>'));

    $withToolbarOnly = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']"><x-slot:toolbar>T</x-slot:toolbar></tk:table>', ['rows' => $this->rows]);

    $this->assertStringContainsString('x-data="table(', $withToolbarOnly);
});

test('bulk actions turn on row selection and show the count, select all results and the max selection message', function () {
    $paginator = new LengthAwarePaginator($this->rows, 40, 2, 1);

    $html = Blade::render(<<<'BLADE'
        <tk:table :rows="$rows" :cols="['name']" total>
            <x-slot:bulk-actions><button>Archive</button></x-slot:bulk-actions>
        </tk:table>
        BLADE, ['rows' => $paginator]);

    $this->assertStringContainsString('data-role="row-selection"', $html);
    $this->assertMatchesRegularExpression('/data-tallkit-table-bulk-actions[^<]*\s+x-show="selectedIds.length > 0"\s+x-cloak/', $html);
    $this->assertStringContainsString('role="status"', $html);
    $this->assertStringContainsString('choice(', $html);
    $this->assertStringContainsString(':count row selected|:count rows selected', html_entity_decode($html));
    $this->assertStringNotContainsString('selectedIds.length === 1', $html);
    $this->assertStringContainsString('Select all 40 results', $html);
    $this->assertStringContainsString('All :count results selected', html_entity_decode($html));
    // Both buttons hide themselves: the focus goes to Clear selection, then to the header checkbox.
    $flat = preg_replace('/\s+/', ' ', $html);
    $this->assertStringContainsString('x-on:click="selectAllResults(); $nextTick(() => selectionAll && $root.querySelector(\'[data-tallkit-table-clear-selection]\')?.focus());"', $flat);
    // resetSelection() moves the focus out of the bar it hides (table.js).
    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="resetSelection\(\)"[^>]*data-tallkit-table-clear-selection|<button[^>]*data-tallkit-table-clear-selection[^>]*x-on:click="resetSelection\(\)"/', $flat);
    $this->assertStringContainsString('Clear selection', $html);
    $this->assertStringContainsString('Archive', $html);

    $capped = Blade::render(<<<'BLADE'
        <tk:table :rows="$rows" :cols="['name']" :total="500" :max-selection="100">
            <x-slot:bulk-actions><button>Archive</button></x-slot:bulk-actions>
        </tk:table>
        BLADE, ['rows' => $this->rows]);

    $this->assertStringNotContainsString('selectAllResults()', $capped);
    $this->assertStringContainsString('At most 100 results can be selected at once.', $capped);
    $this->assertStringContainsString('\u0022maxSelection\u0022:100,\u0022allSelectable\u0022:false}', $capped);
    $this->assertStringContainsString('x-show="selectionFull || selectAllChecked &amp;&amp; selectedIds.length &lt; 500"', $capped);

    $fits = Blade::render(<<<'BLADE'
        <tk:table :rows="$rows" :cols="['name']" :total="50" :max-selection="100">
            <x-slot:bulk-actions><button>Archive</button></x-slot:bulk-actions>
        </tk:table>
        BLADE, ['rows' => $this->rows]);

    $this->assertStringContainsString('selectAllResults()', $fits);
    $this->assertStringContainsString('\u0022maxSelection\u0022:100}', $fits);
    $this->assertStringContainsString('x-show="selectionFull"', $fits);
    $this->assertDoesNotMatchRegularExpression('/<table[^>]*(max-selection|total=)/', $capped);

    $plain = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" total><x-slot:bulk-actions>B</x-slot:bulk-actions></tk:table>', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('selectAllResults()', $plain);
    $this->assertStringNotContainsString('At most', $plain);
});

test('table tells about the max selection and clears it without a bulk actions bar', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection :max-selection="2" selection-limit:class="xx-limit" />', ['rows' => $this->rows]);

    $this->assertStringContainsString('data-tallkit-table-selection-limit', $html);
    $this->assertStringContainsString('xx-limit', $html);
    $this->assertStringContainsString('x-show="selectionFull"', $html);
    $this->assertStringContainsString('role="status"', $html);
    $this->assertStringContainsString('At most 2 results can be selected at once.', $html);
    $this->assertStringContainsString('resetSelection()', $html);
    $this->assertStringContainsString('Clear selection', $html);
    $this->assertDoesNotMatchRegularExpression('/<table[^>]*xx-limit/', $html);

    $bulk = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" :max-selection="2"><x-slot:bulk-actions>B</x-slot:bulk-actions></tk:table>', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('data-tallkit-table-selection-limit', $bulk);

    $uncapped = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection />', ['rows' => $this->rows]);

    $this->assertStringNotContainsString('data-tallkit-table-selection-limit', $uncapped);
});

test('table drops its border and lines its cells up with a flush card', function () {
    $html = Blade::render('<tk:card flush><tk:table :rows="$rows" :cols="[\'name\']" border /></tk:card>', ['rows' => $this->rows]);

    $this->assertStringContainsString('[[data-tallkit-card-flush]>&]:border-0', $html);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&_td:first-child]:ps-(--tallkit-card-padding)!', $html);
    $this->assertStringContainsString('[[data-tallkit-card-flush]>&_[data-tallkit-pagination-container]]:px-(--tallkit-card-padding)', $html);
});

test('toolbar marks the active filter close buttons and the filters button for refocus', function () {
    $html = tags(Blade::render(<<<'BLADE'
        <tk:table.toolbar :active="['role' => 'Role: Admin', 'status' => 'Paid']">
            <x-slot:filters><input name="role" /></x-slot:filters>
        </tk:table.toolbar>
    BLADE));

    $this->assertSame(2, substr_count($html, 'data-tallkit-refocus="filter"'));
    $this->assertMatchesRegularExpression('/<button(?=[^>]*data-tallkit-table-toolbar-filters)/', $html);
});

test('toolbar active filter links are never the current page', function () {
    request()->query->replace(['role' => 'admin']);

    $html = Blade::render('<tk:table.toolbar :active="[\'role\' => \'Role: Admin\']" />');

    $this->assertStringContainsString('data-tallkit-refocus="filter"', $html);
    $this->assertStringNotContainsString('aria-current', $html);
    $this->assertStringNotContainsString('data-current', $html);
});

test('column header buttons are named after their column and use the package focus outline', function () {
    $html = Blade::render('<tk:table toggleable resizable pinnable :rows="$rows" :cols="[\'email\' => \'E-mail\', \'created_at\']" />', ['rows' => [['email' => 'a@b.c', 'created_at' => 'x']]]);

    $this->assertStringContainsString('aria-label="Hide E-mail column"', $html);
    $this->assertStringContainsString('aria-label="Resize E-mail column"', $html);
    $this->assertStringContainsString('aria-label="Hide Created At column"', $html);
    $this->assertStringContainsString("? 'Unpin E-mail column' : 'Pin E-mail column'", $html);
    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="columnHide[^>]*class="[^"]*focus-visible:tallkit-focus-outline[^"]*focus-visible:opacity-100/', $html);
    $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="columnTogglePin[^>]*class="[^"]*focus-visible:tallkit-focus-outline/', $html);
    $this->assertMatchesRegularExpression('/role="separator"[^>]*aria-label="Resize E-mail column"[^>]*class="[^"]*focus-visible:tallkit-focus-outline/', $html);

    app()->setLocale('pt_BR');
    $pt = Blade::render('<tk:table toggleable pinnable :rows="$rows" :cols="[\'email\' => \'E-mail\']" />', ['rows' => [['email' => 'a@b.c']]]);
    $this->assertStringContainsString('aria-label="Ocultar coluna E-mail"', $pt);
    $this->assertStringContainsString("? 'Desafixar coluna E-mail' : 'Fixar coluna E-mail'", $pt);
});

function tableFilterDropExpression(string $name, string $value): string
{
    $name = Js::from($name)->toHtml();
    $value = Js::from($value)->toHtml();

    return '$wire.$set('.$name.', ((values) => Array.isArray(values) ? values.filter((item) => String(item) !== '.$value.') : Object.fromEntries(Object.entries(values ?? {}).filter(([, item]) => String(item) !== '.$value.')))($wire.$get('.$name.')))';
}

test('a livewire table with sort properties sorts by setting them, keeping the scroll and the focus', function () {
    $component = Livewire::test(new class extends Component
    {
        use WithPagination;

        public ?string $sortBy = 'name';

        public string $sortDirection = 'asc';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table :rows="[['name' => 'Ana', 'email' => 'a@x.com']]" sortable /></div>
            BLADE;
        }
    });

    $component
        ->assertSeeHtml('wire:click="'.e("\$set('sortBy', 'name', false); \$set('sortDirection', 'desc', false); resetPage()").'"')
        ->assertSeeHtml('wire:click="'.e("\$set('sortBy', 'email', false); \$set('sortDirection', 'asc', false); resetPage()").'"')
        ->assertSeeHtml('aria-sort="ascending"')
        ->assertSeeHtml('data-tallkit-refocus="sort"')
        ->assertSeeHtml('data-tallkit-refocus-sort="email"')
        ->assertDontSeeHtml('sortBy=');

    $component->set('sortDirection', 'desc')->assertSeeHtml('aria-sort="descending"');
});

test('a livewire table sort goes back to the first page of its own paginator', function () {
    Livewire::test(new class extends Component
    {
        use WithPagination;

        public ?string $sortBy = 'name';

        public string $sortDirection = 'asc';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table :rows="new \Illuminate\Pagination\LengthAwarePaginator([['name' => 'Ana']], 30, 10, 2, ['pageName' => 'users'])" sortable /></div>
            BLADE;
        }
    })->assertSeeHtml('wire:click="'.e("\$set('sortBy', 'name', false); \$set('sortDirection', 'desc', false); resetPage('users')").'"');
});

test('a livewire table without sort properties sorts through a link that keeps the scroll', function () {
    $html = Livewire::test(new class extends Component
    {
        public function render()
        {
            return <<<'BLADE'
                <div><tk:table :rows="[['name' => 'Ana']]" sortable /></div>
            BLADE;
        }
    })->html();

    $this->assertMatchesRegularExpression('/<a(?=[^>]*wire:navigate\.preserve-scroll)(?=[^>]*wire:current\.ignore)(?=[^>]*data-tallkit-refocus="sort")[^>]*href="[^"]*sortBy=name/', $html);
    $this->assertDoesNotMatchRegularExpression('/wire:navigate[\s>=]/', $html);
});

test('a livewire table with sort properties and no pagination commits the sort', function () {
    Livewire::test(new class extends Component
    {
        public ?string $sortBy = null;

        public string $sortDirection = 'asc';

        public function render()
        {
            return <<<'BLADE'
                <div><tk:table :rows="[['name' => 'Ana']]" sortable /></div>
            BLADE;
        }
    })->assertSeeHtml('wire:click="'.e("\$set('sortBy', 'name', false); \$set('sortDirection', 'asc', false); \$commit()").'"');
});

test('a table outside livewire sorts through a link that brings the focus back to its header', function () {
    $html = Blade::render('<tk:table :rows="[[\'name\' => \'Ana\']]" sortable />');

    $this->assertMatchesRegularExpression('/<a(?=[^>]*data-tallkit-refocus-sort="name")[^>]*href="[^"]*sortBy=name/', $html);
    $this->assertStringNotContainsString('preserve-scroll', $html);
    $this->assertNull(TALLKit::tableSortAction('name', 'asc'));
});

test('table writes the max selection in the singular for one result', function () {
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection :max-selection="1" />', ['rows' => $this->rows]);

    $this->assertStringContainsString('At most 1 result can be selected at once.', $html);

    app()->setLocale('pt_BR');
    $html = Blade::render('<tk:table :rows="$rows" :cols="[\'name\']" row-selection :max-selection="1000" />', ['rows' => $this->rows]);

    $this->assertStringContainsString('No máximo 1.000 resultados podem ser selecionados de uma vez.', $html);
});

test('the toolbar clear button calls clear-action, or the method an old clearable string names', function () {
    $this->assertStringContainsString('wire:click="resetFilters"', Blade::render('<tk:table.toolbar :active="1" clear-action="resetFilters" />'));
    $this->assertStringContainsString('wire:click="resetFilters"', Blade::render('<tk:table.toolbar :active="1" clearable clear-action="resetFilters" />'));
    $this->assertStringContainsString('wire:click="resetFilters"', Blade::render('<tk:table.toolbar :active="1" clearable="resetFilters" />'));
    $this->assertStringNotContainsString('wire:click', Blade::render('<tk:table.toolbar :active="1" clearable="true" />'));
    $this->assertStringNotContainsString('Clear filters', Blade::render('<tk:table.toolbar :active="1" clearable="false" />'));
});

test('the scroll area disconnects its resize observer when Alpine destroys it', function () {
    $html = Blade::render('<tk:table :rows="[[\'name\' => \'Ana\']]" />');

    expect($html)
        ->toContain('const observer = new ResizeObserver(')
        ->toContain('Alpine.onElRemoved($el, () => observer.disconnect())');
});
