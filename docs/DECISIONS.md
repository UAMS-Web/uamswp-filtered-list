# Decision log

The canonical record of why the template is the way it is: the reasoning and the rejected alternatives behind decisions that have closed. It guards against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question or picking an approach, check here first.

**When a decision closes, record the verdict in both places.** Here (the cross-ticket index) and in the GitHub issue's `## Decision` section (the per-ticket record).

## How to add an entry

Entries run oldest first, so a new entry is appended to the end of the file. Every heading is `## YYYY-MM-DD`, a space, and a short title, with exactly one blank line above it.

```markdown
## YYYY-MM-DD <short decision title> (<#issue or area>)

**Decision.** <what was decided>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the docs/ companion or the GitHub issue>
```

## 2026-10-30 First version of the template (#1)

**Decision.** A plugin made from the template is public by default, with checks in GitHub Actions; the README documents the switch to the shared local CI runner for a private plugin. Sites deploy a branch through WP Pusher, so runtime libraries are committed and nothing is built at deploy time; a script builds the upload ZIP and a workflow attaches it to a GitHub release, with no `dist/` directory committed. The release workflow, `release.yml`, builds it.

**Why.** Most new plugins are expected to be public, where Actions minutes are free. A branch install needs no build step, and a release ZIP serves a manual upload.

**Rejected.** Private by default with the local CI runner (kept as the documented switch). A committed `dist/` ZIP (every change to a packaged file conflicts on the binary). Branch only with no ZIP (no artifact for a manual upload). Deriving the template from `UAMS-Web/uamswp-search` (carries that plugin's code and history into every new plugin).

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-10-31 Choices the build made (#1)

**Decision.**

- **Names.** Slug and text domain `uams-plugin-template`, namespace `UAMSWeb\PluginTemplate`, prefix `uams_plugin_template` (constants `UAMS_PLUGIN_TEMPLATE_`). The README lists every place to rename.
- **WordPress pin.** The integration suite pins `wp-phpunit` `~7.0.0` and CI downloads WordPress 7.0.8: two UAMS sites (`uamshealth.com`, `medicine.uams.edu`) served core asset version `7.0.8` on 2026-10-31. `uams.edu` hides its version and was not measured. The header's `Requires at least` was 6.9 here; the 2026-11-02 entry below lowers it to 6.8.
- **No Composer autoloader at runtime.** The plugin loads its classes with a small PSR-4 autoloader in `includes/autoload.php`, so the deployed branch needs no `vendor/` directory. Composer holds development tools only.
- **The archive check is a copy.** This repository is not a sync target, so `scripts/check-download-archive.mjs` is a verbatim copy of the shared download-archive check. A plugin that onboards to the sync takes the synced copy and may delete this one.
- **No shared sync files.** The template carries no `.claude/`, `.agents/` or `.cursor/` files: the sync delivers them when a plugin is onboarded.
- **Multisite.** The integration suite runs in Actions both as a single site and as a multisite (`WP_MULTISITE=1`).

**Why.** Each follows from the ticket's decision and the shared WordPress standard.

**Rejected.** Pinning WordPress 7.1, the latest, because the measured sites run 7.0.8. Committing Composer's `vendor/` for the autoloader, which would put development tooling beside runtime code.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-10-31 WordPress.org directory guidelines the template leaves out (#1)

**Decision.** The directory guidelines bind only plugins published on WordPress.org, which these are not. The template follows the ones that are also good practice: no bundled libraries WordPress already ships, no remote code, local assets. It leaves out:

- **The `readme.txt` `Contributors` list naming WordPress.org accounts.** It names `uams`, a placeholder, because no plugin here is published there.
- **WordPress.org's rule against a plugin updating itself from outside the directory.** `Update URI: false` blocks updates from the directory, and updates arrive by WP Pusher or a manual ZIP upload.
- **The 64-character plugin-slug and trademark review.** A UAMS plugin's name is the institution's own.
- **A `languages/` folder left to WordPress.org's translation service.** The plugin loads its own translations with `load_plugin_textdomain()`, which WordPress.org plugins no longer need.

**Why.** Following them would add steps with no reader.

**Rejected.** Treating the directory guidelines as binding for every plugin.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-11-02 WordPress floor 6.8 and stubs pinned to it (#6)

**Decision.**

- **The floor is WordPress 6.8.** The plugin header's and `readme.txt`'s `Requires at least` say 6.8.
- **The stubs match the floor.** `php-stubs/wordpress-stubs` is required as `~6.8.0`, so PHPStan checks the example code against the oldest supported WordPress and rejects a function 6.8 lacks. `.github/dependabot.yml` ignores stub updates of 6.9.0 and later, so they move only when the floor does.
- **The integration suite is unchanged.** It stays on `wp-phpunit` `~7.0.0` and WordPress 7.0.8, the version most sites run.
- **Site versions, read with `wp core version` on both hosting servers on 2026-11-02.** Most sites run WordPress 7.0.8 (`uamshealth.com`, `medicine.uams.edu` and 25 others), `web.uams.edu` runs 7.0.7, and `news.uams.edu` and `idhi.uams.edu` run 6.8.12.

**Why.** A 6.9 floor did not promise to work on the two sites still on 6.8.12, and a stubs range reaching past the floor let static analysis accept functions those sites lack. The lock held 6.9.4, and Dependabot's #4 would have moved it to 7.1.2, ahead of every production site.

**Rejected.** Leaving the floor at 6.9, which excludes two production sites. Following the latest stubs, which checks the code against a WordPress no site runs.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/6

## 2026-11-02 Required checks on the template come from atomic rulesets (#9)

**Decision.** The template belongs to no ruleset family and takes the `required_checks` property with both values, `ci-aggregate` and `pr-body`, so its default branch requires three status check contexts:

- **`CI`**, from organization ruleset `26449830` (`ci-aggregate`). It is the final job of `ci.yml`, which needs every other job, runs `if: always()` and fails unless each needed job succeeded.
- **`Attribution footer` and `Closing keywords`**, from organization ruleset `26449671` (`pr-body`).

`Aggregate needs` fails a pull request that leaves a job out of the `CI` needs list, so a job added or renamed later needs no ruleset edit. The per-job required-checks guard (`check-required-checks.mjs --strict`) is not delivered to the template and is retired for every repository that takes `ci-aggregate`.

**Why.** Naming each job in a ruleset makes a renamed job block every merge until the ruleset is edited, and a skipped job counts as passing. One aggregate context moves that check into `ci.yml`, where the change that adds a job also updates the list. The guard compared reported job names with the ruleset, which is the wrong comparison once only three names are required: it reports every job as not required. A required context that nothing reports blocks the next pull request loudly, and `Aggregate needs` covers a job left out of `CI`, so the guard checks nothing the aggregate does not.

**Rejected.** A `plugin` ruleset family. Naming each job in a ruleset. A ruleset on this repository alone. Keeping the per-job guard beside the aggregate.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/9

## 2026-11-08 The template's `ci.yml` calls the shared chain (#19)

**Decision.** `ci.yml` is the shared caller: one `checks` job calls `UAMS-Web/uams-ci-workflows` with `linux-only: true`, `mutate: false`, `mutate-ignore-paths: includes`, the `floor-lint`, `download-archive` and `phpcs` jobs on, and `pest-command: composer test:unit`. `integration` stays in `ci.yml` as a plain job, and `CI` needs `checks` and `integration`. The call is pinned to commit `200584d8864e515a8f4801851fdf0cf6ae72e523`, the first to carry the plugin inputs, because the newest tag, `v0.8.0`, predates them. The setup action's `integration` input now defaults to `'true'`, because the chain's PHPStan job calls the action without it and cannot run without the integration suite's dependencies.

**Why.** One CI definition serves every repository, so a plugin made from the template no longer starts on a copy that drifts. The integration matrix needs a MySQL service and a WordPress download that the chain does not carry, so it stays beside the call.

**Rejected.** Moving `integration` into the chain. Keeping the template's own copy of the checks. Passing `integration: 'true'` through the chain, which has no such input.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/19

## 2026-11-12 The template's `checks` call runs all three operating systems and mutation testing (#30)

**Decision.** The `checks` call drops `linux-only: true` and `mutate: false`, so the chain runs its Linux, Windows and macOS legs and its mutation job. The pin moves from commit `200584d8864e515a8f4801851fdf0cf6ae72e523` to the tag `v0.10.1`, which carries the plugin inputs. The other inputs are unchanged. This supersedes the `linux-only`, `mutate` and pin parts of the entry of 2026-11-08 (#19).

**Why.** The check in `UAMS-Web/uams-ci-workflows#39` reads the template's CI run at each new release and needs every job the chain defines to have run. A tag is also a pin that a newer-chain change can move deliberately, where a bare commit cannot be told from an arbitrary one.

**Rejected.** Keeping Linux only, which leaves the Windows and macOS legs unexercised by the one repository every plugin starts from. Keeping the bare commit, now that a tag carries the inputs.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/30

## 2026-11-14 The template checks each chain release's runner legs with `legs` (#32)

**Decision.** `ci.yml` gains a `legs` job that calls `UAMS-Web/uams-ci-workflows/.github/workflows/runner-legs.yml` with `needs: [checks]`, `if: always()` and read permissions on contents, actions and checks. Both pins, the `checks` call and `legs`, move to the tag `v0.11.1`, the first to carry a working `runner-legs.yml` (`v0.11.0` carries it but reads an empty `github.job_workflow_sha`, `UAMS-Web/uams-ci-workflows#49`), and must name the same commit. `CI` needs `checks`, `legs` and `integration`.

**Why.** Since #30 the `checks` call runs every job classified for three runners on all three, so its run on the bump to each new tag is the proof that the release runs each job where its classification says. That proof needs a job that reads the run and fails on a missing leg (`UAMS-Web/uams-ci-workflows#39`). `if: always()` makes it read a run whose chain failed, because a job skipped by a failed dependency is a missing leg.

**Rejected.** Pinning `legs` to a different tag than `checks`, which the check rejects because the classification it reads would not be the one that ran. Leaving `legs` out of the `needs:` of `CI`, which would let a failed leg check merge.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/32

## 2026-11-18 The spell check runs from a root `package.json` (#42)

**Decision.** The template checks its spelling with cspell through the shared `spell-check` skill's setup: `cspell.json` and `project-words.txt` at the root, `scripts/spell.mjs`, a root `package.json` whose only development dependency is `cspell` (pinned to `10.4.0`), a committed `package-lock.json`, and a `spell` job in `ci.yml` that runs `npm ci` and `npm run spell` and is in the `needs:` of `CI`. Dependabot watches the npm ecosystem. The project owner chose this route on 2026-11-18.

**Why.** The `american-english-prose` rule and the pull-request workflow assume a spell check, and the template had none. The skill's route makes the local run and the Actions job the same command. The download keep-list already leaves `package.json`, the lock file and `scripts/` out of the plugin download.

**Rejected.** Running a pinned `npx cspell` with no `package.json`, which adds nothing to the dependencies but departs from the shared skill and leaves Dependabot nothing to update. Leaving the template without a spell check.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/42

## 2026-12-02 The template defines `composer mutate`, and mutation testing stays on (#73)

**Decision.** `composer.json` gains a `mutate` script, `pest --mutate --path=includes`, which the chain's `mutate` job calls as `composer mutate -- --min=100` on a full pass and with `--path=<changed files>` on a pull request or push. A later `--path` replaces the script's own, so a changed-file run mutates only those files. The one mutant the Unit suite cannot reach, the file-scope `defined('ABSPATH') || exit;` guard in `includes/autoload.php`, which runs once in the Unit bootstrap before coverage starts, carries a `@pest-mutate-ignore` annotation with its reason. `mutate: false` is not restored.

**Why.** The entry of 2026-11-12 (#30) turned mutation testing on but the template had no `mutate` script, so the job failed with `Command "mutate" is not defined.` on any run that mutated a file, and a pull request that changed plugin PHP would have failed. A plugin made from the template inherits the script and the annotation convention instead of finding the gap on its first PHP change.

**Rejected.** Turning the job off with `mutate: false`, which removes mutation testing from the one repository every plugin starts from. Naming each Unit test file in the script: a run over `includes` already maps each mutant to the tests that cover it.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/73

## 2026-12-03 The template's `ci.yml` reads `RUN_REMOTE_CI` (#80)

**Decision.** In a private repository, `checks`, `legs`, `integration` and `spell` run only while the organization variable `RUN_REMOTE_CI` is `true`; otherwise they are skipped and `CI` succeeds after printing that no chain ran. A public repository, which does not receive the variable, runs them on every pull request. The condition is `!github.event.repository.private || vars.RUN_REMOTE_CI == 'true'`. A private repository does not require `CI` while the variable is off. This changes the switch the entry of 2026-10-30 (#1) records for a private plugin: the workflow stays, where the wiki page had said to delete it. It also adds the one exception to the rule in the entry of 2026-11-02 (#9) that `CI` fails unless every needed job succeeded.

**Why.** A private repository made from the template ran the whole chain on every push and pull request although the organization variable was off. The project owner chose to have the template read the variable (`UAMS-Web/uams-claude-skills#1016`).

**Rejected.** Testing `vars.RUN_REMOTE_CI == 'true'` alone, which skips the chain in a public repository, where the variable is absent. Testing `!= 'false'` as the pull-request-body workflow does, which runs the chain in a private repository the variable was never shared with. Deleting or disabling `ci.yml` by hand in each private repository.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/80

## 2026-12-06 Two `arch()` rules over `includes/` (#90)

**Decision.** `tests/Unit/ArchTest.php` adds two Pest architecture rules over the shipped code: no `die`, `eval`, `var_dump`, `print_r`, `dd` or `dump` call, and `declare(strict_types=1)` in every class file under `UAMSWeb\PluginTemplate`. `composer.json` maps that namespace to `includes/` under `autoload-dev`, which the rules need. No rule on WordPress-free namespaces or on `final` classes is adopted.

**Why.** Both rules pass today and each fails on a planted violation in `includes/Plugin.php` (a `var_dump(1)`, an `eval("1;")`, a removed `declare(strict_types=1);`). `exit` is not banned: `defined('ABSPATH') || exit;` is the standard WordPress guard in shipped files. Without the `autoload-dev` line the rules pass over no code, which a first run showed: a planted `var_dump` and a non-final class both left the suite green until `includes/` was mapped. Pest 5.3.7 and `pest-plugin-arch` 5.0.0 (`composer.lock`) support every expectation used.

**Rejected.** A rule keeping a namespace free of WordPress functions: every class here (`Plugin`, `Settings`) is WordPress glue by design, so there is nothing to protect. `toBeFinal`: both classes are already final, but a template author may reasonably want an extendable class. The chained form `arch('name')->expect(...)`: PHPStan reports `method.notFound` on it; the closure form with a statement body passes PHPStan and counts its assertions (a returned arrow function reported the test as risky).

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/90

## 2026-12-09 Every table column has a role, picked from its header and values and changeable in the block (#3)

**Decision.** The block reads every column of the chosen table and gives each one a role: program name, credential, college, department, filter, fact, yes/no option, description, program page link, search keywords or not used. A header the Excel template uses keeps its meaning. Any other column of only yes/no values is a yes/no option; any other column whose values are under 40 characters, hold no digit, number 12 or fewer and repeat is a filter; the rest are facts on the card. The block's `columns` attribute saves only the roles an editor changed, keyed by the normalized header, and the editor's Columns panel reads a table's columns from the REST route `uamswp-degrees-programs/v1/tables/{id}/columns`, open to users who can edit posts. The template's three yes/no format columns become one Format column of comma-separated values; tables from the first template keep working, their yes/no columns forming one filter group named by the `optionsLabel` attribute (Format by default).

**Why.** Colleges collect different program facts and name them differently. A fixed column list dropped every column it did not know without a warning, so a college whose sheet had Degree level, Subject Area, Format, Pace and Length showed only program names.

**Rejected.** A header naming convention such as `Filter: Pace`, which every author must learn and which drops a mistyped column without a warning. More accepted spellings for the fixed fields, which fixes one college's sheet at a time. Treating every unknown column as a filter, which makes free text such as program length into a long checkbox list.

**Companion.** https://github.com/UAMS-Web/uamswp-degrees-programs/issues/3

## 2026-12-09 Four more display styles, and a table that stacks by the block's width (#5)

**Decision.** The block adds a grouped list, a compact list, a sortable table and an A to Z index beside the cards, all built from shared partials in `templates/parts/` and the same filters, result count and details window. The grouped list groups by the college column unless the block's `groupBy` attribute names another column, and lists a program with several values under its first. The table stacks into labeled rows when the block is narrower than 48em, through a container query on its wrapper, and drops its header row while stacked.

**Why.** Program finders at other academic medical centers and universities use these layouts (OHSU, MUSC, VCU, UAB, Jefferson, Kentucky, Boston University), and the project owner chose all four. A theme's content column is often far narrower than the window: under Twenty Twenty-One the table was 853 pixels wide in a 610-pixel column, and a 900-pixel window scrolled sideways, so a breakpoint on the window would not have stacked it.

**Rejected.** A media query on the window's width, which fails in any narrow content column. Hiding the stacked header row visually but leaving it in the page, which leaves sort buttons that take focus while invisible. Listing a program under every value of the grouping column, which repeats it and makes the result count disagree with the rows shown.

**Companion.** https://github.com/UAMS-Web/uamswp-degrees-programs/issues/5

## 2026-12-09 The block is a UAMS module: always full width, a Heading 2, and the theme's backgrounds (#10)

**Decision.** The block renders as the UAMS 2020 theme's blocks do: a `section.uams-module.alignfull` with a `bg-*` class from the new `backgroundColor` attribute (Auto by default), the theme's `container-fluid > row > col-12` grid, and the theme's `module-title` H2. It adds **Hide heading**, a **Description** of up to 518 characters, a **Link to more** footer, and anchor support, and drops the alignment and heading-level controls. A block saved with another heading level keeps it, and the editor offers to switch it. On a vivid background the filters and programs sit on a white panel, whose links and buttons are reset against the theme's white-on-color rules. With the UAMS 2020 theme active (`uams_register_blocks()` exists, as it has since 2019, or the `uamswp_degrees_programs_theme_buttons` filter says so), buttons take the theme's `btn` classes; form controls keep the block's own styles. A filter at priority 120 adds the block to the Marketing Landing Page template's allowlist, which the theme sets at 110; `uamswp_degrees_programs_allowed_templates` names other templates. Theme versions before October 2026 (uamshealth.test runs 1.6.0) set that list on the deprecated `allowed_block_types` filter, which WordPress applies last, so the block also hooks that filter at 120, but only when something already uses it, which adds no deprecation notice of its own.

**Why.** The theme's padding, its spacing between modules, the Auto alternation and white text on vivid colors are all keyed to those classes, and the KB's [block hierarchy](https://communications.uams.edu/web/kb/block-hierarchy/) and [backgrounds](https://communications.uams.edu/web/kb/backgrounds-of-uams-blocks/) articles assume them. A white panel on a vivid band keeps every contrast value that was checked on white, instead of a second color scheme for each of five styles on seven colors. The theme's `.form-control` border is #A9A7A8, 2.4:1 on white, below WCAG 1.4.11's 3:1. A first build checked for `uamswp_section_allowed_blocks()`, which the theme added on Oct. 7, 2026, and missed uamshealth.test, which runs version 1.6.0.

**Rejected.** Keeping a narrow, non-module mode for a 630-pixel content column: the project owner chose full width only. Restyling the filters and programs directly on each vivid color: seven more color schemes to check. The theme's `aria-label` on the link to more, which replaces the button text the KB says the description must not repeat, so the accessible name would not contain the visible label (WCAG 2.5.3); the block uses `aria-describedby`. A background image and the GeoTargetingWP region filter, which the theme's other blocks have and which do not suit a block of filters and small text, or programs that are not regional.

**Companion.** https://github.com/UAMS-Web/uamswp-degrees-programs/issues/10

## 2026-12-09 On a vivid background, the panels take the band's color by default, with a shade and a white panel as options (#10)

**Decision.** A `panelStyle` attribute sets how the filters and programs sit on a vivid background: `band` (default) gives them the band's own color with white text, `shade` a darker shade (the band mixed with 28% black, table headers 45%) with gray secondary text on the shade only, and `white` the white panel the first build used. An `outlines` attribute (on by default) can remove the outlines around the filter panel, cards and rows; accent bars, table row lines and button outlines stay. The styles recolor the block through its own custom properties, set on `uamswp-dp--panels-band` and `uamswp-dp--panels-shade`, which only a vivid background gets; the details window resets them, since it opens over the page. With the theme's buttons, Reset filters is `btn-outline-white` on those styles.

**Why.** The project owner preferred the block to take on the background, as the theme's own blocks do, and asked for all three treatments and the outline switch as settings after reviewing a mockup. White on the seven colors is at least 4.58:1 (Teal), so anything on the band itself is white, and gray text is kept to the shade, where it passes.

**Rejected.** Gray secondary text directly on the band: 3.8:1 on Teal and Orange. A single fixed treatment: the owner wanted the choice per block.

**Companion.** https://github.com/UAMS-Web/uamswp-degrees-programs/issues/10

## 2026-12-10 Three backgrounds, three display styles, and outlines always on (#21)

**Decision.** The block offers White, Gray and Auto as backgrounds (Auto stays the default), and cards, compact list and sortable table as display styles (cards stays the default). The theme's seven vivid colors, the `panelStyle` attribute and its Band color, Darker shade and White panel treatments, the `outlines` attribute, the grouped list with its `groupBy` attribute, and the A to Z index are removed, with their templates, CSS and editor controls. Outlines always render. A block saved with a removed background renders on Auto, one saved with a removed style renders as cards, and saved `panelStyle`, `outlines` and `groupBy` values are ignored; the editor shows the fallback in each picker. This supersedes the vivid backgrounds in the #10 entry, the #10 panel styles entry, and the grouped list and A to Z index in the #5 entry. The `uamswp_degrees_programs_styles` filter stays, and `view.js` still hides a `data-dp-section` with no match for a style added through it.

**Why.** The project owner chose to lock the settings down to the listed choices. With only light backgrounds, no panel treatment applies, so the owner chose to delete the panel code rather than keep Darker shade for vivid colors that can no longer be picked.

**Rejected.** Keeping the panel styles' code and CSS unused, so the vivid colors could return without a rebuild: the owner chose removal, and Darker shade is rebuilt if vivid colors come back. Keeping the removed values as hidden options for blocks already saved with them: the fallbacks render those blocks with an offered choice instead.

**Companion.** https://github.com/UAMS-Web/uamswp-degrees-programs/issues/21

## 2026-12-10 The block becomes Filtered List, for any table, in the block's own words (#29)

**Decision.** The plugin, block and repository are renamed from Degrees and Programs to Filtered List (`uamswp/filtered-list`, `uamswp-filtered-list`, `UAMSWeb\FilteredList`, the `uamswp_filtered_list_` hooks, the `uamswp-fl` CSS prefix and `data-fl-` attributes), and `Program` and `ProgramParser` become `Item` and `ItemParser`. Two block settings, `itemSingular` and `itemPlural`, name what one row is ("medication") and several are ("medications"); every count, label and message a visitor reads uses them, and the hidden fallback heading is the capitalized plural. With either one empty the block says "item" and "items". The column roles become Name, Subtitle, Group, Subgroup and Page link; the header spellings of the earlier templates keep their roles, and Title, Category, Subcategory and Page join them. The Options group's default name is Options. Every card takes the cardinal accent, filter choices sort alphabetically, and the Excel template's columns are named generally. The heading's default is empty, so a new block asks for one. No migration is written: the block was on no live page, only on test pages.

**Why.** The block reads any TablePress table, and the first test outside programs (the $4 medications list on uamshealth.test) showed program wording to a visitor looking at medications. The project owner chose the name and the "Search TheThing" wording, and decided that per-college colors should go, keeping the colors already in use.

**Rejected.** List Filter, which the owner weighed first. A migration for saved `uamswp/degrees-programs` blocks and the old option name: nothing live uses them. A fixed choice order for program levels: it only fits programs. Asking for one noun and adding an "s": plurals such as "faculty" or "classes" break.

**Companion.** https://github.com/UAMS-Web/uamswp-filtered-list/issues/29

## 2026-12-16 A missing required setting stops the page from being published (#56)

**Decision.** The editor locks saving while the block has no table, no column with the Name role, no heading, or a link to more without its button text or URL, and a notice lists what is missing. The lock stops publishing, updating a published page and the save shortcut; WordPress's **Save draft** button ignores it, so a draft can be kept. It does not apply while TablePress is inactive, in a block preview, inside a synced pattern, or when the table's columns could not be read.

**Why.** Only **Heading** was called required, and nothing enforced it. Without a table or a Name column, visitors see nothing where the list should be, which is easy to publish by mistake. The UAMSWP Flowchart and UAMSWP Infographic blocks lock the same way.

**Rejected.** Removing the word "Required" and keeping the warnings: the project owner chose the lock, because a missing list is easy to overlook. Blocking **Save draft** too, by overriding WordPress's own button: visitors never see a draft, and an editor can stop halfway.

**Companion.** https://github.com/UAMS-Web/uamswp-filtered-list/issues/56

## 2026-12-18 Multiple spreadsheet columns can share a display area

**Decision.** Name, Group and Subgroup remain unique. Editors can assign several subtitles, descriptions, links or keyword columns. Automatic suggestions still choose one of each so existing blocks keep their layout. Explicit assignments can repeat. A separate order of column keys changes presentation within each area after role resolution, leaving cell positions alone. Card fields and descriptions have an optional filter. Filter only adds no displayed field.

**Why.** Wide tables need short cards and labeled details without combining spreadsheet cells. A single description or link keeps its original appearance. Labels for multiple fields depend on the assigned columns, so a blank cell does not change the label of its neighbor.

**Rejected.** Automatically repeating every suggested role would move existing fields off cards. Sorting source cells would break the link between a field and its value.
