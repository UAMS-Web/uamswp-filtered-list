<?php

/**
 * The Filtered List block: registration, editor data and rendering.
 *
 * The block is dynamic. It saves only its settings (which table, which style,
 * the heading) and builds its markup on every request from the table's
 * current data, so an updated TablePress table shows on the page without the
 * page being edited.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final class Block
{
    /** The block's name, as block.json declares it. */
    public const NAME = 'uamswp/filtered-list';

    /** The editor script's handle, which WordPress derives from the block name and the `editorScript` field. */
    public const EDITOR_HANDLE = 'uamswp-filtered-list-editor-script';

    /**
     * A filter group with more choices than this is a dropdown instead of a list of checkboxes.
     *
     * A method rather than a constant so that the limit is code a test can cover.
     */
    public static function max_checkboxes(): int
    {
        return 8;
    }

    /**
     * Register the block from its block.json, with the PHP render callback.
     */
    public static function register(): void
    {
        register_block_type(
            dirname(UAMSWP_FILTERED_LIST_FILE).'/blocks/filtered-list',
            ['render_callback' => [self::class, 'render']]
        );

        // block.json gives a file stylesheet no version of its own, so WordPress would version it
        // by the WordPress release. Version it by file time, so a changed stylesheet is never served stale.
        foreach (['style' => 'style.css', 'editor-style' => 'editor.css'] as $suffix => $file) {
            $handle = 'uamswp-filtered-list-'.$suffix;
            $path = dirname(UAMSWP_FILTERED_LIST_FILE).'/blocks/filtered-list/'.$file;

            if (isset(wp_styles()->registered[$handle]) && is_readable($path)) {
                wp_styles()->registered[$handle]->ver = (string) filemtime($path);
            }
        }
    }

    /**
     * Hand the editor script the list of tables and styles it offers in its pickers.
     */
    public static function editor_data(): void
    {
        $styles = [];

        foreach (Styles::all() as $slug => $style) {
            $styles[] = ['value' => $slug, 'label' => $style['label']];
        }

        $data = [
            'tablepressActive' => TablePressSource::is_available(),
            'tables' => TablePressSource::list_tables(),
            'styles' => $styles,
            'importUrl' => admin_url('admin.php?page=tablepress_import'),
            'roles' => self::role_labels(),
            'singleRoles' => Column::single_roles(),
            'repeatableRoles' => Column::repeatable_roles(),
            'backgrounds' => self::options(Module::backgrounds()),
            'widths' => self::options(Module::widths()),
        ];

        wp_add_inline_script(
            self::EDITOR_HANDLE,
            'window.uamswpFilteredList = '.wp_json_encode($data).';',
            'before'
        );

        wp_set_script_translations(self::EDITOR_HANDLE, 'uamswp-filtered-list', dirname(UAMSWP_FILTERED_LIST_FILE).'/languages');
    }

    /**
     * Each column role and its name in the editor's Columns panel, in Column::roles() order.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function role_labels(): array
    {
        $labels = [
            Column::NAME => __('Name', 'uamswp-filtered-list'),
            Column::SUBTITLE => __('Subtitle, after the name', 'uamswp-filtered-list'),
            Column::GROUP => __('Group (dropdown filter)', 'uamswp-filtered-list'),
            Column::SUBGROUP => __('Subgroup, after the group', 'uamswp-filtered-list'),
            Column::FILTER => __('Filter, and show on the card', 'uamswp-filtered-list'),
            Column::FILTER_ONLY => __('Filter only', 'uamswp-filtered-list'),
            Column::DETAIL_FILTER => __('Filter and show in details', 'uamswp-filtered-list'),
            Column::FACT => __('Show on the card only', 'uamswp-filtered-list'),
            Column::OPTION => __('Yes/no option in the shared group', 'uamswp-filtered-list'),
            Column::DESCRIPTION => __('Description', 'uamswp-filtered-list'),
            Column::URL => __('Page link', 'uamswp-filtered-list'),
            Column::KEYWORDS => __('Search keywords, not shown', 'uamswp-filtered-list'),
            Column::HIDDEN => __('Do not use', 'uamswp-filtered-list'),
        ];

        return array_map(static fn (string $role): array => ['value' => $role, 'label' => $labels[$role]], Column::roles());
    }

    /**
     * Build the block's markup.
     *
     * A block that cannot show items (TablePress inactive, no table chosen,
     * a table with no Name column) prints a notice for people who can
     * edit the page and nothing for visitors.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $table_id = is_scalar($attributes['tableId'] ?? null) ? sanitize_text_field((string) $attributes['tableId']) : '';

        if (! TablePressSource::is_available()) {
            return self::notice(__('The Filtered List block needs the TablePress plugin to be active.', 'uamswp-filtered-list'));
        }

        if ($table_id === '') {
            return self::notice(__('Choose a TablePress table in the Filtered List block settings.', 'uamswp-filtered-list'));
        }

        $table = TablePressSource::load($table_id);

        if ($table === null) {
            /* translators: %s: TablePress table ID. */
            return self::notice(sprintf(__('TablePress table %s could not be loaded. It may have been deleted.', 'uamswp-filtered-list'), $table_id));
        }

        $roles = is_array($attributes['columns'] ?? null) ? $attributes['columns'] : [];
        $order = is_array($attributes['columnOrder'] ?? null) ? $attributes['columnOrder'] : [];
        $parsed = ItemParser::parse($table['data'], $table['rows'], $roles, $table['columns'], $order);

        if ($parsed['missing'] !== []) {
            return self::notice(__('This table has no name column. Choose the column that holds the names under Columns in the block settings.', 'uamswp-filtered-list'));
        }

        $style = Styles::get(is_string($attributes['displayStyle'] ?? null) ? $attributes['displayStyle'] : Styles::DEFAULT);

        if (! is_readable($style['template'])) {
            return self::notice(__('The chosen display style\'s template is missing.', 'uamswp-filtered-list'));
        }

        $items = $parsed['items'];
        $options_label = is_string($attributes['optionsLabel'] ?? null) ? trim($attributes['optionsLabel']) : '';
        $options_label = $options_label === '' ? __('Options', 'uamswp-filtered-list') : $options_label;
        $noun = Module::noun($attributes);
        $groups = self::groups($items, $parsed['columns'], $options_label);
        $level = is_numeric($attributes['headingLevel'] ?? null) ? (int) $attributes['headingLevel'] : null;
        $id = wp_unique_id('uamswp-fl-');
        $heading = is_string($attributes['heading'] ?? null) ? trim($attributes['heading']) : '';
        $background = Module::background($attributes['backgroundColor'] ?? null);
        $width = Module::width($attributes['contentWidth'] ?? null);
        $filters_width = Module::filters_width($attributes['filtersWidth'] ?? null);
        $anchor = is_string($attributes['anchor'] ?? null) ? sanitize_html_class($attributes['anchor']) : '';
        $wrapper = [
            'class' => implode(' ', ['uamswp-fl', 'uams-module', 'alignfull', $background, 'uamswp-fl--'.$width]),
            'aria-labelledby' => $id.'-heading',
        ];

        if ($anchor !== '') {
            $wrapper['id'] = $anchor;
        }

        $view = [
            'id' => $id,
            'items' => $items,
            'columns' => $parsed['columns'],
            'groups' => $groups,
            'options_label' => $options_label,
            'noun' => $noun,
            // The heading is required: the section is labelled by it. An empty one falls back to the plural noun, hidden.
            'heading' => $heading === '' ? Module::capitalize($noun['plural']) : $heading,
            'heading_level' => $level === null ? 2 : max(2, min(5, $level)),
            'hide_heading' => $heading === '' || ($attributes['hideHeading'] ?? false) === true,
            'description' => is_string($attributes['description'] ?? null) ? trim($attributes['description']) : '',
            'background' => $background,
            'more' => Module::more($attributes),
            'theme_buttons' => Module::theme_buttons(),
            'show_filters' => ! isset($attributes['showFilters']) || $attributes['showFilters'],
            'filters_width' => $filters_width,
            'wrapper_attributes' => get_block_wrapper_attributes($wrapper),
        ];

        return self::render_template($style['template'], $view);
    }

    /**
     * The filter groups, in display order: the group dropdown first, then one group per filter
     * column in column order, then the yes/no options as one group where the first
     * yes/no column stands. Spellings that differ only in case are one choice.
     * A group with fewer than two choices is left out.
     *
     * @param  list<Item>  $items
     * @param  list<Column>  $columns
     * @return list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>
     */
    public static function groups(array $items, array $columns, string $options_label): array
    {
        $groups = [];
        $options_done = false;

        foreach ($columns as $column) {
            if ($column->role === Column::GROUP) {
                array_unshift($groups, self::group('group', $column->label, 'select', 'group', '', self::group_names($items)));
            } elseif (in_array($column->role, [Column::FILTER, Column::FILTER_ONLY, Column::DETAIL_FILTER], true)) {
                $choices = [];

                foreach ($items as $item) {
                    array_push($choices, ...$item->values_for($column->key));
                }

                $choices = self::sort_choices(self::merge_spellings($choices));
                $groups[] = self::group('f-'.$column->key, $column->label, count($choices) > self::max_checkboxes() ? 'select' : 'checkbox', 'values', $column->key, $choices);
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;
                $offered = array_merge([], ...array_map(static fn (Item $item): array => $item->options, $items));
                $choices = [];

                foreach ($columns as $option) {
                    if ($option->role === Column::OPTION && in_array($option->label, $offered, true)) {
                        $choices[] = $option->label;
                    }
                }

                $groups[] = self::group('options', $options_label, 'checkbox', 'options', '', self::merge_spellings($choices));
            }
        }

        return array_values(array_filter($groups, static fn (array $group): bool => count($group['choices']) > 1));
    }

    /**
     * The values an item has in one filter group.
     *
     * @param  array{source: string, key: string, ...}  $group
     * @return list<string>
     */
    public static function item_choices(Item $item, array $group): array
    {
        return match ($group['source']) {
            'group' => $item->group === '' ? [] : [$item->group],
            'options' => $item->options,
            default => $item->values_for($group['key']),
        };
    }

    /**
     * What a card shows under the item's name, in column order: each filter and
     * fact column the item has a value in, and its yes/no options as one fact
     * where the first yes/no column stands.
     *
     * @param  list<Column>  $columns
     * @return list<array{label: string, values: list<string>}>
     */
    public static function facts(Item $item, array $columns, string $options_label): array
    {
        $facts = [];
        $options_done = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::FILTER, Column::FACT], true) && $item->values_for($column->key) !== []) {
                $facts[] = ['label' => $column->label, 'values' => $item->values_for($column->key)];
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;

                if ($item->options !== []) {
                    $facts[] = ['label' => $options_label, 'values' => $item->options];
                }
            }
        }

        return $facts;
    }

    /**
     * The table's columns after the name, in column order: the group, the
     * subgroup, each filter and fact column, and the yes/no options as one
     * column where the first yes/no column stands.
     *
     * @param  list<Column>  $columns
     * @return list<array{key: string, label: string}>
     */
    public static function table_headers(array $columns, string $options_label): array
    {
        $headers = [];
        $options_done = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::GROUP, Column::SUBGROUP], true)) {
                $headers[] = ['key' => $column->role, 'label' => $column->label];
            } elseif (in_array($column->role, [Column::FILTER, Column::FACT], true)) {
                $headers[] = ['key' => $column->key, 'label' => $column->label];
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;
                $headers[] = ['key' => 'options', 'label' => $options_label];
            }
        }

        return $headers;
    }

    /**
     * An item's text in one table column from table_headers().
     */
    public static function table_cell(Item $item, string $key): string
    {
        return match ($key) {
            Column::GROUP => $item->group,
            Column::SUBGROUP => $item->subgroup,
            'options' => implode(', ', $item->options),
            default => implode(', ', $item->values_for($key)),
        };
    }

    /**
     * The one-line summary under an item in the compact list: its group,
     * then each fact's values, separated by vertical bars.
     *
     * @param  list<Column>  $columns
     */
    public static function summary(Item $item, array $columns, string $options_label): string
    {
        $parts = $item->group === '' ? [] : [$item->group];

        foreach (self::facts($item, $columns, $options_label) as $fact) {
            $parts[] = implode(', ', $fact['values']);
        }

        return implode(' | ', $parts);
    }

    /**
     * The attributes view.js filters an item's element by, escaped for HTML:
     * `data-fl-card`, its search text, and its values in each filter group.
     *
     * A value is written as the position of its choice in the group, which is the
     * value parts/header.php gives the choice's checkbox or option. A slug would
     * not do: "A", "A+" and "A-" all become "a".
     *
     * @param  list<array{source: string, key: string, choices: list<string>, ...}>  $groups
     */
    public static function item_attributes(Item $item, array $groups): string
    {
        $attributes = 'data-fl-card data-search="'.esc_attr($item->search_text()).'"';

        foreach ($groups as $index => $group) {
            $chosen = array_map(mb_strtolower(...), self::item_choices($item, $group));
            $positions = array_keys(array_intersect(array_map(mb_strtolower(...), $group['choices']), $chosen));
            $attributes .= ' data-fl-g-'.$index.'="'.esc_attr(implode(' ', $positions)).'"';
        }

        return $attributes;
    }

    /**
     * The groups the items belong to, once each whatever their case, in alphabetical order.
     *
     * @param  list<Item>  $items
     * @return list<string>
     */
    public static function group_names(array $items): array
    {
        $names = self::merge_spellings(array_filter(array_map(static fn (Item $item): string => $item->group, $items), static fn (string $name): bool => $name !== ''));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    }

    /**
     * Value and label pairs for an editor select, from a value => label map.
     *
     * @param  array<string, string>  $choices
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $choices): array
    {
        return array_map(
            static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys($choices),
            $choices
        );
    }

    /**
     * The distinct values, in the order they first appear. Spellings that differ
     * only in case are one value, in the spelling used most, or the first of those
     * used equally.
     *
     * @param  array<array-key, string>  $values
     * @return list<string>
     */
    private static function merge_spellings(array $values): array
    {
        $spellings = [];

        foreach ($values as $value) {
            $spellings[mb_strtolower($value)][] = $value;
        }

        return array_map(static function (array $same): string {
            $counts = array_count_values($same);

            // array_count_values() turns a numeric spelling into an integer key.
            return (string) array_search(max($counts), $counts, true);
        }, array_values($spellings));
    }

    /**
     * Sort filter choices alphabetically, naturally and without regard to case.
     *
     * @param  array<array-key, string>  $choices
     * @return list<string>
     */
    private static function sort_choices(array $choices): array
    {
        // usort() renumbers the keys, so the result is a list.
        usort($choices, strnatcasecmp(...));

        return $choices;
    }

    /**
     * One filter group's description.
     *
     * @param  list<string>  $choices
     * @return array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}
     */
    private static function group(string $id, string $label, string $control, string $source, string $key, array $choices): array
    {
        return ['id' => $id, 'label' => $label, 'control' => $control, 'source' => $source, 'key' => $key, 'choices' => $choices];
    }

    /**
     * Print a style's template into a string, with the view's values as its variables.
     *
     * @param  array<string, mixed>  $view
     */
    private static function render_template(string $template, array $view): string
    {
        ob_start();
        (static function (string $__template, array $view): void {
            include $__template;
        })($template, $view);
        $output = ob_get_clean();

        // ob_get_clean() returns false only when no buffer is open, and ob_start() above always opens one.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return is_string($output) ? $output : '';
    }

    /**
     * A notice for people who can edit, and nothing for visitors.
     */
    private static function notice(string $message): string
    {
        if (! current_user_can('edit_posts')) {
            return '';
        }

        return '<div class="uamswp-fl-notice" role="note"><p>'.esc_html($message).'</p></div>';
    }
}
