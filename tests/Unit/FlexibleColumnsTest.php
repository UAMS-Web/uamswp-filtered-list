<?php

declare(strict_types=1);

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\ItemParser;

it('keeps old suggestions and overrides in their original places', function (): void {
    $rows = [['Name', 'Description', 'Summary', 'More'], ['Tool', 'A', 'B', 'C']];
    expect(array_column(ItemParser::parse($rows)['columns'], 'role'))->toBe(['name', 'description', 'fact', 'fact'])
        ->and(array_column(ItemParser::parse($rows, [], ['more' => 'description'])['columns'], 'role'))->toBe(['name', 'fact', 'fact', 'description']);
});

it('orders repeated fields by key without moving their source cells', function (): void {
    $rows = [
        ['Name', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'],
        ['Tool', 'One', 'Two', 'Left', 'Right', 'Red', 'Blue', ' /a ', '<a href="/b">B</a>', 'Unsafe', 'Private'],
        ['Other', ' ', '0', '', 'Only', 'Green', '', 'javascript:bad', '', 'More', 'Private'],
    ];
    $roles = ['a' => 'description', 'b' => 'description', 'c' => 'subtitle', 'd' => 'subtitle', 'e' => 'keywords', 'f' => 'keywords', 'g' => 'url', 'h' => 'url', 'i' => 'hidden', 'j' => 'description'];
    $parsed = ItemParser::parse($rows, [], $roles, [...array_fill(0, 10, 1), 0], ['b', 'd', 'h', 'f', 'b', [], 'gone']);
    [$other, $tool] = $parsed['items'];
    expect(array_keys($parsed['columns']))->toBe(range(0, 9))
        ->and(array_column($parsed['columns'], 'key'))->toBe(['b', 'd', 'h', 'f', 'name', 'a', 'c', 'e', 'g', 'i'])
        ->and($tool->details)->toBe([['label' => 'B', 'value' => 'Two'], ['label' => 'A', 'value' => 'One']])
        ->and($tool->links)->toBe([['label' => 'H', 'url' => '/b'], ['label' => 'G', 'url' => '/a']])
        ->and($tool->url)->toBe('/b')
        ->and($tool->display_name())->toBe('Tool (Right, Left)')
        ->and($tool->search_text())->toBe('tool (right, left) blue red')
        ->and($other->details)->toBe([['label' => 'B', 'value' => '0']])
        ->and($other->links)->toBe([])
        ->and($other->display_name())->toBe('Other (Only)');
});

it('filters independently of the card and keeps prose intact', function (): void {
    $rows = [['Name', 'Use', 'Area', 'Vendor'], ['A', 'Read; Write', 'East', 'One'], ['B', 'Read', 'West', 'Two']];
    $parsed = ItemParser::parse($rows, [], ['use' => 'detail-filter', 'area' => 'filter-only', 'vendor' => 'fact']);
    $item = $parsed['items'][0];
    $columns = $parsed['columns'];
    expect(array_column(Block::groups($parsed['items'], $columns, ''), 'choices'))->toBe([['Read', 'Write'], ['East', 'West']])
        ->and(Block::summary($item, $columns, ''))->toBe('One')
        ->and(array_column(Block::table_headers($columns, ''), 'label'))->toBe(['Vendor'])
        ->and($item->details)->toBe([['label' => 'Use', 'value' => 'Read; Write']]);
});

it('keeps the right labels and values on a wide table with duplicate headers', function (): void {
    $headers = ['Name', ...array_fill(0, 60, 'Field')];
    $roles = ['field' => 'description'];
    for ($i = 2; $i <= 60; $i++) {
        $roles['field-'.$i] = 'description';
    }

    $row = ['Example', ...range(1, 60)];
    $parsed = ItemParser::parse([$headers, $row], [], $roles, [], ['field-60', 'field-2']);
    $item = $parsed['items'][0];

    expect($item->details)->toHaveCount(60)
        ->and(array_column($item->details, 'value'))->toBe(['60', '2', '1', ...array_map(strval(...), range(3, 59))])
        ->and(Block::facts($item, $parsed['columns'], ''))->toBe([]);
});

it('keeps an image description and skips absent group cells', function (): void {
    $image = '<img alt="Map" src="/image.png">';
    $rows = [['Name', 'Description', 'Group', 'Subgroup'], ['Tool', $image]];
    $item = ItemParser::parse($rows)['items'][0];

    expect($item->description)->toBe($image)
        ->and($item->group)->toBe('')
        ->and($item->subgroup)->toBe('');
});

it('keeps a second automatic match for each repeatable role on the card', function (): void {
    $rows = [
        ['Name', 'Subtitle', 'Credential', 'Description', 'Summary', 'Page URL', 'Link', 'Search Keywords', 'Tags'],
        ['Tool', 'A', 'B', 'C', 'D', '/first', '/second', 'E', 'F'],
    ];

    expect(array_column(ItemParser::parse($rows)['columns'], 'role'))
        ->toBe(['name', 'subtitle', 'fact', 'description', 'fact', 'url', 'fact', 'keywords', 'fact']);
});
