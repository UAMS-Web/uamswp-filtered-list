# UAMSWP Filtered List

A WordPress block that shows any TablePress table as a searchable, filterable list, in UAMS branding: degree programs, $4 medications, providers, events. Editors fill in an Excel template (or use their own spreadsheet), import it into TablePress, add the **Filtered List** block to a page, and choose the table, a display style and what one row is called. Editors can assign several columns at once, reorder fields, choose which ones appear on cards or in details, and set filters. Visitors search and filter the list in the block's own words ("Search medications", "Showing 4 of 37 medications"), and each card opens a details window with descriptions and page links.

The plugin is built from [UAMS-Web/wordpress-plugin-template](https://github.com/UAMS-Web/wordpress-plugin-template) and targets WCAG 2.1 AA. Long-form documentation is in the wiki, published from [`docs/wiki/`](docs/wiki/Home.md).

## Requirements

- WordPress 6.8 or newer, PHP 8.2 or newer.
- [TablePress](https://wordpress.org/plugins/tablepress/), listed as a required plugin.

## Use it

1. Fill in `UAMS Filtered List Template.xlsx` ([The Excel template](docs/wiki/The-Excel-template.md)) and save it with the List sheet selected.
2. Import it in **TablePress > Import a Table**.
3. Add the **Filtered List** block to a page and choose the table. [Using the block](docs/wiki/Using-the-block.md) covers the settings and updating the list later.

## What is in it

| Path | Purpose |
| --- | --- |
| `uamswp-filtered-list.php` | The main file: plugin header (with `Requires Plugins: tablepress`), guards, boot. |
| `includes/Block.php` | Registers the block, hands the editor the table list, and renders the block on the server. |
| `includes/ItemParser.php` | Turns a table's cells into `Item` objects by header name. Pure PHP, fully unit tested. |
| `includes/TablePressSource.php` | Reads tables through `TablePress::$model_table`. |
| `includes/Styles.php` | The display styles, extendable through the `uamswp_filtered_list_styles` filter. |
| `templates/cards.php` | Cards with filters and a details window. The compact list shares the window. |
| `blocks/filtered-list/` | `block.json`, the editor script, the front-end script and the styles. Plain JavaScript with no build step, because sites deploy a branch. |
| `tests/Unit/` | Pest and Brain Monkey: no WordPress, no database. |

The block is dynamic: the page saves only the block's settings, and the markup is built from the table on every request, so a table update shows without editing the page.

## Develop

```bash
composer install
composer setup:integration            # the integration suite's own Composer setup
composer test:unit                    # Pest
node --test tests/*.test.cjs          # column choices and details window
composer test:integration             # PHPUnit 9.6 against WordPress and a database
composer stan                         # PHPStan
composer test:pint                    # formatting (composer fix:pint to apply)
composer test:phpcs                   # WordPress security sniffs
composer test:refactor                # Rector, dry run
composer check:archive                # the download holds only what the plugin runs
npm ci && npm run spell               # cspell, with cspell.json and project-words.txt
LINT_PHP=/path/to/php8.2 composer lint:floor   # parse shipped files on the floor PHP
```

### The integration suite

It boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**.

1. Create a database you can afford to lose: `mysql -u root -e 'CREATE DATABASE uamswp_filtered_list_tests'`.
2. Check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy: `wp core download --path=/tmp/wordpress --version=7.0.8`.
3. Run `composer test:integration`. Set `WP_MULTISITE=1` to run it as a multisite. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults. The bootstrap refuses to run against the install's own database.

## Public by default, and the switch for a private plugin

A plugin made from the template is **public** and runs its checks in GitHub Actions (`.github/workflows/ci.yml`), which calls the shared chain in `UAMS-Web/uams-ci-workflows`. [Continuous integration](docs/wiki/Continuous-integration.md) lists its jobs, the pins and the one check a ruleset requires.

To make a plugin **private**, follow [Making a plugin private](docs/wiki/Making-a-plugin-private.md). Private repositories pay for Actions minutes, so `ci.yml` stays in place and runs the chain there only while the organization variable `RUN_REMOTE_CI` is `true`; otherwise the checks run with the shared local CI runner.

## Cut a release

[Cutting a release](docs/wiki/Cutting-a-release.md) covers raising the version, publishing the release, and the upload ZIP that `release.yml` attaches to it. Sites deploy a branch through WP Pusher, so nothing is built at deploy time.

## The download keep-list

`.gitattributes` excludes everything from a branch download and names back only what the plugin runs, and `composer check:archive` and CI fail a change that ships anything else. [Adding a runtime folder](docs/wiki/Adding-a-runtime-folder.md) explains why and how to add a folder to it.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- First Last

A plugin made from the template replaces the placeholder with its own developers: a person with a merged commit on the default branch, by full name, in alphabetical order by surname. Bots and AI tools are not listed. The header names UAMS Web Services as the `Author` and not individual developers, and a fork of a third-party project keeps the upstream `Author` and `Author URI` and credits UAMS Web Services' changes here instead.

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
