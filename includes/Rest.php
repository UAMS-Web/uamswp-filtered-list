<?php

/**
 * The REST route the editor's Columns panel reads a table's columns from.
 *
 * GET /wp-json/uamswp-filtered-list/v1/tables/{id}/columns returns each
 * column's key, header text and suggested role, for people who can edit posts.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final class Rest
{
    /** The route namespace. */
    public const NAMESPACE = 'uamswp-filtered-list/v1';

    /**
     * Register the route.
     */
    public static function routes(): void
    {
        register_rest_route(self::NAMESPACE, '/tables/(?P<id>[A-Za-z0-9_-]+)/columns', [
            'methods' => 'GET',
            'callback' => [self::class, 'columns'],
            'permission_callback' => [self::class, 'can_read'],
        ]);
    }

    /**
     * Only people who can edit posts, and so add the block, may read a table's columns.
     */
    public static function can_read(): bool
    {
        return current_user_can('edit_posts');
    }

    /**
     * A table's columns, each with the role its header and values suggest.
     *
     * Two columns can suggest the same one-column role. The editor settles which
     * one holds it the way ItemParser does, from these and the roles chosen so far.
     * Columns hidden in TablePress are left out.
     *
     * @param  \ArrayAccess<string, mixed>  $request  The WP_REST_Request, read for its `id` route parameter.
     * @return array{columns: list<array{key: string, label: string, role: string}>}|\WP_Error
     */
    public static function columns(\ArrayAccess $request): array|\WP_Error
    {
        $id = $request['id'] ?? null;
        $table = is_string($id) ? TablePressSource::load($id) : null;

        if ($table === null) {
            return new \WP_Error('uamswp_fl_no_table', __('That TablePress table could not be loaded.', 'uamswp-filtered-list'), ['status' => 404]);
        }

        $columns = ItemParser::parse($table['data'], $table['rows'], [], $table['columns'])['columns'];

        return [
            'columns' => array_map(static fn (Column $column): array => ['key' => $column->key, 'label' => $column->label, 'role' => $column->suggested], $columns),
        ];
    }
}
