<?php

/**
 * Shared opening for every style: the UAMS module wrapper, the heading and description, the filter form and the result count.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, items: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, noun: array{singular: string, plural: string}, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, filters_width: string, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var string $uamswp_fl_id
 * @var int $uamswp_fl_total
 * @var string $uamswp_fl_heading_tag
 * @var string $uamswp_fl_count
 * @var array<string, string> $uamswp_fl_strings
 * @var Closure(string): string $uamswp_fl_icon
 * @var string $uamswp_fl_button
 * @var string $uamswp_fl_plural
 */
?>
<section <?php echo $view['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes its output.?> data-uamswp-fl data-strings="<?php echo esc_attr((string) wp_json_encode($uamswp_fl_strings)); ?>">
<div class="container-fluid">
<div class="row">
    <div class="col-12<?php echo $view['hide_heading'] && $view['description'] === '' ? ' uamswp-fl__visually-hidden' : ''; ?>">
        <<?php echo esc_html($uamswp_fl_heading_tag); ?> class="module-title uamswp-fl__heading<?php echo $view['hide_heading'] ? ' uamswp-fl__visually-hidden' : ''; ?>" id="<?php echo esc_attr($uamswp_fl_id.'-heading'); ?>"><span class="title"><?php echo esc_html($view['heading']); ?></span></<?php echo esc_html($uamswp_fl_heading_tag); ?>>
        <?php if ($view['description'] !== '') { ?>
            <div class="module-description uamswp-fl__lead"><p><?php echo esc_html($view['description']); ?></p></div>
        <?php } ?>
    </div>

    <div class="col-12">
    <div class="uamswp-fl__panel uamswp-fl__surface">
    <?php if ($view['show_filters'] && $uamswp_fl_total > 1) { ?>
        <form class="uamswp-fl__filters uamswp-fl__filters--<?php echo esc_attr($view['filters_width']); ?>" role="search" aria-label="<?php /* translators: %s: the block's plural noun, such as programs. */ echo esc_attr(sprintf(__('Filter %s', 'uamswp-filtered-list'), $uamswp_fl_plural)); ?>" data-fl-filters hidden>
            <div class="uamswp-fl__field uamswp-fl__field--search">
                <label for="<?php echo esc_attr($uamswp_fl_id.'-search'); ?>"><?php /* translators: %s: the block's plural noun, such as programs. */ echo esc_html(sprintf(__('Search %s', 'uamswp-filtered-list'), $uamswp_fl_plural)); ?></label>
                <input type="search" id="<?php echo esc_attr($uamswp_fl_id.'-search'); ?>" name="search" autocomplete="off" spellcheck="false" data-fl-search>
            </div>

            <?php foreach ($view['groups'] as $uamswp_fl_g => $uamswp_fl_group) { ?>
                <?php $uamswp_fl_gid = $uamswp_fl_id.'-'.$uamswp_fl_group['id']; ?>
                <?php if ($uamswp_fl_group['control'] === 'select') { ?>
                    <div class="uamswp-fl__field" data-fl-group="<?php echo esc_attr((string) $uamswp_fl_g); ?>">
                        <label for="<?php echo esc_attr($uamswp_fl_gid); ?>"><?php echo esc_html($uamswp_fl_group['label']); ?></label>
                        <select id="<?php echo esc_attr($uamswp_fl_gid); ?>" name="<?php echo esc_attr($uamswp_fl_group['id']); ?>">
                            <option value=""><?php esc_html_e('All', 'uamswp-filtered-list'); ?></option>
                            <?php foreach ($uamswp_fl_group['choices'] as $uamswp_fl_index => $uamswp_fl_choice) { ?>
                                <option value="<?php echo esc_attr((string) $uamswp_fl_index); ?>"><?php echo esc_html($uamswp_fl_choice); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } else { ?>
                    <fieldset class="uamswp-fl__group" data-fl-group="<?php echo esc_attr((string) $uamswp_fl_g); ?>">
                        <legend><?php echo esc_html($uamswp_fl_group['label']); ?></legend>
                        <?php foreach ($uamswp_fl_group['choices'] as $uamswp_fl_index => $uamswp_fl_choice) { ?>
                            <div class="uamswp-fl__check">
                                <input type="checkbox" id="<?php echo esc_attr($uamswp_fl_gid.'-'.$uamswp_fl_index); ?>" name="<?php echo esc_attr($uamswp_fl_group['id']); ?>" value="<?php echo esc_attr((string) $uamswp_fl_index); ?>">
                                <label for="<?php echo esc_attr($uamswp_fl_gid.'-'.$uamswp_fl_index); ?>"><?php echo $uamswp_fl_icon($uamswp_fl_choice); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html($uamswp_fl_choice); ?></label>
                            </div>
                        <?php } ?>
                    </fieldset>
                <?php } ?>
            <?php } ?>

            <?php if ($view['groups'] !== []) { ?>
                <?php // With the search box alone there are no filters to reset; the empty state offers Clear search instead.?>
                <div class="uamswp-fl__actions">
                    <button type="reset" class="uamswp-fl__reset<?php echo esc_attr($uamswp_fl_button); ?>"><?php esc_html_e('Reset filters', 'uamswp-filtered-list'); ?></button>
                </div>
            <?php } ?>
        </form>
    <?php } ?>

    <p class="uamswp-fl__status" role="status" data-fl-status><?php echo esc_html($uamswp_fl_count); ?></p>
