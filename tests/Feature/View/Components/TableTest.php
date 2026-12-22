<?php

namespace TALLKit\Tests\Feature\View\Components;

use Illuminate\Support\Facades\Blade;
use TALLKit\Facades\TALLKit;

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
    $this->assertStringContainsString('$el.indeterminate = selected.length > 0', $true);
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

    $this->assertSame(substr_count(Blade::render('<tk:table toggleable :rows="$rows" />', ['rows' => $rows]), 'aria-label="Hide column"') - 1, substr_count($html, 'aria-label="Hide column"'));
});

test('a details row is shown only under a visible row', function () {
    $this->assertStringContainsString('[[data-expanded=open]:not([hidden])+&]:table-row', Blade::render('<tk:table.row.expanded>D</tk:table.row.expanded>'));
});

test('a column can be kept from being hidden', function () {
    $rows = [['id' => 1, 'name' => 'A', 'v' => 2]];
    $html = Blade::render('<tk:table toggleable :rows="$rows" column-name:toggleable="0" cell-name:toggleable="0" />', ['rows' => $rows]);

    $this->assertDoesNotMatchRegularExpression('/<th[^>]*data-tallkit-column-key="name"(?:(?!<\/th>).)*Hide column/s', $html);
    $this->assertMatchesRegularExpression('/<th[^>]*data-tallkit-column-key="v"(?:(?!<\/th>).)*Hide column/s', $html);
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
