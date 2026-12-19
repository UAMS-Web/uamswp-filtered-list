<?php

/**
 * Display style: sortable table.
 *
 * A row per item and a column per group, subgroup, filter and fact
 * column. Each column header holds a sort button; view.js sorts the rows and
 * sets `aria-sort`. The item's name links to its page. Below 48em of block
 * width each row stacks, its cells labeled by their column; the explicit ARIA roles keep the
 * table's semantics when CSS changes its display.
 *
 * Variables: $view, from Block::render().
 *
 * @var array{id: string, items: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, noun: array{singular: string, plural: string}, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, filters_width: string, wrapper_attributes: string} $view
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;
use UAMSWeb\FilteredList\Module;

defined('ABSPATH') || exit;

// Block::render_template() includes this file inside a closure, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

require __DIR__.'/parts/setup.php';

/**
 * Set by parts/setup.php.
 *
 * @var string $uamswp_fl_id
 * @var string $uamswp_fl_card_tag
 * @var string $uamswp_fl_singular
 * @var bool $uamswp_fl_label_links
 * @var Closure(string): string $uamswp_fl_icon
 */
require __DIR__.'/parts/header.php';

// The first column holds the items' names, so its header is the block's own noun: "Program", or "Item" when none is set.
$uamswp_fl_name_header = Module::capitalize($uamswp_fl_singular);
$uamswp_fl_headers = Block::table_headers($view['columns'], $view['options_label']);
$uamswp_fl_svg = static fn (string $modifier, string $path): string => '<svg class="uamswp-fl__sort-icon uamswp-fl__sort-icon--'.$modifier.'" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="'.$path.'"/></svg>';
// The sort order is announced from aria-sort; the icons only show it.
$uamswp_fl_sort_icon = $uamswp_fl_svg('none', 'M8 9l4-4 4 4M16 15l-4 4-4-4').$uamswp_fl_svg('asc', 'M8 14l4-4 4 4').$uamswp_fl_svg('desc', 'M16 10l-4 4-4-4');
?>
    <div class="uamswp-fl__table-wrap">
        <table class="uamswp-fl__table" role="table" aria-labelledby="<?php echo esc_attr($uamswp_fl_id.'-heading'); ?>" data-fl-list data-fl-table>
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader"><button type="button" class="uamswp-fl__sort has-background has-text-color" data-fl-sort="0"><?php echo esc_html($uamswp_fl_name_header); ?><?php echo $uamswp_fl_sort_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?></button></th>
                    <?php foreach ($uamswp_fl_headers as $uamswp_fl_index => $uamswp_fl_header) { ?>
                        <th scope="col" role="columnheader"><button type="button" class="uamswp-fl__sort has-background has-text-color" data-fl-sort="<?php echo esc_attr((string) ($uamswp_fl_index + 1)); ?>"><?php echo esc_html($uamswp_fl_header['label']); ?><?php echo $uamswp_fl_sort_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?></button></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ($view['items'] as $uamswp_fl_item) { ?>
                    <tr role="row" <?php echo Block::item_attributes($uamswp_fl_item, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
                        <th scope="row" role="rowheader" data-label="<?php echo esc_attr($uamswp_fl_name_header); ?>">
                            <?php if ($uamswp_fl_label_links) { ?>
                                <?php echo esc_html($uamswp_fl_item->display_name()); ?>
                                <?php foreach ($uamswp_fl_item->links as $uamswp_fl_link) { ?>
                                    <br><a href="<?php echo esc_url($uamswp_fl_link['url']); ?>"><?php echo esc_html($uamswp_fl_link['label']); ?></a>
                                <?php } ?>
                            <?php } elseif ($uamswp_fl_item->url !== '') { ?>
                                <a href="<?php echo esc_url($uamswp_fl_item->url); ?>"><?php echo esc_html($uamswp_fl_item->display_name()); ?></a>
                            <?php } else { ?>
                                <?php echo esc_html($uamswp_fl_item->display_name()); ?>
                            <?php } ?>
                        </th>
                        <?php foreach ($uamswp_fl_headers as $uamswp_fl_header) { ?>
                            <td role="cell" data-label="<?php echo esc_attr($uamswp_fl_header['label']); ?>"><?php echo esc_html(Block::table_cell($uamswp_fl_item, $uamswp_fl_header['key'])); ?></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php
require __DIR__.'/parts/footer.php';
