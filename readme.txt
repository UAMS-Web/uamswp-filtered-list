=== UAMSWP Filtered List ===
Contributors: uams
Tags: tablepress, filter, search, block, accessibility
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.6.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A block that shows any TablePress table as a searchable, filterable list, in UAMS branding.

== Description ==

Adds a Filtered List block. Editors import a spreadsheet into TablePress (the Filtered List Excel template, or their own), add the block, and choose the table, a display style and what one row is called: program, medication, provider. Editors can select columns in bulk, reorder fields and choose which fields appear on cards, in details or as filters. Visitors can search and filter the list. Cards and compact lists open a details window with descriptions and links.

The block is built to meet WCAG 2.1 AA, and works without JavaScript.

Requires TablePress.

== Installation ==

1. Deploy the plugin folder to `/wp-content/plugins/`, or upload the release ZIP on the Plugins screen.
2. Install and activate TablePress.
3. Activate the plugin on the Plugins screen. On a multisite network, activate it for the network or for a single site.

== Changelog ==

= 0.6.0 =
* Choose which columns appear on a card and which appear when a visitor opens the title. With multiple Description columns, each heading labels its own value. Empty fields are skipped.
* Find and select several columns at once. Assign them to Description, Subtitle, Page link, or Search keywords. Change their display order without moving spreadsheet cells.
* Add a filter to a card field or description, or choose Filter only to keep the field off the card and out of the details.

= 0.5.2 =
* A page cannot be published or updated until the block has a table, a column with the Name role, a heading and, when the link to more is on, its button text and URL. A notice in the editor lists what is missing. Save draft still works. A published page whose block is missing one of these shows to visitors as before, and needs it filled in before its next update.

= 0.5.1 =
* A column hidden in TablePress stays out of the block: visitors no longer see it or find its text by searching.
* A number with commas, such as $12,500, shows as typed instead of as separate values.
* The role an editor gives a column under Columns now always takes effect, and the panel shows the role the page uses.
* Filter choices that differ only in punctuation, such as A, A+ and A-, each show only their own items. Spellings that differ only in capital letters, such as Online and online, are one choice.
* After the browser's Back button, a filter that is still set filters the list.
* The search ignores accents and apostrophes: jose finds José, and masters finds Master's.
* The sortable table's first column is headed with what one item is, such as Program, instead of always Item.

= 0.5.0 =
* The search and filter panel has its own width setting, Content (630px) or Wide (1020px), centered and never wider than the block's content width. The default is Content, so a block saved earlier now shows a 630px panel above its list; set the panel to Wide to keep the full width.

= 0.4.0 =
* The plugin is renamed Filtered List (`uamswp-filtered-list`, block `uamswp/filtered-list`) and lists any TablePress table. Two settings name what one row is and what several are, and every label, count and message a visitor reads uses them: "Search medications", "Showing 4 of 37 medications". The column types are Name, Subtitle, Group, Subgroup and Page link; every card takes the cardinal accent, and filter choices are listed alphabetically.
* The block's content can stop at the theme's content width (630px) or wide width (1020px, the default), while its background stays full width.
* With no filters to reset, the Reset filters button is left out, and the message for no matches offers Clear search.
* The block offers three backgrounds (White, Gray, Auto) and three display styles (cards, compact list, sortable table), and always shows outlines. The vivid colors, panel styles, outlines setting, grouped list and A to Z index are removed; a block saved with one shows on Auto, as cards, or with outlines.

= 0.2.1 =
* The editor preview shows the background color behind the block on vivid colors, so the heading and description are readable while editing.

= 0.2.0 =
* The block renders as a UAMS 2020 module: background colors, panel styles on vivid colors, an outlines setting, a description, a hidden-heading option and a link to more.

= 0.1.0 =
* First version: the Degrees and Programs block with the cards display style.
