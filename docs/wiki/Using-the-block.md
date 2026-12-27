The plugin needs TablePress. WordPress lists it as a required plugin and will not activate this one without it.

## Set it up

1. Fill in the [Excel template](The-Excel-template.md), or use your own spreadsheet with one row per item (a program, a medication, a provider) and a header row, and save it with that sheet selected.
2. In WordPress, go to **TablePress > Import a Table**. Choose the file, choose **Add to new table**, and import. TablePress names the table after the file; rename it to something clear, such as "College of Nursing programs" or "$4 medications", on the table's Edit screen.
3. Edit the page, add the **Filtered List** block, and choose the table and a display style in the placeholder: cards with filters, a compact list, or a sortable table.
4. In the block settings sidebar, open **Columns** to check what each column does (see below).
5. Under **Heading and filters**, say what one row is (**One item is a**: program) and what several are (**Several items are**: programs), set the **Heading** and an optional **Description**, and choose whether to **Show search and filters**.
6. Under **Width**, choose a **Content width** and, with search and filters on, a **Search and filter width**. Under **Background**, choose a **Background color**. Under **Link to more**, add a button under the list if the page needs one.

The page cannot be published or updated until the block has everything it needs: a table, a column with the **Name** role, a **Heading**, and, when **Include a link to more** is on, the button's text and URL. A notice at the top of the editor lists what is missing. **Save draft** still works, so an unfinished page can be kept as a draft.

## How the block fits with the UAMS blocks

On a site running the UAMS 2020 theme, the block is a UAMS block like the others: a full-width band with a centered Heading 2, and room for a description under the heading and a button at the bottom. It uses the theme's own classes, so the theme sets its spacing and background, and the gap between it and the blocks next to it. Its background always runs the full width of the page, so the block has no alignment setting; the **Content width** setting decides how wide the content inside it gets.

- **What the list holds:** **One item is a** and **Several items are** name a row in the singular and the plural, in lower case: program and programs, medication and medications. Visitors read the plural in the search label ("Search medications"), the count ("Showing 4 of 37 medications") and the empty message ("No medications match your search."), and the count uses the singular for one. The sortable table's first column is headed with the singular, capitalized: Program. With either box empty, the block says item and items.
- **Heading:** required, and always a Heading 2, as the [block hierarchy](https://communications.uams.edu/web/kb/block-hierarchy/) article asks of every UAMS block. Capitalize it as a composition title in AP style. Item names use Heading 3. **Hide heading** keeps the heading for screen readers and search engines but removes it from view; this is strongly discouraged, because the visible heading is where people scanning the page start. A block saved with no heading by 0.5.1 or earlier gets the plural, capitalized and hidden from view: "Medications", or "Items" when the plural is empty. It needs a heading before its page can be updated.
- **Description:** optional, shown under the heading. Up to 518 characters, with 317 or fewer recommended, as for the Link List block.
- **Content width:** **Wide (1020px)**, the default, or **Content (630px)**: the theme's wide and content widths, the same two a Group block offers. The heading, description, result count, list and button stop at that width, centered, while the background stays full width. Wide suits the cards and the sortable table; at Content the cards drop to one or two across and the sortable table usually scrolls sideways. On screens narrower than the chosen width, the content fills the screen. The widths come from the theme's `theme.json`, so the block follows the theme if they change; without one, the block uses 1020px and 630px.
- **Search and filter width:** **Content (630px)**, the default, or **Wide (1020px)**. The search box and filters stop at that width, centered, so a few filters do not stretch across a Wide list of cards. The setting shows only while **Show search and filters** is on. The panel is never wider than the **Content width**: with the block at Content, the panel is Content whichever you choose.
- **Background color:** **White**, **Gray** or **Auto**, from the theme's colors. **Auto**, the default, alternates white and gray with the UAMS blocks next to it; see [Backgrounds of UAMS blocks](https://communications.uams.edu/web/kb/backgrounds-of-uams-blocks/). The theme's vivid colors are not offered; a block saved with one shows on Auto.
- **Link to more:** a button under the list, such as a link to a full catalog, with an optional sentence above it. The button text is two to four words that say what to do. The link description tells screen reader users where the link goes, in addition to the button text; make it unique on the page.
- **HTML anchor:** under **Advanced**, gives the block an ID, so a link elsewhere can jump to it (`#programs`).
- **Marketing Landing Page template:** the block is allowed there, alongside the theme's own blocks.

Without the UAMS 2020 theme, the background colors do nothing, and the block keeps its own heading and button styles.

A block added before these settings keeps its heading level until it is edited. When its heading is not a Heading 2, the settings show a notice with a button to switch it.

## Columns

Open **Columns** in the block settings. Each visible column starts with a suggested role. Choose **Name** for the title, even if the spreadsheet calls that field Tool.

For a wide spreadsheet, use **Find columns** to narrow the list. Check several headings or choose **Select all shown**, pick a role under **Selected columns**, and choose **Apply to selected**. Changing the search clears the selection. Include the Name column only when it should change roles too.

**Up** and **Down** move a field within the display order. **Restore sheet order** removes the custom order without changing roles. The title stays first, followed by the group and subgroup, card fields, descriptions and links. Each area uses the chosen order. Moving fields leaves the spreadsheet and other blocks alone.

For **Show on card** and **Description**, use **Also filter by this column** to control filtering separately. Bulk choices set both options at once. **Filter only** offers a choice without displaying a field. Filter values can be searched. Descriptions without a filter are outside the search text.

### Example for a tool directory

1. Set Tool to **Name** and Vendor / Company to **Subgroup**. This puts the vendor under the title and preserves punctuation.
2. Set Category and Status to **Show on card** and check **Also filter by this column** for each.
3. Select Risk Category, Intended Use, Conditions / Owner, Validation Evidence / Notes and Monitoring / Post-Deploy. Apply **Description** to all five.
4. Preview the page and select a title. The details window repeats the card information and adds the five labeled fields. Empty fields are skipped. No combined column or second spreadsheet is needed.

### Available roles

| Role | What it does |
| --- | --- |
| Name | The card title. One column needs this role. |
| Subtitle, after the name | Shown in parentheses after the name: Nursing (BSN), Aspirin (81 mg). |
| Group (dropdown filter) | Shown under the name and offered as a dropdown filter: a college, a drug class, a clinic. |
| Subgroup, after the group | Shown after the group: a department. |
| Show on card | A labeled value, with an optional filter. |
| Filter only | A filter with no field on the card, in the details or in the table. |
| Yes/no option in the shared group | Each yes/no column is one choice in a shared filter group. **Yes/no options group name** names the group (Options if blank). |
| Description | A field in the details window, with an optional filter. Multiple fields use their column headings as labels. |
| Page link | A button in the details window. Multiple links use their column headings as labels. |
| Search keywords, not shown | Words the search box finds; never shown. |
| Do not use | The column is ignored. |

The roles the block picks:

- A header from the template keeps its meaning: Name is the name, Group is the group, Level and Format are filters, Location is shown on the card, and so on. The 0.3 template's headers and common spellings keep theirs too: Program Name and Title are the name, Credential is the subtitle, College and Category are the group, Department is the subgroup.
- A column with only yes and no values (Yes, Y, X, True, 1, No, N, False, 0, or blank) is a yes/no option.
- Any other column is a filter when its values are short (under 40 characters), hold no digits, number 12 or fewer, and repeat across rows. Otherwise it is shown on the card. So Pace (Full-time, Part-time) is a filter, and Length of the program (2 years, 18 months) is shown on the card.

A cell can hold several values separated by commas or semicolons, such as Online, Hybrid; each one is a separate filter choice. The commas inside a number, such as $12,500, do not separate values. Within one filter group, checking more boxes shows more items; choosing in another group narrows the list. A filter with more than eight choices is a dropdown instead of checkboxes. A filter with only one choice in the table is left out. Choices are listed alphabetically. Spellings that differ only in capital letters, such as Online and online, are one choice, shown in the spelling used most.

Only **Name**, **Group** and **Subgroup** are limited to one column each. A second column whose header suggests one of them, such as a second College column, is shown on the card. Subtitles appear together in parentheses. Search keywords from several columns are combined. For two headers that suggest the same subtitle, description, page link or keywords role, the block still picks one automatically. Assign the role to the other column to use both.

Cards and compact lists have a details window. The sortable table omits descriptions. With one page link the name links to the page. With several, labeled links appear under the name. Use **Do not use** or hide a column in TablePress for data that should stay off the page. A detail, filter or search term is still available to visitors.

A column hidden in TablePress is left out of the block and of this list.

Saved choices follow the column headers. A new column gets a suggested role and appears at the end of a custom order. Review the choices after adding or renaming a column. Use distinct headings to keep fields easy to identify.

## Update the list

The block reads the table every time the page loads, so a change to the table shows on the page without editing the page.

- **Small changes:** edit the cells in TablePress.
- **Many changes:** update the spreadsheet, then import it with **Replace existing table** and choose the same table. The table ID stays the same, so the block keeps working.
- **Take an item down:** hide its row in TablePress.
- **Take a column down:** hide it in TablePress, or give it the **Do not use** role.

## What visitors see

- A search box, which ignores capital letters, accents and apostrophes (jose finds José, and masters finds Master's), a dropdown for the group column, a group of checkboxes (or a dropdown) for each filter column, and a Reset filters button. Filters that would have only one choice are left out, and with no filters at all the Reset filters button is left out too; the message for no matches then offers Clear search.
- A count of the items shown, in the block's own words ("Showing 4 of 37 medications"), which screen readers announce as it changes.
- The items in alphabetical order, in the chosen style. In cards and compact lists, selecting a title opens the details and any page links. In the sortable table, a single link appears on the title and multiple links appear below it. Select a column header to sort by that column.

Without JavaScript, the filters are hidden and each card shows its details and links directly.

## What editors see that visitors do not

If the block cannot show the list, for example because TablePress is inactive, no table is chosen, or no column has the Name role, people who can edit the page see a yellow notice saying why. Visitors see nothing.
