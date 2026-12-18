<?php

/**
 * Shared setup for every style: IDs, heading levels, the format icons, the noun and the status strings.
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

$uamswp_fl_id = $view['id'];
// Labels depend on the configured columns, even when one row has blanks.
$uamswp_fl_roles = array_column($view['columns'], 'role');
$uamswp_fl_label_details = count(array_intersect($uamswp_fl_roles, [Column::DESCRIPTION, Column::DETAIL_FILTER])) > 1;
$uamswp_fl_label_links = count(array_keys($uamswp_fl_roles, Column::URL, true)) > 1;
$uamswp_fl_total = count($view['items']);
$uamswp_fl_heading_tag = 'h'.$view['heading_level'];
// With the UAMS 2020 theme, buttons take its Bootstrap classes; elsewhere the plugin's own styles apply.
$uamswp_fl_button = $view['theme_buttons'] ? ' btn btn-outline-primary' : '';
$uamswp_fl_button_solid = $view['theme_buttons'] ? ' btn btn-primary' : '';
$uamswp_fl_card_tag = 'h'.min(6, $view['heading_level'] + 1);
/*
 * Delivery format icons, matched to a value by its slug, wherever the value
 * shows: a filter choice or a card fact. Decorative: each one sits beside its
 * visible text, so every SVG is aria-hidden and the text carries the meaning.
 */
$uamswp_fl_icons = [
    'on-campus' => '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
    'in-person' => '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
    'online' => '<rect x="4" y="5" width="16" height="11" rx="1"/><path d="M2 19h20"/>',
    'hybrid' => '<path d="M4 7h11l-3-3M20 17H9l3 3"/>',
];
$uamswp_fl_icon = static fn (string $value): string => isset($uamswp_fl_icons[sanitize_title($value)])
    ? '<svg class="uamswp-fl__icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$uamswp_fl_icons[sanitize_title($value)].'</svg>'
    : '';

// The block's own noun, singular and plural, set in its settings: "program" and "programs", "item" and "items" by default.
$uamswp_fl_singular = $view['noun']['singular'];
$uamswp_fl_plural = $view['noun']['plural'];
$uamswp_fl_count = $uamswp_fl_total.' '.($uamswp_fl_total === 1 ? $uamswp_fl_singular : $uamswp_fl_plural);

// The noun is filled in here and the counts in view.js, so `%1$d` and `%2$d` reach the script intact.
$uamswp_fl_strings = [
    /* translators: 1: number of items shown, 2: total number of items, 3: the block's plural noun, such as programs. Keep %1$d and %2$d as written. */
    'showing' => str_replace('%3$s', $uamswp_fl_plural, __('Showing %1$d of %2$d %3$s', 'uamswp-filtered-list')),
    /* translators: 1: total number of items, 2: the block's plural noun, such as programs. Keep %1$d as written. */
    'all' => str_replace('%2$s', $uamswp_fl_plural, __('Showing all %1$d %2$s', 'uamswp-filtered-list')),
    'details' => __('details', 'uamswp-filtered-list'),
];
