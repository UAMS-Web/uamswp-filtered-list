One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The Filtered List block needs the TablePress plugin to be active](#the-filtered-list-block-needs-the-tablepress-plugin-to-be-active)
- [Choose a TablePress table in the Filtered List block settings](#choose-a-tablepress-table-in-the-filtered-list-block-settings)
- [TablePress table N could not be loaded](#tablepress-table-n-could-not-be-loaded)
- [This table has no name column](#this-table-has-no-name-column)
- [A column's role is not what its header suggests](#a-columns-role-is-not-what-its-header-suggests)
- [A filter is missing from the page](#a-filter-is-missing-from-the-page)
- [The sortable table shows each item as a stacked block](#the-sortable-table-shows-each-item-as-a-stacked-block)
- [Refusing to run: the Integration suite's own Composer setup is not installed](#refusing-to-run-the-integration-suites-own-composer-setup-is-not-installed)
- [Refusing to run: no WordPress at the path](#refusing-to-run-no-wordpress-at-the-path)
- [Refusing to run: WP_TESTS_DB_NAME is the database the install uses](#refusing-to-run-wp_tests_db_name-is-the-database-the-install-uses)
- [FAIL: files in the download are not what the plugin runs](#fail-files-in-the-download-are-not-what-the-plugin-runs)
- [A file the plugin needs is missing after a WP Pusher install](#a-file-the-plugin-needs-is-missing-after-a-wp-pusher-install)
- [The plugin requires PHP 8.2 or newer and has not loaded](#the-plugin-requires-php-82-or-newer-and-has-not-loaded)
- [No Version header in uamswp-filtered-list.php](#no-version-header-in-uamswp-filtered-listphp)
- [Fixed](#fixed)

## The Filtered List block needs the TablePress plugin to be active

People who can edit the page see this yellow notice where the block should be. Visitors see nothing.

**Cause:** TablePress is not active on the site, so the block has no tables to read.

**Fix:** activate TablePress. On a multisite network it can be network-activated or activated on the site.

## Choose a TablePress table in the Filtered List block settings

People who can edit the page see this yellow notice where the block should be. Visitors see nothing.

**Cause:** no table is chosen in the block.

**Fix:** select the block, and under **Source and style** in the block settings, choose the table under **TablePress table**.

## TablePress table N could not be loaded

People who can edit the page see `TablePress table <ID> could not be loaded. It may have been deleted.` where the block should be. Visitors see nothing.

**Cause:** the table the block points to no longer exists. Usually it was deleted, or an updated spreadsheet was imported with **Add as new table**, which creates a table with a new ID, and the old table was then deleted.

**Fix:** choose the current table under **Source and style**. To update a table later, import with **Replace existing table** and choose the same table, which keeps its ID; [Using the block](Using-the-block.md#update-the-list) covers it.

## This table has no name column

People who can edit the page see `This table has no name column. Choose the column that holds the names under Columns in the block settings.` Visitors see nothing.

**Cause:** no column has the **Name** role. The block gives that role to a column headed Name, Title, Program Name or Program; a table whose name column has another header, such as Medication or Provider, has none until an editor sets it.

**Fix:** under **Columns** in the block settings, set the column that holds the names to **Name**.

## A column's role is not what its header suggests

A column shows on the cards when it should be a filter, becomes a filter when it should only show on the cards, or is treated as a yes/no option.

**Cause:** only the template's headers keep a fixed meaning. For any other header, the block picks the role from the column's values: a column of only yes and no values is a yes/no option, and a column is a filter only when its values are short (under 40 characters), hold no digits, number 12 or fewer, and repeat across rows. So Length of the program (2 years, 18 months) shows on the card because its values hold digits. [Using the block](Using-the-block.md#columns) lists the rules.

**Fix:** under **Columns** in the block settings, choose the role you want. Only the roles you change are saved, so a column added to the table later gets the role the block picks until you change it.

## A filter is missing from the page

A column that should be a filter has no checkboxes or dropdown on the page.

**Cause:** either the column's role is not a filter (see the entry above), or every item in the table has the same value in that column. Values that differ only in capital letters, such as Online and online, count as the same. A filter with only one choice is left out, since it could not narrow the list.

**Fix:** open **Columns**. For **Show on card** or **Description**, check **Also filter by this column**. To offer the filter without displaying the field, choose **Filter only**. The filter needs at least two distinct choices.

## The sortable table shows each item as a stacked block

In the sortable table, each item shows as a block of labeled lines instead of a row.

**Cause:** the table stacks its rows when the block itself is narrower than 48em (768 pixels at the default text size), measured by the block's own width, not the window's. That happens on phones, which is intended. With the UAMS 2020 theme the block is always full width; with another theme, how wide a full-width block is depends on the theme.

**Fix:** none is needed on a phone. On a wider screen with another theme, check that the theme supports full-width blocks.

## Refusing to run: the Integration suite's own Composer setup is not installed

`composer test:integration` stops with:

```text
Refusing to run: the Integration suite's own Composer setup is not installed.
Run `composer setup:integration` (or `composer install` in tests/Integration) first.
```

**Cause:** the integration suite has its own `composer.json` in `tests/Integration/` (PHPUnit 9.6, `wp-phpunit`, the polyfills), separate from the root's Pest setup, and its `vendor/` is missing.

**Fix:** run `composer setup:integration`.

## Refusing to run: no WordPress at the path

`composer test:integration` stops with `Refusing to run: no WordPress at <path>.`

**Cause:** the suite boots a real WordPress. Unset, `WP_TESTS_ABSPATH` points at the install this checkout sits in, five levels up from `tests/Integration/`, and there is none there.

**Fix:** check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy, for example one fetched with `wp core download --path=<dir>`.

## Refusing to run: WP_TESTS_DB_NAME is the database the install uses

`composer test:integration` stops with:

```text
Refusing to run: WP_TESTS_DB_NAME is '<name>', the database the
WordPress install at <path> uses. The test installer drops every table it
finds. Point WP_TESTS_DB_NAME at a database you can afford to lose.
```

**Cause:** the test installer drops every table it finds and rebuilds the schema. The bootstrap reads `DB_NAME` from the surrounding install's `wp-config.php` and refuses when the test database is the same one.

**Fix:** set `WP_TESTS_DB_NAME` to a database nothing else uses, and create it first (the default is `uamswp_filtered_list_tests`).

## FAIL: files in the download are not what the plugin runs

`composer check:archive`, or the download-archive check in CI, ends with:

```text
FAIL: <n> of <m> file(s) in the download are not what the plugin runs; add a keep-list to .gitattributes (see the keep-the-download-to-what-runs rule)
```

Each offending path is listed above it as `not for the download: <path>`.

**Cause:** a keep-list line puts back a path that is configuration, documentation, tests or build tooling, or the first two deny lines of `.gitattributes` were removed.

**Fix:** remove the offending `-export-ignore` line, or restore `/* export-ignore` and `/.* export-ignore` at the top of the keep-list. [Adding a runtime folder](Adding-a-runtime-folder.md) shows the shape.

## A file the plugin needs is missing after a WP Pusher install

The plugin works in development and fails on a site, and the site's copy of the plugin has no folder the code loads from.

**Cause:** the folder is not in the keep-list, so `git archive` leaves it out of the branch download and the release ZIP. The download-archive check reports files that should not ship; it does not report a runtime file that is missing.

**Fix:** add the folder's two `-export-ignore` lines, as [Adding a runtime folder](Adding-a-runtime-folder.md) describes.

## The plugin requires PHP 8.2 or newer and has not loaded

An administrator sees the notice `UAMSWP Filtered List requires PHP 8.2 or newer and has not loaded.`, and none of the plugin's screens appear.

**Cause:** the site runs a PHP older than the floor. `Requires PHP` in the header stops an install on an older PHP, but not a site that is downgraded underneath an active plugin; the floor guard in the main file shows this notice instead of a fatal error.

**Fix:** move the site to PHP 8.2 or newer.

## No Version header in uamswp-filtered-list.php

`composer build` stops with `Error: No Version header in uamswp-filtered-list.php`.

**Cause:** `scripts/build-zip.mjs` names the ZIP from the main file's `Version` header when no `--version` is passed, and the header has no `Version:` line.

**Fix:** restore the `Version:` line in the plugin header. [Cutting a release](Cutting-a-release.md) covers where the number is written.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
