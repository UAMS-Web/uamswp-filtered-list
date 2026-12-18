<?php

/**
 * An item's descriptions and page links, which the details window shows.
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
 * @var Item $uamswp_fl_item
 * @var bool $uamswp_fl_label_details
 * @var bool $uamswp_fl_label_links
 * @var string $uamswp_fl_button_solid
 */
?>
                <?php if ($uamswp_fl_item->details !== [] || $uamswp_fl_item->links !== []) { ?>
                    <div class="uamswp-fl__details" data-fl-details>
                        <?php if ($uamswp_fl_label_details && $uamswp_fl_item->details !== []) { ?>
                            <dl class="uamswp-fl__fields">
                                <?php foreach ($uamswp_fl_item->details as $uamswp_fl_detail) { ?>
                                    <dt><?php echo esc_html($uamswp_fl_detail['label']); ?></dt>
                                    <dd class="uamswp-fl__description"><?php echo wp_kses_post(wpautop($uamswp_fl_detail['value'])); ?></dd>
                                <?php } ?>
                            </dl>
                        <?php } elseif ($uamswp_fl_item->description !== '') { ?>
                            <div class="uamswp-fl__description"><?php echo wp_kses_post(wpautop($uamswp_fl_item->description)); ?></div>
                        <?php } ?>
                        <?php foreach ($uamswp_fl_item->links as $uamswp_fl_link) { ?>
                            <p class="uamswp-fl__cta-wrap">
                                <a class="uamswp-fl__cta<?php echo esc_attr($uamswp_fl_button_solid); ?>" href="<?php echo esc_url($uamswp_fl_link['url']); ?>">
                                    <?php
                                    /* translators: %s: the item's name with its subtitle, such as Nursing (BSN). */
                                    echo esc_html($uamswp_fl_label_links ? $uamswp_fl_link['label'] : sprintf(__('Visit the page for %s', 'uamswp-filtered-list'), $uamswp_fl_item->display_name()));
                            ?>
                                </a>
                            </p>
                        <?php } ?>
                    </div>
                <?php } ?>
