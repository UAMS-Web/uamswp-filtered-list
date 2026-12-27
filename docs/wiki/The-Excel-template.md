The Excel file `UAMS Filtered List Template.xlsx` is a starting point for the block. One row on its **List** sheet is one item: a program, a medication, a provider. Import the file into TablePress, and the block reads that table. The sample rows are degree programs; any spreadsheet with a header row works too.

## The sheets

- **List**: the data. Row 1 is the header; items start on row 2. This is the only sheet TablePress imports.
- **Lists**: the choices behind the Level, Group and Format dropdowns. Add a group here and the dropdown offers it.
- **Instructions**: a short version of this page for the people filling in the sheet.

## The columns

The block reads each column by its header text, not its position, so columns can be reordered, renamed or deleted. Header matching ignores case, spaces and punctuation, so `Page URL`, `page url` and `PAGE-URL` all work. The columns below get their roles from their headers; any other column you add also shows, as described under [Columns](Using-the-block.md#columns), and **Columns** in the block settings changes what any column does.

| Column | Required | What it takes | Where it shows |
| --- | --- | --- | --- |
| Name | Yes | The item's name, without a subtitle: `Nursing`, `Aspirin`. | Card title and details window title. A row without one is skipped. |
| Subtitle | No | A short addition: `BSN`, `PharmD`, `81 mg`. | In parentheses after the name: `Nursing (BSN)`. |
| Level | No | For programs, `Undergraduate`, `Graduate`, `Professional` or `Certificate`. Several are separated by commas. | The card's Level, and its filter. |
| Group | No | One group, such as a college, a drug class or a clinic. | Under the card title, and the dropdown filter. |
| Subgroup | No | Free text, such as a department. | After the group, in gray. |
| Format | No | `On Campus`, `Online`, `Hybrid`, or other words such as `In-person`. Several are separated by commas. | The card's Format, with an icon for On Campus, In-person, Online and Hybrid, and the Format filter. |
| Location | No | Campuses or cities, separated by commas. | The card's Location. Also searchable. |
| Description | No | Sentences. A line break inside the cell (Alt+Enter, or Option+Command+Enter on a Mac) starts a new paragraph. | The details window. |
| Page URL | No | The full `https://` address, or a site-relative path such as `/academics/nursing/`. Other addresses are dropped. | The "Visit the page for ..." button in the details window. |
| Search Keywords | No | Extra words people may search for, separated by commas. | Nowhere. They only make the search box find the item. |

Tables built from the earlier template keep working: Program Name, Credential, Program Level, College, Department and Program Page URL keep their roles. Tables from the first version, with three yes/no columns named On Campus, Online and Hybrid, show them as choices in one filter group, named Options unless **Yes/no options group name** in the block settings says otherwise.

## How TablePress reads the file

- **Only the sheet that was open when the file was saved is imported.** Save with the List sheet selected.
- **Formatting becomes HTML.** Bold, italics, underline and font colors turn into tags in the cell. The block strips tags from every field except Description, so keep cells plain. A less-than sign that starts no tag, as in `Ages <18`, stays in the text. The header row is plain for the same reason.
- **Typed URLs are fine.** Excel turns a typed address into a link, and TablePress imports it as an `<a>` tag. The block takes the address out of the link, whether or not the address is in quotes.
- **Hidden rows stay hidden.** Hiding a row in TablePress removes that item from the block without deleting it.
- **Hidden columns stay hidden.** Hiding a column in TablePress keeps it out of the block: visitors cannot see or search it, and it is not listed under **Columns**.

## The sample rows

The six rows in the file show the expected format. Their descriptions are placeholders and their details are not verified. Replace them before the table goes on a live page.
