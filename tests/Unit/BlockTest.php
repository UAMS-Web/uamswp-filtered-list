<?php

/**
 * UAMSWeb\FilteredList\Block, with WordPress mocked and TablePress replaced by its double.
 *
 * Rendering uses a fixture style template that prints the view it receives, so these
 * tests check what Block::render() hands a template. The cards template's own markup
 * is checked end to end against a WordPress site.
 *
 * @see includes/Block.php
 * @see tests/Unit/fixtures/dump-view.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

require_once __DIR__.'/Doubles/tablepress-helpers.php';

/**
 * An item with only the fields the filter tests read.
 *
 * @param  array<string, list<string>>  $values
 * @param  list<string>  $options
 */
function uamswp_fl_item(string $name, array $values = [], string $group = '', array $options = []): Item
{
    return new Item(name: $name, group: $group, values: $values, options: $options);
}

/**
 * Columns for the filter tests: a group, two filters, a fact, three yes/no options and a hidden column.
 *
 * @return list<Column>
 */
function uamswp_fl_columns(): array
{
    return [
        new Column('programname', 'Program Name', 0, 'name'),
        new Column('level', 'Degree level', 1, 'filter'),
        new Column('oncampus', 'On Campus', 2, 'option'),
        new Column('length', 'Length', 3, 'fact'),
        new Column('school', 'School', 4, 'group'),
        new Column('online', 'Online', 5, 'option'),
        new Column('pace', 'Pace', 6, 'filter'),
        new Column('hybrid', 'Hybrid', 7, 'option'),
        new Column('notes', 'Notes', 8, 'hidden'),
    ];
}

/**
 * Route the cards style, and an "other" style, to the fixture templates.
 */
function uamswp_fl_fixture_styles(): void
{
    $fixtures = __DIR__.'/fixtures';

    Filters\expectApplied('uamswp_filtered_list_styles')->andReturn([
        'cards' => ['label' => 'Cards', 'template' => $fixtures.'/dump-view.php'],
        'other' => ['label' => 'Other', 'template' => $fixtures.'/dump-view-other.php'],
        'missing' => ['label' => 'Missing', 'template' => $fixtures.'/no-such-template.php'],
    ]);
}

/**
 * Render the block and decode what the fixture template printed.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{template: string, view: array<string, mixed>}
 */
function uamswp_fl_render_view(array $attributes): array
{
    $decoded = json_decode(Block::render($attributes), true);

    expect($decoded)->toBeArray();

    /** @var array{template: string, view: array<string, mixed>} $decoded */
    return $decoded;
}

/**
 * The notice markup an editor sees.
 */
function uamswp_fl_notice(string $message): string
{
    return '<div class="uamswp-fl-notice" role="note"><p>'.$message.'</p></div>';
}

beforeEach(function (): void {
    uamswp_fl_tablepress_install([
        '7' => [
            'name' => 'Programs',
            'data' => [
                ['Program Name', 'Credential', 'Program Level', 'College', 'Online'],
                ['Pharmacy', 'PharmD', 'Professional', 'College of Pharmacy', ''],
                ['Nursing', 'BSN', 'Undergraduate', 'College of Nursing', 'Yes'],
            ],
            'visibility' => ['rows' => [1, 1, 1]],
        ],
        '8' => ['name' => 'No name column', 'data' => [['College'], ['College of Nursing']]],
    ]);

    Functions\when('is_wp_error')->alias(static fn (mixed $value): bool => $value instanceof WP_Error);
    Functions\when('__')->returnArg();
    Functions\when('esc_html')->returnArg();
    Functions\when('sanitize_text_field')->returnArg();
    Functions\when('current_user_can')->justReturn(true);
    Functions\when('wp_unique_id')->alias(static fn (string $prefix): string => $prefix.'1');
    Functions\when('sanitize_html_class')->alias(static fn (string $value): string => (string) preg_replace('/[^A-Za-z0-9_-]/', '', $value));
    Functions\when('get_block_wrapper_attributes')->alias(static function (array $extra): string {
        $extra['class'] = 'wp-block '.$extra['class'];

        return implode(' ', array_map(static fn (string $name, string $value): string => $name.'="'.$value.'"', array_keys($extra), $extra));
    });
});

afterEach(function (): void {
    uamswp_fl_tablepress_remove();
});

it('orders filter choices alphabetically, naturally and without regard to case', function (): void {
    $groups = Block::groups([
        uamswp_fl_item('A', ['level' => ['Residency', 'Certificate', 'Level 10']]),
        uamswp_fl_item('B', ['level' => ['Professional', 'Graduate', 'apprenticeship', 'Level 9']]),
        uamswp_fl_item('C', ['level' => ['Fellowship', 'Undergraduate', 'Graduate']]),
    ], [new Column('level', 'Level', 0, 'filter')], 'Format');

    expect($groups[0]['choices'])->toBe(['apprenticeship', 'Certificate', 'Fellowship', 'Graduate', 'Level 9', 'Level 10', 'Professional', 'Residency', 'Undergraduate']);
});

it('builds the group dropdown first, then the filters and options in column order', function (): void {
    $groups = Block::groups([
        uamswp_fl_item('A', ['level' => ['Masters'], 'pace' => ['Full-time']], 'College B', ['Online', 'Hybrid']),
        uamswp_fl_item('B', ['level' => ['Doctoral'], 'pace' => ['Part-time'], 'length' => ['2 years']], 'College A', ['On Campus']),
    ], uamswp_fl_columns(), 'Delivery');

    expect($groups)->toBe([
        ['id' => 'group', 'label' => 'School', 'control' => 'select', 'source' => 'group', 'key' => '', 'choices' => ['College A', 'College B']],
        ['id' => 'f-level', 'label' => 'Degree level', 'control' => 'checkbox', 'source' => 'values', 'key' => 'level', 'choices' => ['Doctoral', 'Masters']],
        ['id' => 'options', 'label' => 'Delivery', 'control' => 'checkbox', 'source' => 'options', 'key' => '', 'choices' => ['On Campus', 'Online', 'Hybrid']],
        ['id' => 'f-pace', 'label' => 'Pace', 'control' => 'checkbox', 'source' => 'values', 'key' => 'pace', 'choices' => ['Full-time', 'Part-time']],
    ]);
});

it('offers only the options some item has, in column order', function (): void {
    $groups = Block::groups([
        uamswp_fl_item('A', [], '', ['Hybrid']),
        uamswp_fl_item('B', [], '', ['Hybrid', 'On Campus']),
    ], uamswp_fl_columns(), 'Format');

    expect($groups)->toHaveCount(1)
        ->and($groups[0]['choices'])->toBe(['On Campus', 'Hybrid']);
});

it('leaves out a group with fewer than two choices', function (): void {
    $groups = Block::groups([
        uamswp_fl_item('A', ['level' => ['Masters']], 'College A', ['Online']),
        uamswp_fl_item('B', ['level' => ['Masters']], 'College A', ['Online']),
    ], uamswp_fl_columns(), 'Format');

    expect($groups)->toBe([]);
});

it('makes a filter with many choices a dropdown', function (int $count, string $control): void {
    $items = array_map(static fn (int $n): Item => uamswp_fl_item('P'.$n, ['level' => ['Level '.$n]]), range(1, $count));

    expect(Block::groups($items, [new Column('level', 'Level', 0, 'filter')], 'Format')[0]['control'])->toBe($control);
})->with([
    'at the limit' => [8, 'checkbox'],
    'over the limit' => [9, 'select'],
]);

it('sets the checkbox limit', function (): void {
    expect(Block::max_checkboxes())->toBe(8);
});

it('lists groups once each, naturally and without regard to case, and leaves out blanks', function (): void {
    $groups = Block::group_names([
        uamswp_fl_item('A', [], 'b College'),
        uamswp_fl_item('B', [], ''),
        uamswp_fl_item('C', [], 'College 10'),
        uamswp_fl_item('D', [], 'College 9'),
        uamswp_fl_item('E', [], 'b College'),
        uamswp_fl_item('F', [], 'a College'),
    ]);

    expect($groups)->toBe(['a College', 'b College', 'College 9', 'College 10']);
});

it('gives a card the values it has in each group', function (): void {
    $item = uamswp_fl_item('A', ['level' => ['Masters', 'Doctoral']], 'College A', ['Online']);
    $blank = uamswp_fl_item('B');

    expect(Block::item_choices($item, ['source' => 'group', 'key' => '']))->toBe(['College A'])
        ->and(Block::item_choices($blank, ['source' => 'group', 'key' => '']))->toBe([])
        ->and(Block::item_choices($item, ['source' => 'options', 'key' => '']))->toBe(['Online'])
        ->and(Block::item_choices($item, ['source' => 'values', 'key' => 'level']))->toBe(['Masters', 'Doctoral'])
        ->and(Block::item_choices($item, ['source' => 'values', 'key' => 'pace']))->toBe([]);
});

it('lists a card\'s facts in column order, with its options as one fact', function (): void {
    $item = uamswp_fl_item('A', ['level' => ['Masters'], 'length' => ['2 years'], 'pace' => ['Full-time', 'Part-time'], 'notes' => ['hidden']], 'College A', ['Online', 'Hybrid']);

    expect(Block::facts($item, uamswp_fl_columns(), 'Delivery'))->toBe([
        ['label' => 'Degree level', 'values' => ['Masters']],
        ['label' => 'Delivery', 'values' => ['Online', 'Hybrid']],
        ['label' => 'Length', 'values' => ['2 years']],
        ['label' => 'Pace', 'values' => ['Full-time', 'Part-time']],
    ]);
});

it('leaves out facts a card has no value for', function (): void {
    expect(Block::facts(uamswp_fl_item('A', ['pace' => ['Full-time']]), uamswp_fl_columns(), 'Format'))
        ->toBe([['label' => 'Pace', 'values' => ['Full-time']]]);
});

it('lists the table columns after Item in column order, with the options as one', function (): void {
    $columns = [...uamswp_fl_columns(), new Column('dept', 'Department', 9, 'subgroup'), new Column('cred', 'Credential', 10, 'subtitle')];

    expect(Block::table_headers($columns, 'Delivery'))->toBe([
        ['key' => 'level', 'label' => 'Degree level'],
        ['key' => 'options', 'label' => 'Delivery'],
        ['key' => 'length', 'label' => 'Length'],
        ['key' => 'group', 'label' => 'School'],
        ['key' => 'pace', 'label' => 'Pace'],
        ['key' => 'subgroup', 'label' => 'Department'],
    ]);
});

it('fills a table cell from the item', function (string $key, string $expected): void {
    $item = new Item(name: 'Nursing', group: 'College of Nursing', subgroup: 'Nursing Science', values: ['pace' => ['Full-time', 'Part-time']], options: ['Online', 'Hybrid']);

    expect(Block::table_cell($item, $key))->toBe($expected);
})->with([
    'group' => ['group', 'College of Nursing'],
    'subgroup' => ['subgroup', 'Nursing Science'],
    'options' => ['options', 'Online, Hybrid'],
    'a value column' => ['pace', 'Full-time, Part-time'],
    'a column the item has no value in' => ['length', ''],
]);

it('makes one choice of spellings that differ only in case, in the spelling used most', function (): void {
    $items = [
        uamswp_fl_item('A', ['level' => ['online']], 'college of nursing', ['Evening', 'evening']),
        uamswp_fl_item('B', ['level' => ['Online', 'Café']], 'College of Nursing', ['Weekend']),
        uamswp_fl_item('C', ['level' => ['Online', 'CAFÉ']], 'College of Pharmacy'),
        uamswp_fl_item('D', ['level' => ['2024']]),
    ];
    $columns = [
        new Column('college', 'College', 0, 'group'),
        new Column('level', 'Level', 1, 'filter'),
        new Column('weekend', 'Weekend', 2, 'option'),
        new Column('evening', 'Evening', 3, 'option'),
        new Column('evening-2', 'evening', 4, 'option'),
    ];

    expect(array_column(Block::groups($items, $columns, 'Options'), 'choices'))->toBe([
        ['college of nursing', 'College of Pharmacy'],
        ['2024', 'Café', 'Online'],
        ['Weekend', 'Evening'],
    ]);
});

it('leaves out a filter whose only choices are one word in two spellings', function (): void {
    $items = [uamswp_fl_item('A', ['level' => ['online']]), uamswp_fl_item('B', ['level' => ['Online']])];

    expect(Block::groups($items, [new Column('level', 'Level', 0, 'filter')], 'Options'))->toBe([]);
});

it('summarizes an item for the compact rows', function (): void {
    $item = uamswp_fl_item('A', ['level' => ['Masters'], 'pace' => ['Full-time', 'Part-time']], 'College A', ['Online']);

    expect(Block::summary($item, uamswp_fl_columns(), 'Format'))->toBe('College A | Masters | Online | Full-time, Part-time')
        ->and(Block::summary(uamswp_fl_item('B', ['pace' => ['Full-time']]), uamswp_fl_columns(), 'Format'))->toBe('Full-time')
        ->and(Block::summary(uamswp_fl_item('C', [], 'College C'), uamswp_fl_columns(), 'Format'))->toBe('College C')
        ->and(Block::summary(uamswp_fl_item('D'), uamswp_fl_columns(), 'Format'))->toBe('');
});

it('writes the attributes the script filters by, escaped', function (): void {
    Functions\when('esc_attr')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES));
    $item = uamswp_fl_item('A "quoted"', ['level' => ['Masters', 'Dual degree']], 'College A', ['Online']);
    $groups = [
        ['source' => 'group', 'key' => '', 'choices' => ['College A', 'College B']],
        ['source' => 'values', 'key' => 'level', 'choices' => ['Certificate', 'Dual Degree', 'Masters']],
        ['source' => 'options', 'key' => '', 'choices' => ['Hybrid', 'Online']],
        ['source' => 'values', 'key' => 'pace', 'choices' => ['Full-time', 'Part-time']],
    ];

    expect(Block::item_attributes($item, $groups))
        ->toBe('data-fl-card data-search="a &quot;quoted&quot; college a masters dual degree online" data-fl-g-0="0" data-fl-g-1="1 2" data-fl-g-2="1" data-fl-g-3=""')
        ->and(Block::item_attributes($item, []))->toBe('data-fl-card data-search="a &quot;quoted&quot; college a masters dual degree online"');
});

it('names each column role for the editor', function (): void {
    expect(Block::role_labels())->toBe([
        ['value' => 'name', 'label' => 'Name'],
        ['value' => 'subtitle', 'label' => 'Subtitle, after the name'],
        ['value' => 'group', 'label' => 'Group (dropdown filter)'],
        ['value' => 'subgroup', 'label' => 'Subgroup, after the group'],
        ['value' => 'filter', 'label' => 'Filter, and show on the card'],
        ['value' => 'filter-only', 'label' => 'Filter only'],
        ['value' => 'detail-filter', 'label' => 'Filter and show in details'],
        ['value' => 'fact', 'label' => 'Show on the card only'],
        ['value' => 'option', 'label' => 'Yes/no option in the shared group'],
        ['value' => 'description', 'label' => 'Description'],
        ['value' => 'url', 'label' => 'Page link'],
        ['value' => 'keywords', 'label' => 'Search keywords, not shown'],
        ['value' => 'hidden', 'label' => 'Do not use'],
    ]);
});

it('registers the block from its folder with the render callback', function (): void {
    Functions\expect('register_block_type')
        ->once()
        ->with(dirname(UAMSWP_FILTERED_LIST_FILE).'/blocks/filtered-list', ['render_callback' => [Block::class, 'render']]);
    Functions\when('wp_styles')->justReturn((object) ['registered' => []]);

    Block::register();
});

it('versions the block stylesheets by their file times', function (): void {
    $folder = dirname(UAMSWP_FILTERED_LIST_FILE).'/blocks/filtered-list';
    $saved = ['style.css' => filemtime($folder.'/style.css'), 'editor.css' => filemtime($folder.'/editor.css')];
    touch($folder.'/style.css', 1_000_000_000);
    touch($folder.'/editor.css', 1_000_000_100);

    $styles = (object) ['registered' => [
        'uamswp-filtered-list-style' => (object) ['ver' => false],
        'uamswp-filtered-list-editor-style' => (object) ['ver' => false],
    ]];
    Functions\when('register_block_type')->justReturn(false);
    Functions\when('wp_styles')->justReturn($styles);

    try {
        Block::register();
        clearstatcache();
        // Read the times back the way the code under test does: the test runner's file wrapper can report them a second off.
        $expected = ['style' => (string) filemtime($folder.'/style.css'), 'editor' => (string) filemtime($folder.'/editor.css')];
    } finally {
        foreach ($saved as $file => $time) {
            touch($folder.'/'.$file, (int) $time);
        }
    }

    expect($expected['style'])->not->toBe($expected['editor'])
        ->and($expected['style'])->not->toBe((string) filemtime($folder))
        ->and($styles->registered['uamswp-filtered-list-style']->ver)->toBe($expected['style'])
        ->and($styles->registered['uamswp-filtered-list-editor-style']->ver)->toBe($expected['editor']);
});

it('skips a block stylesheet WordPress has not registered', function (): void {
    $styles = (object) ['registered' => ['uamswp-filtered-list-editor-style' => (object) ['ver' => false]]];
    Functions\when('register_block_type')->justReturn(false);
    Functions\when('wp_styles')->justReturn($styles);

    Block::register();

    expect(array_keys($styles->registered))->toBe(['uamswp-filtered-list-editor-style'])
        ->and($styles->registered['uamswp-filtered-list-editor-style']->ver)->toBeString();
});

it('hands the editor script the tables, styles and import link', function (): void {
    uamswp_fl_fixture_styles();
    Functions\when('admin_url')->alias(static fn (string $path): string => 'https://example.test/wp-admin/'.$path);
    Functions\when('wp_json_encode')->alias(static fn (mixed $data): string|false => json_encode($data));

    $expected = [
        'tablepressActive' => true,
        'tables' => [['id' => '7', 'name' => 'Programs'], ['id' => '8', 'name' => 'No name column']],
        'styles' => [
            ['value' => 'cards', 'label' => 'Cards'],
            ['value' => 'other', 'label' => 'Other'],
            ['value' => 'missing', 'label' => 'Missing'],
        ],
        'importUrl' => 'https://example.test/wp-admin/admin.php?page=tablepress_import',
        'roles' => Block::role_labels(),
        'singleRoles' => Column::single_roles(),
        'repeatableRoles' => Column::repeatable_roles(),
        'backgrounds' => [
            ['value' => 'bg-white', 'label' => 'White'],
            ['value' => 'bg-gray', 'label' => 'Gray'],
            ['value' => 'bg-auto', 'label' => 'Auto'],
        ],
        'widths' => [
            ['value' => 'wide', 'label' => 'Wide (1020px)'],
            ['value' => 'content', 'label' => 'Content (630px)'],
        ],
    ];

    Functions\expect('wp_add_inline_script')
        ->once()
        ->with(Block::EDITOR_HANDLE, 'window.uamswpFilteredList = '.json_encode($expected).';', 'before');
    Functions\expect('wp_set_script_translations')
        ->once()
        ->with(Block::EDITOR_HANDLE, 'uamswp-filtered-list', dirname(UAMSWP_FILTERED_LIST_FILE).'/languages');

    Block::editor_data();
});

it('shows an editor why the block is empty', function (array $attributes, string $message): void {
    uamswp_fl_fixture_styles();

    expect(Block::render($attributes))->toBe(uamswp_fl_notice($message));
})->with([
    'no table chosen' => [['displayStyle' => 'cards'], 'Choose a TablePress table in the Filtered List block settings.'],
    'a table ID that is not text' => [['tableId' => ['7']], 'Choose a TablePress table in the Filtered List block settings.'],
    'a table that cannot be loaded' => [['tableId' => '99'], 'TablePress table 99 could not be loaded. It may have been deleted.'],
    'a table with no name column' => [['tableId' => '8'], 'This table has no name column. Choose the column that holds the names under Columns in the block settings.'],
    'a name column set to another role' => [['tableId' => '7', 'columns' => ['programname' => 'hidden']], 'This table has no name column. Choose the column that holds the names under Columns in the block settings.'],
    'a style whose template is missing' => [['tableId' => '7', 'displayStyle' => 'missing'], 'The chosen display style\'s template is missing.'],
]);

it('shows an editor that TablePress is needed', function (): void {
    uamswp_fl_tablepress_remove();

    expect(Block::render(['tableId' => '7']))
        ->toBe(uamswp_fl_notice('The Filtered List block needs the TablePress plugin to be active.'));
});

it('shows a visitor nothing when the block cannot render', function (): void {
    Functions\when('current_user_can')->alias(static fn (string $capability): bool => $capability !== 'edit_posts');
    uamswp_fl_tablepress_remove();

    expect(Block::render(['tableId' => '7']))->toBe('');
});

it('hands the template the items, columns, filters and settings', function (): void {
    uamswp_fl_fixture_styles();

    $view = uamswp_fl_render_view(['tableId' => '7', 'heading' => '  Our programs  ', 'headingLevel' => 3, 'showFilters' => false]);

    expect($view)->toBe([
        'template' => 'dump-view.php',
        'view' => [
            'id' => 'uamswp-fl-1',
            'items' => ['Nursing (BSN)', 'Pharmacy (PharmD)'],
            'columns' => [
                ['key' => 'programname', 'label' => 'Program Name', 'index' => 0, 'role' => 'name', 'suggested' => 'name'],
                ['key' => 'credential', 'label' => 'Credential', 'index' => 1, 'role' => 'subtitle', 'suggested' => 'subtitle'],
                ['key' => 'programlevel', 'label' => 'Program Level', 'index' => 2, 'role' => 'filter', 'suggested' => 'filter'],
                ['key' => 'college', 'label' => 'College', 'index' => 3, 'role' => 'group', 'suggested' => 'group'],
                ['key' => 'online', 'label' => 'Online', 'index' => 4, 'role' => 'option', 'suggested' => 'option'],
            ],
            'groups' => [
                ['id' => 'group', 'label' => 'College', 'control' => 'select', 'source' => 'group', 'key' => '', 'choices' => ['College of Nursing', 'College of Pharmacy']],
                ['id' => 'f-programlevel', 'label' => 'Program Level', 'control' => 'checkbox', 'source' => 'values', 'key' => 'programlevel', 'choices' => ['Professional', 'Undergraduate']],
            ],
            'options_label' => 'Options',
            'noun' => ['singular' => 'item', 'plural' => 'items'],
            'heading' => 'Our programs',
            'heading_level' => 3,
            'hide_heading' => false,
            'description' => '',
            'background' => 'bg-auto',
            'more' => null,
            'theme_buttons' => false,
            'show_filters' => false,
            'filters_width' => 'content',
            'wrapper_attributes' => 'class="wp-block uamswp-fl uams-module alignfull bg-auto uamswp-fl--wide" aria-labelledby="uamswp-fl-1-heading"',
        ],
    ]);
});

it('applies the column roles an editor chose', function (): void {
    uamswp_fl_fixture_styles();

    $view = uamswp_fl_render_view(['tableId' => '7', 'columns' => ['programlevel' => 'fact', 'college' => 'hidden']])['view'];

    expect($view['groups'])->toBe([])
        ->and(array_column($view['columns'], 'role', 'key'))->toBe(['programname' => 'name', 'credential' => 'subtitle', 'programlevel' => 'fact', 'college' => 'hidden', 'online' => 'option']);
});

it('keeps a column hidden in TablePress off the page and out of the search text', function (string $style): void {
    $html = uamswp_fl_render_html(['tableId' => '11', 'displayStyle' => $style]);

    expect($html)->toContain('Room 4')
        ->and($html)->not->toContain('501-555-0100')
        ->and($html)->not->toContain('Home phone');
})->with(['cards', 'list', 'table']);

it('ignores column roles that are not a list', function (): void {
    uamswp_fl_fixture_styles();

    expect(array_column(uamswp_fl_render_view(['tableId' => '7', 'columns' => 'college=hidden'])['view']['columns'], 'role', 'key')['college'])->toBe('group');
});

it('names the yes/no options group as the editor chose, or Options', function (mixed $label, string $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = $label === null ? ['tableId' => '7'] : ['tableId' => '7', 'optionsLabel' => $label];

    expect(uamswp_fl_render_view($attributes)['view']['options_label'])->toBe($expected);
})->with([
    'missing' => [null, 'Options'],
    'blank' => ['   ', 'Options'],
    'not text' => [['Delivery'], 'Options'],
    'chosen' => ['  Delivery  ', 'Delivery'],
]);

it('reads a numeric table ID', function (): void {
    uamswp_fl_fixture_styles();

    expect(uamswp_fl_render_view(['tableId' => 7])['view']['items'])->toBe(['Nursing (BSN)', 'Pharmacy (PharmD)']);
});

it('uses the chosen style, and the cards style when none is chosen', function (array $attributes, string $template): void {
    uamswp_fl_fixture_styles();

    expect(uamswp_fl_render_view(['tableId' => '7'] + $attributes)['template'])->toBe($template);
})->with([
    'another style' => [['displayStyle' => 'other'], 'dump-view-other.php'],
    'no style' => [[], 'dump-view.php'],
    'a style that is not text' => [['displayStyle' => 5], 'dump-view.php'],
]);

it('requires a heading, falling back to the plural noun, capitalized and hidden', function (mixed $heading, array $noun, string $expected, bool $hidden): void {
    uamswp_fl_fixture_styles();
    $attributes = ['tableId' => '7'] + $noun + ($heading === null ? [] : ['heading' => $heading]);
    $view = uamswp_fl_render_view($attributes)['view'];

    expect($view['heading'])->toBe($expected)
        ->and($view['hide_heading'])->toBe($hidden);
})->with([
    'missing' => [null, [], 'Items', true],
    'blank' => ['   ', [], 'Items', true],
    'not text' => [['Nursing'], [], 'Items', true],
    'missing, with a noun' => [null, ['itemSingular' => 'medication', 'itemPlural' => 'medications'], 'Medications', true],
    'set' => ['Graduate programs', [], 'Graduate programs', false],
]);

it('names what the list holds, or item and items', function (array $attributes, array $expected): void {
    uamswp_fl_fixture_styles();

    expect(uamswp_fl_render_view(['tableId' => '7'] + $attributes)['view']['noun'])->toBe($expected);
})->with([
    'missing' => [[], ['singular' => 'item', 'plural' => 'items']],
    'set, trimmed' => [['itemSingular' => ' medication ', 'itemPlural' => ' medications '], ['singular' => 'medication', 'plural' => 'medications']],
    'singular only' => [['itemSingular' => 'program'], ['singular' => 'item', 'plural' => 'items']],
    'plural only' => [['itemPlural' => 'programs'], ['singular' => 'item', 'plural' => 'items']],
    'blank' => [['itemSingular' => ' ', 'itemPlural' => 'programs'], ['singular' => 'item', 'plural' => 'items']],
    'not text' => [['itemSingular' => ['program'], 'itemPlural' => ['programs']], ['singular' => 'item', 'plural' => 'items']],
]);

it('hides the heading only when the setting is exactly on', function (mixed $setting, bool $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = ['tableId' => '7', 'heading' => 'Graduate programs'] + ($setting === null ? [] : ['hideHeading' => $setting]);

    expect(uamswp_fl_render_view($attributes)['view']['hide_heading'])->toBe($expected);
})->with([
    'missing' => [null, false],
    'on' => [true, true],
    'off' => [false, false],
    'a truthy value that is not true' => ['yes', false],
]);

it('reads the description, trimmed', function (mixed $description, string $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = $description === null ? ['tableId' => '7'] : ['tableId' => '7', 'description' => $description];

    expect(uamswp_fl_render_view($attributes)['view']['description'])->toBe($expected);
})->with([
    'missing' => [null, ''],
    'not text' => [['Find a program'], ''],
    'set' => ['  Find a program.  ', 'Find a program.'],
]);

it('wraps the block in a full-width UAMS module with the chosen background', function (mixed $background, string $expected, string $classes): void {
    uamswp_fl_fixture_styles();
    $attributes = $background === null ? ['tableId' => '7'] : ['tableId' => '7', 'backgroundColor' => $background];
    $view = uamswp_fl_render_view($attributes)['view'];

    expect($view['background'])->toBe($expected)
        ->and($view['wrapper_attributes'])->toBe('class="wp-block uamswp-fl uams-module alignfull '.$classes.' uamswp-fl--wide" aria-labelledby="uamswp-fl-1-heading"');
})->with([
    'missing' => [null, 'bg-auto', 'bg-auto'],
    'gray' => ['bg-gray', 'bg-gray', 'bg-gray'],
    'white' => ['bg-white', 'bg-white', 'bg-white'],
    'not offered' => ['bg-purple', 'bg-auto', 'bg-auto'],
    'a retired vivid color' => ['bg-teal', 'bg-auto', 'bg-auto'],
]);

it('holds the content to the chosen width, with Wide the default', function (mixed $width, string $class): void {
    uamswp_fl_fixture_styles();
    $attributes = $width === null ? ['tableId' => '7'] : ['tableId' => '7', 'contentWidth' => $width];

    expect(uamswp_fl_render_view($attributes)['view']['wrapper_attributes'])
        ->toBe('class="wp-block uamswp-fl uams-module alignfull bg-auto '.$class.'" aria-labelledby="uamswp-fl-1-heading"');
})->with([
    'missing' => [null, 'uamswp-fl--wide'],
    'wide' => ['wide', 'uamswp-fl--wide'],
    'content' => ['content', 'uamswp-fl--content'],
    'not offered' => ['full', 'uamswp-fl--wide'],
    'not text' => [['content'], 'uamswp-fl--wide'],
]);

it('holds the search and filter panel to its own width, with Content the default', function (mixed $width, string $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = $width === null ? ['tableId' => '7'] : ['tableId' => '7', 'filtersWidth' => $width];
    $view = uamswp_fl_render_view($attributes)['view'];

    expect($view['filters_width'])->toBe($expected)
        ->and($view['wrapper_attributes'])->toContain('uamswp-fl--wide');
})->with([
    'missing' => [null, 'content'],
    'content' => ['content', 'content'],
    'wide' => ['wide', 'wide'],
    'not offered' => ['full', 'content'],
    'not text' => [['wide'], 'content'],
]);

it('ignores the retired panel style, outlines and grouping settings', function (array $retired): void {
    uamswp_fl_fixture_styles();
    $view = uamswp_fl_render_view(['tableId' => '7', 'backgroundColor' => 'bg-red'] + $retired)['view'];

    expect($view['wrapper_attributes'])->toBe('class="wp-block uamswp-fl uams-module alignfull bg-auto uamswp-fl--wide" aria-labelledby="uamswp-fl-1-heading"')
        ->and($view)->not->toHaveKeys(['group_by', 'on_color']);
})->with([
    'Darker shade panels' => [['panelStyle' => 'shade']],
    'the white panel' => [['panelStyle' => 'white']],
    'outlines off' => [['outlines' => false]],
    'a grouping column' => [['groupBy' => 'programlevel', 'displayStyle' => 'grouped']],
]);

it('gives the module the anchor as its ID', function (mixed $anchor, string $id): void {
    uamswp_fl_fixture_styles();

    expect(uamswp_fl_render_view(['tableId' => '7', 'anchor' => $anchor])['view']['wrapper_attributes'])
        ->toBe('class="wp-block uamswp-fl uams-module alignfull bg-auto uamswp-fl--wide" aria-labelledby="uamswp-fl-1-heading"'.$id);
})->with([
    'set' => ['graduate-programs', ' id="graduate-programs"'],
    'with characters an ID cannot hold' => ['grad "programs"', ' id="gradprograms"'],
    'empty' => ['', ''],
    'nothing left once cleaned' => ['"!"', ''],
    'not text' => [['items'], ''],
]);

it('hands the template the link to more', function (): void {
    uamswp_fl_fixture_styles();
    Functions\when('esc_url_raw')->returnArg();

    expect(uamswp_fl_render_view(['tableId' => '7', 'showMore' => true, 'moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/'])['view']['more'])
        ->toBe(['intro' => '', 'text' => 'Explore all programs', 'url' => 'https://example.test/', 'description' => '']);
});

it('keeps the heading level between 2 and 5', function (mixed $level, int $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = $level === null ? ['tableId' => '7'] : ['tableId' => '7', 'headingLevel' => $level];

    expect(uamswp_fl_render_view($attributes)['view']['heading_level'])->toBe($expected);
})->with([
    'missing' => [null, 2],
    'not a number' => ['high', 2],
    'a numeric string' => ['4', 4],
    'below the range' => [1, 2],
    'the bottom of the range' => [2, 2],
    'the top of the range' => [5, 5],
    'above the range' => [9, 5],
]);

it('shows filters unless they are turned off', function (mixed $setting, bool $expected): void {
    uamswp_fl_fixture_styles();
    $attributes = $setting === null ? ['tableId' => '7'] : ['tableId' => '7', 'showFilters' => $setting];

    expect(uamswp_fl_render_view($attributes)['view']['show_filters'])->toBe($expected);
})->with([
    'missing' => [null, true],
    'on' => [true, true],
    'off' => [false, false],
    'a truthy value' => ['yes', true],
    'a falsy value' => [0, false],
]);

// Normalized column headers used as keys.
// cspell:ignore programname programlevel oncampus gradprograms

/**
 * Render a block with the real templates, with WordPress's escaping and translation functions passed through.
 *
 * @param  array<string, mixed>  $attributes
 */
function uamswp_fl_render_html(array $attributes): string
{
    uamswp_fl_tablepress_install([
        '7' => [
            'name' => 'Programs',
            'data' => [
                ['Program Name', 'Credential', 'Program Level', 'College'],
                ['Pharmacy', 'PharmD', 'Professional', 'College of Pharmacy'],
                ['Nursing', 'BSN', 'Undergraduate', 'College of Nursing'],
            ],
        ],
        '9' => [
            'name' => 'Names only',
            'data' => [['Program Name', 'Credential'], ['Pharmacy', 'PharmD'], ['Nursing', 'BSN']],
        ],
        '10' => ['name' => 'One row', 'data' => [['Name'], ['Aspirin']]],
        '12' => [
            'name' => 'Similar choices',
            'data' => [['Name', 'Blood'], ['Ann', 'A+'], ['Bob', 'A'], ['Cy', 'B'], ['Dee', 'A-'], ['Eve', 'b'], ['Flo', 'B, A+']],
        ],
        '11' => [
            'name' => 'A hidden column',
            'data' => [['Name', 'Home phone', 'Office'], ['Jane Doe', '501-555-0100', 'Room 4']],
            'visibility' => ['rows' => [1, 1], 'columns' => [1, 0, 1]],
        ],
    ]);
    foreach (['esc_attr', 'esc_url', 'sanitize_title', 'wp_kses_post'] as $function) {
        Functions\when($function)->returnArg();
    }
    Functions\when('esc_html_e')->echoArg();
    Functions\when('esc_attr_e')->echoArg();
    Functions\when('wp_json_encode')->alias(static fn (mixed $value): string => (string) json_encode($value));

    return Block::render($attributes);
}

it('offers Reset filters only when there are filters to reset', function (string $table, bool $filters): void {
    $html = uamswp_fl_render_html(['tableId' => $table, 'itemSingular' => 'program', 'itemPlural' => 'programs']);

    expect($html)->toContain('data-fl-search')
        ->and(str_contains($html, '<button type="reset"'))->toBe($filters)
        ->and($html)->toContain($filters ? 'No programs match your search and filters.' : 'No programs match your search.')
        ->and($html)->toContain($filters ? 'data-fl-reset>Reset filters</button>' : 'data-fl-reset>Clear search</button>');
})->with([
    'group and level filters' => ['7', true],
    'the search box alone' => ['9', false],
]);

it('gives each choice its own value, and each item the values of its own choices', function (string $role, string $pattern): void {
    $html = uamswp_fl_render_html(['tableId' => '12', 'columns' => ['blood' => $role]]);

    preg_match_all($pattern, $html, $choices);
    preg_match_all('/data-fl-g-0="([^"]*)"/', $html, $items);

    $expected = ['A', 'A+', 'A-', 'B'];
    $expected = $role === 'group' ? [...$expected, 'B, A+'] : $expected;

    expect($choices[2])->toBe($expected)
        ->and($choices[1])->toBe(array_map(strval(...), array_keys($expected)))
        ->and($items[1])->toBe($role === 'group' ? ['1', '0', '3', '2', '3', '4'] : ['1', '0', '3', '2', '3', '1 3']);
})->with([
    'checkboxes' => ['filter', '/value="(\d+)">\s*<label[^>]*>([^<]*)</'],
    'a dropdown' => ['group', '/<option value="(\d+)">([^<]*)</'],
]);

it('marks the filter form with the panel width the editor chose', function (array $attributes, string $class): void {
    $html = uamswp_fl_render_html(['tableId' => '7'] + $attributes);

    expect($html)->toContain('<form class="uamswp-fl__filters '.$class.'" role="search"');
})->with([
    'the default' => [[], 'uamswp-fl__filters--content'],
    'wide' => [['filtersWidth' => 'wide'], 'uamswp-fl__filters--wide'],
    'wide inside a Content block' => [['filtersWidth' => 'wide', 'contentWidth' => 'content'], 'uamswp-fl__filters--wide'],
    'not offered' => [['filtersWidth' => 'narrow'], 'uamswp-fl__filters--content'],
]);

it('puts the noun in every label, count and message a visitor reads', function (array $noun, string $one, string $many): void {
    $html = uamswp_fl_render_html(['tableId' => '7'] + $noun);

    expect($html)->toContain('>Search '.$many.'</label>')
        ->and($html)->toContain('aria-label="Filter '.$many.'"')
        ->and($html)->toContain('2 '.$many)
        ->and($html)->toContain('No '.$many.' match your search and filters.')
        ->and($html)->toContain(json_encode('Showing %1$d of %2$d '.$many))
        ->and($html)->toContain(json_encode('Showing all %1$d '.$many))
        ->and($html)->not->toContain('programs');
})->with([
    'the default' => [[], 'item', 'items'],
    'set' => [['itemSingular' => 'medication', 'itemPlural' => 'medications'], 'medication', 'medications'],
]);

it('heads the first column of the table with the singular noun, capitalized', function (array $noun, string $header): void {
    $html = uamswp_fl_render_html(['tableId' => '7', 'displayStyle' => 'table'] + $noun);

    expect($html)->toContain('data-fl-sort="0">'.$header.'<svg')
        ->and(substr_count($html, '<th scope="row" role="rowheader" data-label="'.$header.'">'))->toBe(2);
})->with([
    'the default' => [[], 'Item'],
    'set' => [['itemSingular' => 'program', 'itemPlural' => 'programs'], 'Program'],
    'only one of the pair set' => [['itemSingular' => 'program'], 'Item'],
]);

it('counts one item in the singular', function (): void {
    $html = uamswp_fl_render_html(['tableId' => '10', 'itemSingular' => 'medication', 'itemPlural' => 'medications']);

    expect($html)->toContain('1 medication<')->and($html)->not->toContain('1 medications');
});

it('gives every card the same accent, with no class per group', function (): void {
    $html = uamswp_fl_render_html(['tableId' => '7']);

    expect(substr_count($html, 'class="uamswp-fl__card"'))->toBe(2)
        ->and($html)->not->toContain('accent');
});

it('uses saved column order in the view without changing the source positions', function (): void {
    uamswp_fl_fixture_styles();
    $view = uamswp_fl_render_view(['tableId' => '7', 'columnOrder' => ['online', 'programlevel']])['view'];
    $columns = $view['columns'];
    expect(is_array($columns) ? array_column($columns, 'index') : [])->toBe([4, 2, 0, 1, 3]);
});
