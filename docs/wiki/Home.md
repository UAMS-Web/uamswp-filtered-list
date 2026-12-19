UAMSWP Filtered List adds a **Filtered List** block to the editor. The block reads any TablePress table (degree programs, $4 medications, providers) and shows it as a searchable, filterable list in UAMS branding, in the editor's own words: "Search medications", "Showing 4 of 37 medications". Editors can keep cards short by placing extra fields and links in the details window that opens from the title.

This wiki holds the long-form documentation. The [README](https://github.com/UAMS-Web/uamswp-filtered-list#readme) keeps the overview, what is in the repository, and the development commands.

## Getting started

- [The Excel template](The-Excel-template.md): every column, what it accepts, and how TablePress reads the file.
- [Using the block](Using-the-block.md): import the spreadsheet, add the block, choose the table and style, and update the list later.

## Guides

- [Adding a display style](Adding-a-display-style.md): add a second look for the block, in this plugin or from a theme.
- [Adding a runtime folder](Adding-a-runtime-folder.md): put a new folder in the download and keep the keep-list check passing.
- [Cutting a release](Cutting-a-release.md): raise the version, publish a release, and get the upload ZIP.
- [Making a plugin private](Making-a-plugin-private.md): what the `RUN_REMOTE_CI` switch skips, and running the checks with the local runner.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per message or behavior, with its cause and fix.

## Reference

- [Accessibility](Accessibility.md): how the block meets WCAG 2.1 AA, and how it was checked.
- [Continuous integration](Continuous-integration.md): the jobs in `ci.yml`, the shared chain it calls, and the `CI` check.

## Project

- [Project](Project.md): where the plugin is developed, the decision log, and how to report a problem.
