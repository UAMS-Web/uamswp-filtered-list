<?php

/**
 * Turns a TablePress table's cells into columns with roles, and Item objects.
 *
 * Pure PHP with no WordPress calls, so the Unit suite covers it whole. The
 * first row is the header. Every column gets a role: the role an editor chose
 * for it in the block settings, or a default worked out from its header text
 * and its values. So a table laid out like the Excel template works with no
 * setup, and a table laid out any other way still shows all of its columns.
 *
 * TablePress turns bold, color and hyperlinks in an imported spreadsheet into
 * HTML, so headers and values are read with their tags stripped, and a
 * hyperlinked URL cell gives up its href. A `<` that starts no tag is text.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final class ItemParser
{
    /**
     * Header spellings with a fixed default role, already normalized (lowercase letters and digits only).
     *
     * They are the Excel template's columns and the spellings people commonly use for them.
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return array<string, list<string>>
     */
    public static function headers(): array
    {
        return [
            Column::NAME => ['name', 'title', 'programname', 'program'],
            Column::SUBTITLE => ['subtitle', 'credential', 'degree', 'degreetype', 'abbreviation'],
            Column::GROUP => ['group', 'category', 'college', 'school'],
            Column::SUBGROUP => ['subgroup', 'subcategory', 'department', 'dept'],
            Column::FILTER => ['programlevel', 'level', 'levels', 'programtype', 'type', 'format'],
            Column::FACT => ['location', 'locations', 'campuslocation'],
            Column::OPTION => ['oncampus', 'online', 'hybrid', 'inperson'],
            Column::DESCRIPTION => ['description', 'summary'],
            Column::URL => ['pageurl', 'page', 'url', 'link', 'programpageurl', 'programpage', 'programurl'],
            Column::KEYWORDS => ['searchkeywords', 'keywords', 'tags'],
        ];
    }

    /**
     * A column whose values are this long or longer is shown on the card, not offered as a filter.
     *
     * A method rather than a constant so that the limit is code a test can cover.
     */
    public static function filter_max_length(): int
    {
        return 40;
    }

    /**
     * A column with more distinct values than this is shown on the card, not offered as a filter.
     *
     * A method rather than a constant so that the limit is code a test can cover.
     */
    public static function filter_max_choices(): int
    {
        return 12;
    }

    /**
     * Cell values, lowercased, that mean "yes" in a yes/no column.
     *
     * @return list<string>
     */
    public static function yes_values(): array
    {
        return ['yes', 'y', 'x', 'true', '1'];
    }

    /**
     * Cell values, lowercased, that mean "no" in a yes/no column.
     *
     * @return list<string>
     */
    public static function no_values(): array
    {
        return ['no', 'n', 'false', '0'];
    }

    /**
     * Read the columns and items out of a table.
     *
     * @param  array<int, array<int, mixed>>  $data  The table's cells, row by row, header first.
     * @param  array<int, int|string>  $row_visibility  TablePress' row visibility, 1 shown and 0 hidden, same order as $data.
     * @param  array<array-key, mixed>  $roles  Roles an editor chose, keyed by column key. Unknown keys and roles are ignored.
     * @param  array<int, int|string>  $column_visibility  TablePress' column visibility, 1 shown and 0 hidden, in column order. A hidden column is not read at all.
     * @param  array<array-key, mixed>  $order  Column keys in display order.
     * @return array{items: list<Item>, columns: list<Column>, missing: list<string>} The items in alphabetical order, every visible column with its role, and the required roles no column holds.
     */
    public static function parse(
        array $data,
        array $row_visibility = [],
        array $roles = [],
        array $column_visibility = [],
        array $order = [],
    ): array {
        $rows = array_values($data);

        if ($rows === []) {
            return ['items' => [], 'columns' => [], 'missing' => [Column::NAME]];
        }

        $visibility = array_values($row_visibility);
        $body = [];

        foreach (array_slice($rows, 1, null, true) as $index => $row) {
            if (! self::is_hidden($visibility, $index)) {
                $body[] = array_values($row);
            }
        }

        $columns = self::columns(array_values($rows[0]), $body, $roles, array_values($column_visibility));
        // Resolve competing roles in source order before applying display order.
        $columns = self::ordered($columns, $order);
        $by_role = [];

        // Each role in Column::single_roles(), the only roles read through this map, is held by one column at most.
        foreach ($columns as $column) {
            $by_role[$column->role] = $column;
        }

        if (! isset($by_role[Column::NAME])) {
            return ['items' => [], 'columns' => $columns, 'missing' => [Column::NAME]];
        }

        $items = [];

        foreach ($body as $row) {
            $cell = static fn (string $role): string => isset($by_role[$role]) ? self::to_string($row[$by_role[$role]->index] ?? '') : '';
            $name = self::plain($cell(Column::NAME));

            if ($name === '') {
                continue;
            }

            $values = [];
            $options = [];
            $subtitles = [];
            $keywords = [];
            $details = [];
            $links = [];

            foreach ($columns as $column) {
                $raw = self::to_string($row[$column->index] ?? '');
                $text = self::plain($raw);
                $role = $column->role;

                // A hyperlink can have an address even when its text is empty.
                if ($role === Column::URL) {
                    $url = self::url($raw);
                    if ($url !== '') {
                        $links[] = ['label' => $column->label, 'url' => $url];
                    }
                }

                // Keep existing rich descriptions, including images without text.
                if (in_array($role, [Column::DESCRIPTION, Column::DETAIL_FILTER], true) && trim($raw) !== '') {
                    $details[] = ['label' => $column->label, 'value' => trim($raw)];
                }

                if ($text === '') {
                    continue;
                }

                // Filter choices use the same list syntax wherever a field appears.
                if (in_array($role, [Column::FILTER, Column::FILTER_ONLY, Column::DETAIL_FILTER, Column::FACT], true)) {
                    $values[$column->key] = self::split($text);
                } elseif ($role === Column::OPTION && self::is_yes($text)) {
                    $options[] = $column->label;
                } elseif ($role === Column::SUBTITLE) {
                    $subtitles[] = $text;
                } elseif ($role === Column::KEYWORDS) {
                    $keywords[] = $text;
                }
            }

            $items[] = new Item(
                name: $name,
                subtitle: implode(', ', $subtitles),
                group: self::plain($cell(Column::GROUP)),
                subgroup: self::plain($cell(Column::SUBGROUP)),
                values: $values,
                options: $options,
                // Keep the original scalar properties available to custom styles.
                description: $details[0]['value'] ?? '',
                url: $links[0]['url'] ?? '',
                keywords: implode(' ', $keywords),
                details: $details,
                links: $links,
            );
        }

        usort($items, static fn (Item $a, Item $b): int => strnatcasecmp($a->display_name(), $b->display_name()));

        return ['items' => $items, 'columns' => $columns, 'missing' => []];
    }

    /**
     * Ignore unknown or duplicate keys. Append new columns in sheet order.
     *
     * @param  list<Column>  $columns
     * @param  array<array-key, mixed>  $order
     * @return list<Column>
     */
    private static function ordered(array $columns, array $order): array
    {
        $by_key = array_column($columns, null, 'key');
        $ordered = [];
        foreach ($order as $key) {
            if (is_string($key) && isset($by_key[$key])) {
                $ordered[$key] = $by_key[$key];
            }
        }

        return array_values($ordered + $by_key);
    }

    /**
     * Normalize a header cell for matching: tags and entities gone, lowercase letters and digits only.
     */
    public static function normalize_header(string $header): string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', mb_strtolower(self::plain($header)));

        // preg_replace() returns null only on a PCRE error, which this fixed pattern on plain text cannot raise.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return $normalized ?? '';
    }

    /**
     * The role a column gets when no editor has chosen one.
     *
     * A header the template uses keeps its meaning. Otherwise the values decide:
     * a column of only yes/no values is a yes/no option; a column whose values are
     * short, hold no digits and repeat (some value appears twice) is a filter; anything else
     * is shown on the card.
     *
     * @param  list<string>  $cells  The column's plain-text cells, one per visible row.
     */
    public static function default_role(string $key, array $cells): string
    {
        foreach (self::headers() as $role => $spellings) {
            if (in_array($key, $spellings, true)) {
                return $role;
            }
        }

        $filled = array_filter($cells, static fn (string $cell): bool => $cell !== '');

        if ($filled === []) {
            return Column::FACT;
        }

        $yes_no = array_merge(self::yes_values(), self::no_values());

        if (array_diff(array_map(mb_strtolower(...), $filled), $yes_no) === []) {
            return Column::OPTION;
        }

        $values = array_merge(...array_map(self::split(...), $filled));
        $distinct = array_unique($values);

        foreach ($distinct as $value) {
            if (mb_strlen($value) >= self::filter_max_length() || preg_match('/\d/', $value) === 1) {
                return Column::FACT;
            }
        }

        return count($distinct) <= self::filter_max_choices() && count($distinct) < count($values) ? Column::FILTER : Column::FACT;
    }

    /**
     * Every visible column with its key, label and role.
     *
     * Keys are unique: a repeated header gets "-2", "-3" after the first. A header
     * with no letter or digit gets the key "column-N", and a blank one the label
     * "Column N" as well. Hidden columns count toward both, so hiding one never
     * moves a saved role to another column. A repeated header that names a role only
     * one column may hold suggests that role, so the second is shown as a fact.
     *
     * A role only one column may hold goes to the first column an editor gave it,
     * else to the first column whose header or values suggest it. Any other column
     * with that role is shown as a fact.
     *
     * @param  list<mixed>  $header
     * @param  list<list<mixed>>  $body
     * @param  array<array-key, mixed>  $roles
     * @param  list<int|string>  $visibility
     * @return list<Column>
     */
    private static function columns(array $header, array $body, array $roles, array $visibility): array
    {
        $found = [];
        $seen_keys = [];
        $holders = [];

        foreach ($header as $index => $text) {
            $label = self::plain(self::to_string($text));
            $base = self::normalize_header($label);

            // A header with no ASCII letter or digit gets a positional key, and keeps its text as the label
            if ($base === '') {
                $base = 'column-'.($index + 1);
            }

            // Only a blank header is labeled by position
            if ($label === '') {
                $label = 'Column '.($index + 1);
            }

            $seen_keys[$base] = ($seen_keys[$base] ?? 0) + 1;
            $key = $seen_keys[$base] === 1 ? $base : $base.'-'.$seen_keys[$base];

            if (self::is_hidden($visibility, $index)) {
                continue;
            }

            $chosen = $roles[$key] ?? null;
            $chosen = is_string($chosen) && in_array($chosen, Column::roles(), true) ? $chosen : null;
            // A repeated header naming a single role suggests that role again, so the second is shown as a fact; any other is judged as before
            $lookup = in_array(self::default_role($base, []), Column::single_roles(), true) ? $base : $key;
            $suggested = self::default_role($lookup, array_map(static fn (array $row): string => self::plain(self::to_string($row[$index] ?? '')), $body));

            // An editor's choice claims its role now, before any suggested role can.
            if ($chosen !== null) {
                $holders[$chosen] ??= $index;
            }

            $found[] = ['key' => $key, 'label' => $label, 'index' => $index, 'role' => $chosen ?? $suggested, 'suggested' => $suggested, 'explicit' => $chosen !== null];
        }

        $columns = [];

        foreach ($found as $column) {
            $holders[$column['role']] ??= $column['index'];
            // A second automatic match stays on the card as in older blocks.
            $exclusive = in_array($column['role'], Column::single_roles(), true)
                || (! $column['explicit'] && in_array($column['role'], Column::repeatable_roles(), true));
            $demoted = $exclusive && $holders[$column['role']] !== $column['index'];

            $columns[] = new Column($column['key'], $column['label'], $column['index'], $demoted ? Column::FACT : $column['role'], $column['suggested']);
        }

        return $columns;
    }

    /**
     * Whether TablePress hides the row or column at a position. One it says nothing about is shown.
     *
     * @param  list<int|string>  $visibility
     */
    private static function is_hidden(array $visibility, int $index): bool
    {
        return isset($visibility[$index]) && (int) $visibility[$index] === 0;
    }

    /**
     * Whether a yes/no cell says yes.
     */
    private static function is_yes(string $text): bool
    {
        return in_array(mb_strtolower($text), self::yes_values(), true);
    }

    /**
     * Plain text: tags and comments stripped, entities decoded, whitespace collapsed.
     *
     * Only a real tag is stripped (a `<` and a letter or `/`, up to a `>`, including a
     * namespaced tag such as Word's `<o:p>`), so text an
     * editor typed such as "Ages <18" survives, which `strip_tags()` would cut off.
     * The result is text, not markup: every template escapes it where it is printed.
     */
    private static function plain(string $value): string
    {
        // preg_replace() returns null only on a pattern error, and this pattern is fixed, so the cast is for the type alone.
        // @pest-mutate-ignore: RemoveStringCast
        $stripped = (string) preg_replace('/<!--.*?-->|<\/?[a-z][a-z0-9:-]*(?:\s[^<>]*)?\/?>/is', '', $value);
        $text = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // preg_replace() returns null only on a PCRE error: here, invalid UTF-8, which a TablePress table cannot hold.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * Split a plain-text list cell on commas or semicolons, dropping empty and repeated items.
     *
     * The cell is already plain(): trimmed, with line breaks folded to spaces, so the
     * separator pattern's own whitespace is all the trimming the items need.
     *
     * The commas inside a number such as 1,250,000 are part of it. The pattern's first
     * half matches such a number and skips it, so its commas are never separators.
     *
     * @return list<string>
     */
    private static function split(string $value): array
    {
        $parts = preg_split('/(?<!\d)\d{1,3}(?:,\d{3})+(?!\d)(*SKIP)(*FAIL)|\s*[,;]\s*/', $value) ?: [];

        return array_values(array_unique(array_filter($parts, static fn (string $part): bool => $part !== '')));
    }

    /**
     * The address in a URL cell: the href of a link TablePress made from an Excel hyperlink, or the cell's text.
     * Only http(s) and site-relative addresses are kept.
     */
    private static function url(string $value): string
    {
        // An href attribute, quoted or not, and never the tail of another attribute such as data-href
        if (preg_match('/<a\s(?:[^>]*?\s)?href\s*=\s*(?:(["\'])(.*?)\1|([^\s"\'>]+))/is', $value, $match) === 1) {
            $value = $match[3] ?? $match[2];
        }

        $url = self::plain($value);

        return preg_match('#^(https?://|/(?!/))#i', $url) === 1 ? $url : '';
    }

    /**
     * A cell as a string. TablePress stores strings, but a filter could hand over a number.
     */
    private static function to_string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

// The normalized header spellings: column names from the Excel template with case, spaces and punctuation removed.
// cspell:ignore programname degreetype programlevel programtype oncampus inperson campuslocation programpageurl programpage programurl searchkeywords pageurl subcategory
