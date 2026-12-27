<?php

/**
 * UAMSWeb\FilteredList\ItemParser: pure PHP, no WordPress.
 *
 * @see includes/ItemParser.php
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;
use UAMSWeb\FilteredList\ItemParser;

/**
 * The header row exactly as version 0.1.0 of the Excel template had it, with three yes/no format columns.
 * Tables imported from it keep working.
 *
 * @return list<string>
 */
function uamswp_fl_template_header(): array
{
    return ['Program Name', 'Credential', 'Program Level', 'College', 'Department', 'On Campus', 'Online', 'Hybrid', 'Location', 'Description', 'Program Page URL', 'Search Keywords'];
}

/**
 * Each column's key and role, from a parse result.
 *
 * @param  list<Column>  $columns
 * @return array<string, string>
 */
function uamswp_fl_roles(array $columns): array
{
    $roles = [];

    foreach ($columns as $column) {
        $roles[$column->key] = $column->role;
    }

    return $roles;
}

it('reads every template column', function (): void {
    $result = ItemParser::parse([
        uamswp_fl_template_header(),
        ['Public Health', 'MPH', 'Graduate, Certificate', 'Fay W. Boozman College of Public Health', 'Epidemiology', 'Yes', '', 'yes', 'Little Rock; Northwest', "First.\nSecond.", 'https://publichealth.uams.edu/', 'epidemiology'],
    ]);

    expect($result['missing'])->toBe([])
        ->and($result['items'])->toHaveCount(1)
        ->and(uamswp_fl_roles($result['columns']))->toBe([
            'programname' => 'name', 'credential' => 'subtitle', 'programlevel' => 'filter', 'college' => 'group',
            'department' => 'subgroup', 'oncampus' => 'option', 'online' => 'option', 'hybrid' => 'option',
            'location' => 'fact', 'description' => 'description', 'programpageurl' => 'url', 'searchkeywords' => 'keywords',
        ]);

    $item = $result['items'][0];

    expect($item->name)->toBe('Public Health')
        ->and($item->subtitle)->toBe('MPH')
        ->and($item->display_name())->toBe('Public Health (MPH)')
        ->and($item->group)->toBe('Fay W. Boozman College of Public Health')
        ->and($item->subgroup)->toBe('Epidemiology')
        ->and($item->values)->toBe(['programlevel' => ['Graduate', 'Certificate'], 'location' => ['Little Rock', 'Northwest']])
        ->and($item->options)->toBe(['On Campus', 'Hybrid'])
        ->and($item->description)->toBe("First.\nSecond.")
        ->and($item->url)->toBe('https://publichealth.uams.edu/')
        ->and($item->keywords)->toBe('epidemiology');
});

it('reads the 0.3 template, with one Format column', function (): void {
    $result = ItemParser::parse([
        ['Program Name', 'Credential', 'Program Level', 'College', 'Department', 'Format', 'Location', 'Description', 'Program Page URL', 'Search Keywords'],
        ['Public Health', 'MPH', 'Graduate', 'Fay W. Boozman College of Public Health', '', 'On Campus, Hybrid', 'Little Rock', 'About it.', 'https://publichealth.uams.edu/', 'epidemiology'],
    ]);

    expect(uamswp_fl_roles($result['columns']))->toBe([
        'programname' => 'name', 'credential' => 'subtitle', 'programlevel' => 'filter', 'college' => 'group', 'department' => 'subgroup',
        'format' => 'filter', 'location' => 'fact', 'description' => 'description', 'programpageurl' => 'url', 'searchkeywords' => 'keywords',
    ])
        ->and($result['items'][0]->values)->toBe(['programlevel' => ['Graduate'], 'format' => ['On Campus', 'Hybrid'], 'location' => ['Little Rock']]);
});

it('reads the current template, with general column names', function (): void {
    $result = ItemParser::parse([
        ['Name', 'Subtitle', 'Level', 'Group', 'Subgroup', 'Format', 'Location', 'Description', 'Page URL', 'Search Keywords'],
        ['Public Health', 'MPH', 'Graduate', 'Fay W. Boozman College of Public Health', 'Epidemiology', 'On Campus, Hybrid', 'Little Rock', 'About it.', 'https://publichealth.uams.edu/', 'epidemiology'],
    ]);
    $item = $result['items'][0];

    expect(uamswp_fl_roles($result['columns']))->toBe([
        'name' => 'name', 'subtitle' => 'subtitle', 'level' => 'filter', 'group' => 'group', 'subgroup' => 'subgroup',
        'format' => 'filter', 'location' => 'fact', 'description' => 'description', 'pageurl' => 'url', 'searchkeywords' => 'keywords',
    ])
        ->and([$item->display_name(), $item->group, $item->subgroup, $item->url])
        ->toBe(['Public Health (MPH)', 'Fay W. Boozman College of Public Health', 'Epidemiology', 'https://publichealth.uams.edu/']);
});

it('gives each column its key, header text and position', function (): void {
    $columns = ItemParser::parse([['Program Name', '<strong>Pace</strong>'], ['Nursing', 'Full-time']])['columns'];

    expect($columns)->toEqual([new Column('programname', 'Program Name', 0, 'name', 'name'), new Column('pace', 'Pace', 1, 'fact', 'fact')]);
});

it('reads a spreadsheet laid out unlike the template, with no settings', function (): void {
    $result = ItemParser::parse([
        ['Program Name', 'Degree level', 'Subject Area', 'Format', 'Pace', 'Length of the program'],
        ['Biostatistics', 'Masters', 'Biostatistics', 'Online, Hybrid', 'Full-time', '2 years'],
        ['Epidemiology', 'Doctoral', 'Epidemiology', 'In-person', 'Full-time, Part-time', '4 years'],
        ['Environmental Health', 'Graduate certificate', 'Environmental Health', 'Online', 'Part-time', '12 months'],
        ['Health Policy', 'Masters', 'Health Policy and Management', 'Hybrid', 'Accelerated', '18 months'],
        ['Health Behavior', 'Dual/combined degree', 'Health Behavior & Health Education', 'In-person', 'Full-time', '2 years'],
        ['Public Health Practice', 'Masters', 'Health Policy and Management', 'Online', 'Part-time', '3 years'],
    ]);

    expect(uamswp_fl_roles($result['columns']))->toBe([
        'programname' => 'name', 'degreelevel' => 'filter', 'subjectarea' => 'filter', 'format' => 'filter', 'pace' => 'filter', 'lengthoftheprogram' => 'fact',
    ])
        ->and($result['items'][0]->name)->toBe('Biostatistics')
        ->and($result['items'][0]->values)->toBe([
            'degreelevel' => ['Masters'], 'subjectarea' => ['Biostatistics'], 'format' => ['Online', 'Hybrid'], 'pace' => ['Full-time'], 'lengthoftheprogram' => ['2 years'],
        ]);
});

it('uses the role an editor chose, and ignores unknown roles and columns', function (): void {
    $data = [['Program Name', 'Pace', 'Notes', 'Campus'], ['Nursing', 'Full-time', 'Evening', 'Little Rock']];

    $result = ItemParser::parse($data, [], ['pace' => 'fact', 'notes' => 'not-a-role', 'campus' => 7, 'nosuchcolumn' => 'filter', 0 => 'hidden']);

    expect(uamswp_fl_roles($result['columns']))->toBe(['programname' => 'name', 'pace' => 'fact', 'notes' => 'fact', 'campus' => 'fact']);
});

it('reads a column an editor made the name column', function (): void {
    $result = ItemParser::parse([['Title', 'Program Name'], ['Nursing (title)', 'Nursing']], [], ['title' => 'name', 'programname' => 'hidden']);

    expect($result['missing'])->toBe([])
        ->and($result['items'][0]->name)->toBe('Nursing (title)');
});

it('reports a missing name column and still lists the columns', function (): void {
    $result = ItemParser::parse([['Program Name', 'Pace'], ['Nursing', 'Full-time']], [], ['programname' => 'hidden']);

    expect($result['items'])->toBe([])
        ->and($result['missing'])->toBe(['name'])
        ->and(uamswp_fl_roles($result['columns']))->toBe(['programname' => 'hidden', 'pace' => 'fact']);
});

it('shows a second column given a one-column role as a fact', function (string $role): void {
    $result = ItemParser::parse([['Program Name', 'A', 'B'], ['Nursing', 'first', 'second']], [], ['a' => $role, 'b' => $role]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['programname' => 'name', 'a' => $role, 'b' => 'fact'])
        ->and($result['items'][0]->values)->toBe(['b' => ['second']]);
})->with(['group', 'subgroup']);

it('gives a one-column role to the column an editor chose, over an earlier column that suggests it', function (): void {
    $result = ItemParser::parse([['Title', 'Name'], ['Professor', 'Jane Doe']], [], ['name' => 'name']);

    expect(uamswp_fl_roles($result['columns']))->toBe(['title' => 'fact', 'name' => 'name'])
        ->and($result['columns'][0]->suggested)->toBe('name')
        ->and($result['items'][0]->name)->toBe('Jane Doe')
        ->and($result['items'][0]->values)->toBe(['title' => ['Professor']]);
});

it('keeps a one-column role with an earlier column an editor chose, over a later one that suggests it', function (): void {
    $result = ItemParser::parse([['Job', 'Name'], ['Professor', 'Jane Doe']], [], ['job' => 'name']);

    expect(uamswp_fl_roles($result['columns']))->toBe(['job' => 'name', 'name' => 'fact']);
});

it('does not read a column TablePress hides', function (): void {
    $data = [['Name', 'Internal notes', 'Pace'], ['Nursing', 'private', 'Full-time'], ['Pharmacy', 'secret', 'Full-time']];

    $result = ItemParser::parse($data, [], ['internalnotes' => 'filter'], [1, '0', 1]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['name' => 'name', 'pace' => 'filter'])
        ->and($result['items'][0]->values)->toBe(['pace' => ['Full-time']])
        ->and($result['items'][0]->search_text())->toBe('nursing full-time')
        ->and($result['items'][1]->search_text())->toBe('pharmacy full-time');
});

it('reads column visibility that is not keyed from zero, and shows a column it says nothing about', function (): void {
    $result = ItemParser::parse([['Name', 'Notes', 'Pace'], ['Nursing', 'private', 'Evening']], [], [], [4 => 1, 5 => 0]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['name' => 'name', 'pace' => 'fact']);
});

it('gives a hidden column no role, and counts it in the keys of the others', function (): void {
    $result = ItemParser::parse([['Name', 'Name', ''], ['Hidden name', 'Shown name', 'x']], [], ['name-2' => 'name'], [0, 1, 1]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['name-2' => 'name', 'column-3' => 'option'])
        ->and($result['items'][0]->name)->toBe('Shown name');
});

it('keeps the commas inside a number', function (string $cell, array $values): void {
    $result = ItemParser::parse([['Name', 'Details'], ['Nursing', $cell]], [], ['details' => 'fact']);

    expect($result['items'][0]->values)->toBe(['details' => $values]);
})->with([
    'an amount' => ['$12,500', ['$12,500']],
    'millions' => ['1,000,000', ['1,000,000']],
    'cents' => ['$1,250.75 a year', ['$1,250.75 a year']],
    'two amounts' => ['$1,200, $12,500;$900', ['$1,200', '$12,500', '$900']],
    'years' => ['2024,2025', ['2024', '2025']],
    'small numbers' => ['1,2,30', ['1', '2', '30']],
    'a year before a room' => ['2024,100', ['2024', '100']],
    'too many digits after the comma' => ['1,0000', ['1', '0000']],
    'numbers with spaces' => ['100, 200', ['100', '200']],
]);

it('lets any number of columns be filters, facts, options or hidden', function (string $role): void {
    $result = ItemParser::parse([['Program Name', 'A', 'B'], ['Nursing', 'yes', 'yes']], [], ['a' => $role, 'b' => $role]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['programname' => 'name', 'a' => $role, 'b' => $role]);
})->with(['filter', 'filter-only', 'detail-filter', 'fact', 'option', 'hidden', 'subtitle', 'description', 'url', 'keywords']);

it('names blank headers by position and numbers repeated ones', function (): void {
    $columns = ItemParser::parse([['Program Name', '', 'Pace', 'pace', ' PACE ', '<br>'], ['Nursing', 'a', 'b', 'c', 'd', 'e']])['columns'];

    expect(array_map(static fn (Column $column): array => [$column->key, $column->label], $columns))->toBe([
        ['programname', 'Program Name'], ['column-2', 'Column 2'], ['pace', 'Pace'], ['pace-2', 'pace'], ['pace-3', 'PACE'], ['column-6', 'Column 6'],
    ]);
});

it('treats only yes-like values in a yes/no column as yes', function (): void {
    $result = ItemParser::parse([
        ['Program Name', 'On Campus', 'Online', 'Hybrid'],
        ['A', 'No', 'n/a', ''],
        ['B', 'YES', 'y', '1'],
    ]);

    expect($result['items'][0]->options)->toBe([])
        ->and($result['items'][1]->options)->toBe(['On Campus', 'Online', 'Hybrid']);
});

it('accepts every yes-like value in a yes/no column, in any case', function (string $value): void {
    $result = ItemParser::parse([['Program Name', 'On Campus'], ['Nursing', $value]]);

    expect($result['items'][0]->options)->toBe(['On Campus']);
})->with(['yes', 'Y', 'x', 'TRUE', '1']);

it('lists the yes-like and no-like values', function (): void {
    expect(ItemParser::yes_values())->toBe(['yes', 'y', 'x', 'true', '1'])
        ->and(ItemParser::no_values())->toBe(['no', 'n', 'false', '0']);
});

it('gives a header the template uses its fixed role, whatever the values', function (string $header, string $role): void {
    // Values that on their own would make the column a fact for a filter header, and a filter for any other.
    $cells = $role === 'filter' ? ['1 year', '1 year'] : ['Little Rock', 'Little Rock'];

    expect(ItemParser::default_role(ItemParser::normalize_header($header), $cells))->toBe($role);
})->with([
    ['Program Name', 'name'], ['Program', 'name'], ['Title', 'name'], ['Name', 'name'],
    ['Subtitle', 'subtitle'], ['Credential', 'subtitle'], ['Degree', 'subtitle'], ['Degree Type', 'subtitle'], ['Abbreviation', 'subtitle'],
    ['Group', 'group'], ['Category', 'group'], ['College', 'group'], ['School', 'group'],
    ['Subgroup', 'subgroup'], ['Subcategory', 'subgroup'], ['Department', 'subgroup'], ['Dept', 'subgroup'],
    ['Program Level', 'filter'], ['Level', 'filter'], ['Levels', 'filter'], ['Program Type', 'filter'], ['Type', 'filter'], ['Format', 'filter'],
    ['Location', 'fact'], ['Locations', 'fact'], ['Campus Location', 'fact'],
    ['On Campus', 'option'], ['Online', 'option'], ['Hybrid', 'option'], ['In person', 'option'],
    ['Description', 'description'], ['Summary', 'description'],
    ['Program Page URL', 'url'], ['Program Page', 'url'], ['Program URL', 'url'], ['Page URL', 'url'], ['Page', 'url'], ['URL', 'url'], ['Link', 'url'],
    ['Search Keywords', 'keywords'], ['Keywords', 'keywords'], ['Tags', 'keywords'],
]);

it('works out any other column\'s role from its values', function (array $cells, string $role): void {
    // A dataset's rows are untyped to PHPStan; each one here is a list of cell strings.
    /** @var list<string> $cells */
    expect(ItemParser::default_role('other', $cells))->toBe($role);
})->with([
    'no values' => [['', ''], 'fact'],
    'only yes and no, in any case' => [['Yes', '', 'NO', 'x', 'n', 'TRUE', 'false', '1', '0', 'y'], 'option'],
    'short repeated words' => [['Full-time', 'Part-time', 'Full-time'], 'filter'],
    'a repeat inside a list cell' => [['Online, Hybrid', 'Hybrid'], 'filter'],
    'every value different' => [['Full-time', 'Part-time'], 'fact'],
    'a single program' => [['Full-time'], 'fact'],
    'a digit' => [['2 years', '2 years', '3 years'], 'fact'],
    'yes and no mixed with other words' => [['Yes', 'Maybe', 'Yes'], 'filter'],
    'a value at the length limit' => [[str_repeat('a', 40), 'b', 'b'], 'fact'],
    'a value under the length limit' => [[str_repeat('a', 39), 'b', 'b'], 'filter'],
    'too many choices' => [[...array_map(static fn (int $n): string => 'choice '.chr(96 + $n), range(1, 13)), 'choice a'], 'fact'],
    'as many choices as allowed' => [[...array_map(static fn (int $n): string => 'choice '.chr(96 + $n), range(1, 12)), 'choice a'], 'filter'],
]);

it('sets the filter limits', function (): void {
    expect(ItemParser::filter_max_length())->toBe(40)
        ->and(ItemParser::filter_max_choices())->toBe(12);
});

it('works out a role from visible rows only', function (): void {
    $result = ItemParser::parse([['Program Name', 'Pace'], ['A', 'Full-time'], ['B', 'Full-time'], ['C', 'Part-time']], [1, 1, 0, 1]);

    expect(uamswp_fl_roles($result['columns'])['pace'])->toBe('fact');
});

it('takes the address from a hyperlink TablePress made out of an Excel link', function (): void {
    $result = ItemParser::parse([
        ['Program Name', 'Program Page URL'],
        ['Pharmacy', '<a href="https://pharmacy.uams.edu/pharmd/" title="tip">Pharmacy page</a>'],
    ]);

    expect($result['items'][0]->url)->toBe('https://pharmacy.uams.edu/pharmd/');
});

it('keeps only http, https and site-relative addresses', function (string $cell, string $expected): void {
    $result = ItemParser::parse([['Program Name', 'URL'], ['A', $cell]]);

    expect($result['items'][0]->url)->toBe($expected);
})->with([
    'https' => ['https://uams.edu/', 'https://uams.edu/'],
    'http' => ['http://uams.edu/', 'http://uams.edu/'],
    'site-relative' => ['/academics/nursing/', '/academics/nursing/'],
    'javascript' => ['javascript:alert(1)', ''],
    'protocol-relative' => ['//evil.example/', ''],
    'bare words' => ['see the website', ''],
]);

it('skips rows TablePress hides and rows with no program name', function (): void {
    $result = ItemParser::parse(
        [['Program Name'], ['Shown'], ['Hidden'], [''], ['   ']],
        [1, 1, 0, 1, 1]
    );

    expect(array_map(static fn (Item $item): string => $item->name, $result['items']))->toBe(['Shown']);
});

it('reads the header row even when it is hidden in TablePress', function (): void {
    $result = ItemParser::parse([['Program Name'], ['Nursing']], [0, 1]);

    expect($result['items'])->toHaveCount(1);
});

it('sorts programs by name, naturally and without regard to case', function (): void {
    $result = ItemParser::parse([['Program Name'], ['nursing'], ['Medicine'], ['Physician Assistant Studies'], ['Biostatistics']]);

    expect(array_map(static fn (Item $item): string => $item->name, $result['items']))
        ->toBe(['Biostatistics', 'Medicine', 'nursing', 'Physician Assistant Studies']);
});

it('reports a missing program name column', function (array $data): void {
    expect(ItemParser::parse($data)['missing'])->toBe(['name']);
})->with([
    'empty table' => [[]],
    'no name column' => [[['College', 'Credential'], ['College of Nursing', 'BSN']]],
]);

it('returns no columns for an empty table', function (): void {
    expect(ItemParser::parse([]))->toBe(['items' => [], 'columns' => [], 'missing' => ['name']]);
});

it('decodes entities and strips markup from plain fields but keeps the description as written', function (): void {
    $result = ItemParser::parse([
        ['Program Name', 'College', 'Description', 'Subject'],
        ['<strong>Health &amp; Science</strong>', 'College of Health Professions', 'Text with <em>emphasis</em>.', '<em>Health</em> &amp; Behavior'],
    ], [], ['subject' => 'fact']);

    $item = $result['items'][0];

    expect($item->name)->toBe('Health & Science')
        ->and($item->description)->toBe('Text with <em>emphasis</em>.')
        ->and($item->values)->toBe(['subject' => ['Health & Behavior']]);
});

it('builds the search text from every searchable field, lowercased', function (): void {
    $result = ItemParser::parse([
        uamswp_fl_template_header(),
        ['Nursing', 'BSN', 'Undergraduate', 'College of Nursing', '', 'Yes', '', '', 'Little Rock', 'Not searched.', '', 'RN, registered nurse'],
    ]);

    expect($result['items'][0]->search_text())
        ->toBe('nursing (bsn) college of nursing rn, registered nurse undergraduate little rock on campus');
});

it('ignores cells that are not text or numbers', function (): void {
    $result = ItemParser::parse([['Program Name', 'Credential', 'Pace'], ['Nursing', ['not', 'a', 'string'], ['x']]], [], ['pace' => 'fact']);

    expect($result['items'][0]->subtitle)->toBe('')
        ->and($result['items'][0]->values)->toBe([]);
});

it('normalizes header text', function (): void {
    expect(ItemParser::normalize_header(' <b>Program&nbsp;Page URL</b> '))->toBe('programpageurl');
});

it('reads tables whose rows and cells are not keyed from zero', function (): void {
    $result = ItemParser::parse(
        [5 => [3 => 'Program Name', 4 => 'Credential'], 6 => [3 => 'Nursing', 4 => 'BSN'], 7 => [3 => 'Hidden', 4 => 'X']],
        [10 => 1, 11 => 1, 12 => 0]
    );

    expect(array_map(static fn (Item $item): string => $item->display_name(), $result['items']))->toBe(['Nursing (BSN)']);
});

it('reads row visibility given as strings', function (): void {
    $result = ItemParser::parse([['Program Name'], ['Shown'], ['Hidden']], ['1', '1', '0']);

    expect(array_map(static fn (Item $item): string => $item->name, $result['items']))->toBe(['Shown']);
});

it('leaves a field empty when the table has no column for it', function (): void {
    $item = ItemParser::parse([['Program Name'], ['Nursing']])['items'][0];

    expect([$item->subtitle, $item->group, $item->subgroup, $item->description, $item->keywords])->toBe(['', '', '', '', '']);
});

it('reads a short row\'s missing cells as empty when working out a role', function (): void {
    $result = ItemParser::parse([['Program Name', 'Evening'], ['A', 'Yes'], ['B']]);

    expect(uamswp_fl_roles($result['columns'])['evening'])->toBe('option');
});

it('reads a missing column and a short row as empty', function (): void {
    $result = ItemParser::parse([['Program Name', 'Credential', 'Program Level', 'Online', 'URL'], ['Nursing']]);
    $item = $result['items'][0];

    expect($item->subtitle)->toBe('')
        ->and($item->values)->toBe([])
        ->and($item->options)->toBe([])
        ->and($item->url)->toBe('');
});

it('keeps reading after a row with no program name', function (): void {
    $result = ItemParser::parse([['Program Name'], ['First'], [''], ['Second']]);

    expect(array_map(static fn (Item $item): string => $item->name, $result['items']))->toBe(['First', 'Second']);
});

it('uses the first of two name columns, and shows the second as a fact', function (): void {
    $result = ItemParser::parse([['Program Name', 'Name'], ['First', 'Second']]);

    expect($result['items'][0]->name)->toBe('First')
        ->and($result['items'][0]->values)->toBe(['name' => ['Second']]);
});

it('trims the description', function (): void {
    $result = ItemParser::parse([['Program Name', 'Description'], ['Nursing', "  About it.\n "]]);

    expect($result['items'][0]->description)->toBe('About it.');
});

it('decodes quote entities in plain fields', function (): void {
    $result = ItemParser::parse([['Program Name'], ['&quot;Quoted&quot; &#039;single&#039; &apos;html5&apos;']]);

    expect($result['items'][0]->name)->toBe('"Quoted" \'single\' \'html5\'');
});

it('drops empty and repeated items from a list cell', function (): void {
    $result = ItemParser::parse([['Program Name', 'Program Level'], ['Nursing', 'Graduate,, Certificate; Graduate']]);

    expect($result['items'][0]->values)->toBe(['programlevel' => ['Graduate', 'Certificate']]);
});

it('reads a numeric cell as text', function (): void {
    $result = ItemParser::parse([['Program Name', 'Credential'], ['Nursing', 2024]]);

    expect($result['items'][0]->subtitle)->toBe('2024');
});

// Boozman: Fay W. Boozman College of Public Health. The rest: normalized headers.
// cspell:ignore internalnotes Boozman programpageurl pageurl subcategory programname programlevel oncampus searchkeywords degreelevel subjectarea lengthoftheprogram nosuchcolumn

it('keeps a less-than sign an editor typed, and still strips tags and comments (#64)', function (string $cell, string $expected): void {
    $result = ItemParser::parse([['Program Name', 'Ages'], [$cell, $cell]], [], ['ages' => 'fact']);

    expect($result['items'][0]->name)->toBe($expected)
        ->and($result['items'][0]->values)->toBe(['ages' => [$expected]]);
})->with([
    'a letter after it' => ['x<y', 'x<y'],
    'digits and a greater-than sign' => ['Ages <18 and 3 > 2', 'Ages <18 and 3 > 2'],
    'a digit alone' => ['<3', '<3'],
    'an escaped tag' => ['&lt;b&gt;bold&lt;/b&gt;', '<b>bold</b>'],
    'a real tag' => ['<strong>Bold</strong> text', 'Bold text'],
    'a self-closing tag' => ['Line<br/>break<br />here', 'Linebreakhere'],
    'a tag with attributes across lines' => ["<span\nclass=\"x\">Spanned</span>", 'Spanned'],
    'a comment' => ['Kept<!-- dropped -->', 'Kept'],
    'a tag pasted from Word' => ['Kept<o:p></o:p>', 'Kept'],
]);

it('shows a repeated single-role header as a fact, and leaves a repeated header with no fixed role alone (#65)', function (): void {
    $college = ItemParser::parse([
        ['Name', 'College', 'College'],
        ['A', 'Medicine', 'North'],
        ['B', 'Medicine', 'North'],
        ['C', 'Public Health', 'South'],
    ]);
    $campus = ItemParser::parse([
        ['Name', 'Campus', 'Campus'],
        ['A', 'North', 'East'],
        ['B', 'North', 'East'],
        ['C', 'South', 'West'],
    ]);

    expect(array_map(static fn (Column $column): array => [$column->key, $column->role, $column->suggested], $college['columns']))->toBe([
        ['name', 'name', 'name'], ['college', 'group', 'group'], ['college-2', 'fact', 'group'],
    ])
        ->and(array_map(static fn (Column $column): array => [$column->key, $column->role, $column->suggested], $campus['columns']))->toBe([
            ['name', 'name', 'name'], ['campus', 'filter', 'filter'], ['campus-2', 'filter', 'filter'],
        ]);
});

it('judges a repeated header with a fixed role that is not single-role by its values, as before (#65)', function (string $header, string $key, string $role): void {
    $result = ItemParser::parse([
        ['Name', $header, $header],
        ['A', 'x', 'North'],
        ['B', 'x', 'North'],
        ['C', 'x', 'South'],
    ]);

    expect(uamswp_fl_roles($result['columns']))->toBe(['name' => 'name', $key => $role, $key.'-2' => 'filter']);
})->with([
    'a fact' => ['Location', 'location', 'fact'],
    'a filter' => ['Level', 'level', 'filter'],
    'a subtitle' => ['Credential', 'credential', 'subtitle'],
]);

it('keeps the text of a header with no ASCII letter or digit as its label, and labels only a blank header by position (#66)', function (): void {
    $columns = ItemParser::parse([['Name', '日本語', '#', '', '<br>'], ['A', 'x', 'y', 'z', 'w']])['columns'];

    expect(array_map(static fn (Column $column): array => [$column->key, $column->label], $columns))->toBe([
        ['name', 'Name'], ['column-2', '日本語'], ['column-3', '#'], ['column-4', 'Column 4'], ['column-5', 'Column 5'],
    ]);
});

it('takes the href of a link, quoted or not, and never another attribute ending in href (#67)', function (string $cell, string $expected): void {
    $result = ItemParser::parse([['Name', 'URL'], ['A', $cell]]);

    expect($result['items'][0]->url)->toBe($expected);
})->with([
    'unquoted' => ['<a href=https://example.edu/d>Read</a>', 'https://example.edu/d'],
    'data-href after it' => ["<a href='https://example.edu/e' data-href='javascript:x'>t</a>", 'https://example.edu/e'],
    'data-href before it' => ["<a data-href='javascript:x' href='/f'>t</a>", '/f'],
    'split across lines' => ["<a\nclass=\"x\"\nhref=\"/g\"\n>t</a>", '/g'],
    'double-quoted' => ['<a href="/h" title="tip">t</a>', '/h'],
    'unsafe' => ['<a href="javascript:alert(1)">t</a>', ''],
    'unsafe and unquoted' => ['<a href=javascript:alert(1)>t</a>', ''],
]);
