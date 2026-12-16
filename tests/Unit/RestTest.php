<?php

/**
 * UAMSWeb\FilteredList\Rest, with WordPress mocked and TablePress replaced by its double.
 *
 * @see includes/Rest.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\FilteredList\Rest;

require_once __DIR__.'/Doubles/tablepress-helpers.php';

/**
 * A request carrying route parameters, as WP_REST_Request does through ArrayAccess.
 *
 * @param  array<string, mixed>  $params
 * @return ArrayObject<string, mixed>
 */
function uamswp_fl_request(array $params): ArrayObject
{
    return new ArrayObject($params);
}

beforeEach(function (): void {
    uamswp_fl_tablepress_install([
        '7' => [
            'name' => 'Programs',
            'data' => [['Program Name', 'Pace', 'Online'], ['Nursing', 'Full-time', 'Yes'], ['Pharmacy', 'Full-time', '']],
            'visibility' => ['rows' => [1, 1, 1]],
        ],
    ]);

    Functions\when('is_wp_error')->alias(static fn (mixed $value): bool => $value instanceof WP_Error);
    Functions\when('__')->returnArg();
});

afterEach(function (): void {
    uamswp_fl_tablepress_remove();
});

it('registers the columns route, for people who can edit posts', function (): void {
    Functions\expect('register_rest_route')
        ->once()
        ->with('uamswp-filtered-list/v1', '/tables/(?P<id>[A-Za-z0-9_-]+)/columns', [
            'methods' => 'GET',
            'callback' => [Rest::class, 'columns'],
            'permission_callback' => [Rest::class, 'can_read'],
        ]);

    Rest::routes();
});

it('lets in only people who can edit posts', function (bool $can): void {
    Functions\expect('current_user_can')->once()->with('edit_posts')->andReturn($can);

    expect(Rest::can_read())->toBe($can);
})->with([true, false]);

it('returns each column with its suggested role', function (): void {
    expect(Rest::columns(uamswp_fl_request(['id' => '7'])))->toBe([
        'columns' => [
            ['key' => 'programname', 'label' => 'Program Name', 'role' => 'name'],
            ['key' => 'pace', 'label' => 'Pace', 'role' => 'filter'],
            ['key' => 'online', 'label' => 'Online', 'role' => 'option'],
        ],
    ]);
});

it('returns the role each column suggests, even when two suggest the same one, and leaves out hidden columns', function (): void {
    uamswp_fl_tablepress_install([
        '7' => [
            'name' => 'Providers',
            'data' => [['Title', 'Phone', 'Name'], ['Professor', '501-555-0100', 'Jane Doe']],
            'visibility' => ['rows' => [1, 1], 'columns' => [1, 0, 1]],
        ],
    ]);

    expect(Rest::columns(uamswp_fl_request(['id' => '7'])))->toBe([
        'columns' => [
            ['key' => 'title', 'label' => 'Title', 'role' => 'name'],
            ['key' => 'name', 'label' => 'Name', 'role' => 'name'],
        ],
    ]);
});

it('answers not found for a table that cannot be loaded', function (array $params): void {
    $error = Rest::columns(uamswp_fl_request($params));

    expect($error)->toBeInstanceOf(WP_Error::class);
    assert($error instanceof WP_Error);

    expect([$error->get_error_code(), $error->get_error_message(), $error->get_error_data()])->toBe(['uamswp_fl_no_table', 'That TablePress table could not be loaded.', ['status' => 404]]);
})->with([
    'no such table' => [['id' => '99']],
    'no ID' => [[]],
    'an ID that is not text' => [['id' => 7]],
]);

it('names its namespace', function (): void {
    expect(Rest::NAMESPACE)->toBe('uamswp-filtered-list/v1');
});

// A normalized column header used as a key.
// cspell:ignore programname
