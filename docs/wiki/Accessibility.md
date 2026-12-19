The block is built to meet WCAG 2.1 AA in its own markup and styles. A page can still fail through the theme or the table's content (a vague description, a missing page link), so the content matters as much as the code.

## How it meets the criteria

| Area | What the block does |
| --- | --- |
| Structure (1.3.1) | The block is a `<section>` labeled by its heading, which is a Heading 2, as for every UAMS block; a hidden heading still labels it. The list is a `<ul>` labeled by the heading. Each card or row has a real heading one level below the block heading. Card facts are a `<dl>`. The table is a `<table>` with column headers and a row header per item, and keeps explicit table roles when it stacks on narrow screens. Checkbox groups are `<fieldset>` with a `<legend>`, and every control has a visible `<label>`. |
| Not by color or icon alone (1.4.1) | Delivery formats show an icon and their name. The accent bar is decorative and the same on every card. |
| Contrast (1.4.3, 1.4.11) | The backgrounds are white and the theme's gray, #FAF8F9. Text: Cardinal #9D2235 is 7.7:1 on white and 7.3:1 on the gray, #212121 is 16.1:1 and 15.2:1, gray #5D5B5C is 6.7:1 and 6.4:1. Form control borders are #5D5B5C. The focus ring is #1A365C, 12.2:1 and 11.5:1. The block keeps its own form controls rather than the theme's, whose #A9A7A8 border is 2.4:1 on white. |
| Reflow and spacing (1.4.10, 1.4.12) | The grid drops to one column, with no horizontal scrolling at 320 CSS pixels. The table stacks when the block is narrower than 48em, whatever the window's width, each cell labeled by its column. Nothing clips when WCAG text spacing is applied. |
| Keyboard (2.1.1, 2.1.2, 2.4.3) | Each card's or row's name is a `<button>`. Each table column header is a `<button>` that sorts the table, and `aria-sort` on its header cell reports the order; the stacked table has no header row, so no hidden button takes focus. The details window is a native `<dialog>` opened with `showModal()`: focus moves to its title, Tab stays inside it, Escape closes it, and focus returns to the card that opened it. |
| Focus visible (2.4.7) | A 3px navy outline on the button and its card. |
| Link purpose (2.4.4), label in name (2.5.3) | With one Page link column, the details window names the item in the link text, such as "Visit the page for Nursing (BSN)". With several, each link uses its column heading. Choose headings that describe the destination. The link to more keeps its button text as its accessible name, and its link description is attached with `aria-describedby`, so speech input users can say the words they see. |
| Status messages (4.1.3) | The result count is a `role="status"` region, updated half a second after the visitor stops typing, so a screen reader is not flooded. Filtering never moves focus. |
| Motion | Nothing animates except a hover shadow, which `prefers-reduced-motion` turns off. |
| Without JavaScript | Every description and link is on its card, and the filter form stays hidden rather than showing controls that do nothing. |

It also supports Windows High Contrast (forced colors) and prints with every description shown.

## How it was checked

Against WordPress 7.2 with TablePress 3.5.1, a table imported from the Excel template, under Twenty Twenty-One (classic) and Twenty Twenty-Five (block) themes, in Chrome with Playwright:

- axe-core 4 with the WCAG 2.0, 2.1 and 2.2 A and AA rules plus best practices, on the block at rest, with the details window open, and with the script blocked: no violations.
- Scripted keyboard checks: search, filters, the empty state, opening and closing the window, the focus trap and focus return.
- Reflow at 320 pixels and the WCAG text-spacing override.

Against the UAMS 2020 theme's stylesheet (1.10.3), with the block between two theme Section blocks in the theme's default page markup: axe-core with the WCAG 2.0 and 2.1 A and AA rules on every style on every background, at rest and with the details window open, with no violations. A planted low-contrast line was reported, so the check can fail. The Auto background came out gray between two white theme blocks. That check ran when the block also offered a grouped list, an A to Z index and the theme's vivid colors; the three styles and three backgrounds it keeps were among those checked.

Automated tools find only part of what WCAG asks. Before the block goes live, test it by hand with NVDA or JAWS and VoiceOver, and at 200 percent and 400 percent browser zoom, on the UAMS theme.
