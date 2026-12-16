<?php

/**
 * UAMSWeb\FilteredList\TablePressSource, against the TablePress double.
 *
 * @see includes/TablePressSource.php
 * @see tests/Unit/Doubles/TablePress.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\FilteredList\TablePressSource;

require_once __DIR__.'/Doubles/tablepress-helpers.php';

beforeEach(function (): void {
    uamswp_fl_tablepress_remove();
    Functions\when('is_wp_error')->alias(static fn (mixed $value): bool => $value instanceof WP_Error);
    Functions\when('__')->returnArg();
});

afterEach(function (): void {
    uamswp_fl_tablepress_remove();
});

it('reports TablePress unavailable until its table model is loaded', function (): void {
    expect(TablePressSource::is_available())->toBeFalse();

    uamswp_fl_tablepress_install();

    expect(TablePressSource::is_available())->toBeTrue();
});

it('lists no tables when TablePress is unavailable', function (): void {
    expect(TablePressSource::list_tables())->toBe([]);
});

it('lists each table by ID and name, loading neither data nor options', function (): void {
    uamswp_fl_tablepress_install([
        '1' => ['name' => 'Nursing programs', 'data' => [['Program Name']]],
        '2' => ['name' => '   '],
        '3' => new WP_Error,
        '4' => ['name' => ['not', 'text']],
        '5' => [],
    ]);

    expect(TablePressSource::list_tables())->toBe([
        ['id' => '1', 'name' => 'Nursing programs'],
        ['id' => '2', 'name' => '(no name)'],
        ['id' => '4', 'name' => '(no name)'],
        ['id' => '5', 'name' => '(no name)'],
    ])->and(uamswp_fl_tablepress_calls())->toBe([
        ['load_all', [true, false]],
        ['load', ['1', false, false]],
        ['load', ['2', false, false]],
        ['load', ['3', false, false]],
        ['load', ['4', false, false]],
        ['load', ['5', false, false]],
    ]);
});

it('loads a table with its data and its row and column visibility', function (): void {
    uamswp_fl_tablepress_install([
        '7' => ['name' => 'Programs', 'data' => [['Program Name'], ['Nursing']], 'visibility' => ['rows' => [1, 0], 'columns' => [1]]],
    ]);

    expect(TablePressSource::load('7'))->toBe([
        'name' => 'Programs',
        'data' => [['Program Name'], ['Nursing']],
        'rows' => [1, 0],
        'columns' => [1],
    ])->and(uamswp_fl_tablepress_calls())->toBe([
        ['table_exists', ['7']],
        ['load', ['7', true, true]],
    ]);
});

it('fills in a missing name and visibility', function (array $table): void {
    uamswp_fl_tablepress_install(['7' => $table]);

    expect(TablePressSource::load('7'))->toBe(['name' => '', 'data' => [['Program Name']], 'rows' => [], 'columns' => []]);
})->with([
    'no name or visibility' => [['data' => [['Program Name']]]],
    'a name that is not text' => [['name' => 5, 'data' => [['Program Name']], 'visibility' => ['rows' => []]]],
    'rows that are not a list' => [['data' => [['Program Name']], 'visibility' => ['rows' => 'all']]],
    'visibility with no rows or columns' => [['data' => [['Program Name']], 'visibility' => []]],
    'columns that are not a list' => [['data' => [['Program Name']], 'visibility' => ['columns' => 'all']]],
]);

it('loads nothing for an empty ID, without asking TablePress', function (): void {
    uamswp_fl_tablepress_install(['' => ['data' => [['Program Name']]]]);

    expect(TablePressSource::load(''))->toBeNull()
        ->and(uamswp_fl_tablepress_calls())->toBe([]);
});

it('loads nothing when TablePress is unavailable', function (): void {
    expect(TablePressSource::load('7'))->toBeNull();
});

it('loads nothing for a table that does not exist', function (): void {
    uamswp_fl_tablepress_install(['1' => ['data' => [['Program Name']]]]);

    expect(TablePressSource::load('7'))->toBeNull()
        ->and(uamswp_fl_tablepress_calls())->toBe([['table_exists', ['7']]]);
});

it('loads nothing for a table that fails to load or has no data', function (mixed $table): void {
    uamswp_fl_tablepress_install(['7' => $table]);

    expect(TablePressSource::load('7'))->toBeNull();
})->with([
    'an error' => [new WP_Error],
    'no data' => [['name' => 'Programs']],
    'data that is not a list' => [['name' => 'Programs', 'data' => 'cells']],
]);
