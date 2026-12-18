<?php

/**
 * One column of a TablePress table, with the role it plays in the block.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final readonly class Column
{
    /** The item's name. A table needs one column with this role. */
    public const NAME = 'name';

    /** A short subtitle, shown after the name: "Nursing (BSN)". */
    public const SUBTITLE = 'subtitle';

    /** The group: shown under the name and offered as a dropdown filter. */
    public const GROUP = 'group';

    /** The subgroup, shown after the group. */
    public const SUBGROUP = 'subgroup';

    /** A filter group built from the column's values, which the card also shows. */
    public const FILTER = 'filter';

    /** Filter choices without a visible field. */
    public const FILTER_ONLY = 'filter-only';

    /** A labeled detail that also provides filter choices. */
    public const DETAIL_FILTER = 'detail-filter';

    /** A fact the card shows, with no filter. */
    public const FACT = 'fact';

    /** A yes/no column: each one is an option in a single shared filter group. */
    public const OPTION = 'option';

    /** The description in the details window. */
    public const DESCRIPTION = 'description';

    /** The address of the item's page. */
    public const URL = 'url';

    /** Extra words the search box matches; never shown. */
    public const KEYWORDS = 'keywords';

    /** Not read. */
    public const HIDDEN = 'hidden';

    /**
     * @param  string  $key  The normalized header, unique within the table: the key a role override is saved under.
     * @param  string  $label  The header as plain text, used as the filter legend and the fact's term.
     * @param  int  $index  The column's position in the table.
     * @param  string  $role  One of roles().
     * @param  string  $suggested  The role the header and values suggest, before an editor's choice or another column's claim on it.
     */
    public function __construct(
        public string $key,
        public string $label,
        public int $index,
        public string $role,
        public string $suggested = '',
    ) {}

    /**
     * Every role, in the order the editor lists them.
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return list<string>
     */
    public static function roles(): array
    {
        return [self::NAME, self::SUBTITLE, self::GROUP, self::SUBGROUP, self::FILTER, self::FILTER_ONLY, self::DETAIL_FILTER, self::FACT, self::OPTION, self::DESCRIPTION, self::URL, self::KEYWORDS, self::HIDDEN];
    }

    /**
     * The roles one column at most can hold. A second column given one of these is shown as a fact instead.
     *
     * @return list<string>
     */
    public static function single_roles(): array
    {
        return [self::NAME, self::GROUP, self::SUBGROUP];
    }

    /**
     * Offer only one automatic match for roles that used to be exclusive.
     * Editors can explicitly assign several without changing older blocks.
     *
     * @return list<string>
     */
    public static function repeatable_roles(): array
    {
        return [self::SUBTITLE, self::DESCRIPTION, self::URL, self::KEYWORDS];
    }
}
