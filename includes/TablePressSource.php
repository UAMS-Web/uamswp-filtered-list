<?php

/**
 * Reads tables through TablePress' own table model.
 *
 * TablePress loads its model on `init`, so these methods are only called
 * after that: at render time and on the block editor's asset hook.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final class TablePressSource
{
    /**
     * Whether TablePress is active and its table model has loaded.
     */
    public static function is_available(): bool
    {
        return class_exists('TablePress') && isset(\TablePress::$model_table);
    }

    /**
     * Every table's ID and name, for the block's table picker.
     *
     * @return list<array{id: string, name: string}>
     */
    public static function list_tables(): array
    {
        if (! self::is_available()) {
            return [];
        }

        $tables = [];

        foreach (\TablePress::$model_table->load_all(true, false) as $table_id) {
            $table = \TablePress::$model_table->load($table_id, false, false);

            if (is_wp_error($table)) {
                continue;
            }

            $name = isset($table['name']) && is_string($table['name']) && trim($table['name']) !== ''
                ? $table['name']
                : __('(no name)', 'uamswp-filtered-list');

            $tables[] = ['id' => $table_id, 'name' => $name];
        }

        return $tables;
    }

    /**
     * One table's cells and its row and column visibility, or null when it cannot be loaded.
     *
     * @return array{name: string, data: array<int, array<int, mixed>>, rows: array<int, int|string>, columns: array<int, int|string>}|null
     */
    public static function load(string $table_id): ?array
    {
        if ($table_id === '' || ! self::is_available() || ! \TablePress::$model_table->table_exists($table_id)) {
            return null;
        }

        $table = \TablePress::$model_table->load($table_id, true, true);

        if (is_wp_error($table) || ! isset($table['data']) || ! is_array($table['data'])) {
            return null;
        }

        $rows = $table['visibility']['rows'] ?? [];
        $columns = $table['visibility']['columns'] ?? [];

        return [
            'name' => is_string($table['name'] ?? null) ? $table['name'] : '',
            'data' => $table['data'],
            'rows' => is_array($rows) ? $rows : [],
            'columns' => is_array($columns) ? $columns : [],
        ];
    }
}
