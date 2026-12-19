The block ships three display styles. A style is a PHP template that receives the parsed items, so a new look needs no change to the parsing or the editor.

| Style | Template | What it shows |
| --- | --- | --- |
| Cards with filters | `templates/cards.php` | A card per item with its facts; the name opens the details window. |
| Compact list | `templates/list.php` | A row per item: its name and one line of its group and facts. The name opens the details window. |
| Sortable table | `templates/table.php` | A row per item and a column per group, subgroup, filter and fact column. Each header sorts its column. Below 48em of block width the rows stack, each cell labeled by its column. |

Every style uses the shared partials in `templates/parts/`: `setup.php`, `header.php` (heading, filters, result count), `facts.php`, `details.php`, `row.php` (the compact row) and `footer.php` (empty state and details window).

## In this plugin

1. Copy the closest template to a new file in `templates/` and change its markup. Keep the `parts/` includes, so the filters, result count and details window stay the same.
2. Add the style to `Styles::all()` in `includes/Styles.php`, with a label and the template path.
3. Add its CSS to `blocks/filtered-list/style.css`, scoped to a class the template puts on its wrapper.
4. If it filters or opens a window, reuse the `data-fl-*` attributes; `view.js` works on any template that uses them. `Block::item_attributes()` writes an item's `data-fl-card`, search text and filter values. A filter value is the position of the choice in its group's `choices`, counted from 0, so a template that prints its own filter controls gives each one that position as its value. An element with `data-fl-section` hides when no item in it matches, and so does the jump link carrying `data-fl-jump` with that section's ID. A table with `data-fl-table` sorts by the `data-fl-sort` buttons in its header.
5. For what a card shows, `Block::facts()` returns each fact's label and values in column order.

## From a theme or another plugin

```php
add_filter('uamswp_filtered_list_styles', static function (array $styles): array {
    $styles['compact-list'] = [
        'label' => __('Compact list', 'my-theme'),
        'template' => get_theme_file_path('filtered-list/compact-list.php'),
    ];

    return $styles;
});
```

Entries without a `label` and a `template` are dropped, and the cards style is always kept as the fallback.

## What a template receives

A single `$view` array:

| Key | Contents |
| --- | --- |
| `id` | A unique ID for this block on the page, for `id` and `aria-*` attributes. |
| `items` | A list of `Item` objects, sorted by name. |
| `columns` | A list of `Column` objects in display order. Each has a `key`, `label`, and `role`. Its `index` still points to the original table column. |
| `groups` | The filter groups, in display order. Each has an `id`, a `label`, a `control` (`select` or `checkbox`) and its `choices`. `Block::item_choices()` gives an item's values in a group. |
| `options_label` | The name of the yes/no options group, Options unless the editor named it. |
| `noun` | What one item and several items are called, `singular` and `plural`: program and programs, or item and items. Use the plural in any text that counts or names the list. |
| `heading`, `heading_level` | The heading text (may be empty) and its level, 2 to 5. |
| `show_filters` | Whether the editor turned filters on. |
| `filters_width` | The search and filter panel's width, `content` or `wide`. The shared header part adds it to the filter form as `uamswp-fl__filters--content` or `uamswp-fl__filters--wide`. |
| `wrapper_attributes` | The block wrapper's attributes from `get_block_wrapper_attributes()`. |

Escape everything a template prints: `esc_html()` for text, `esc_url()` for the item's URL, and `wp_kses_post()` for the description.

## Keep it accessible

A new style must meet the same bar as the cards. [Accessibility](Accessibility.md) lists what that means and how to check it.
