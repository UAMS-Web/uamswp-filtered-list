<?php

/**
 * One item: a row of a TablePress table.
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

final readonly class Item
{
    /**
     * @param  array<string, list<string>>  $values  The item's values in each filter and fact column, keyed by column key. A column with no value for this item is absent.
     * @param  list<array{label: string, value: string}>  $details  Nonempty descriptions in display order.
     * @param  list<array{label: string, url: string}>  $links  Valid page links in display order.
     * @param  list<string>  $options  The labels of the yes/no columns this item has a yes in, in column order.
     */
    public function __construct(
        public string $name,
        public string $subtitle = '',
        public string $group = '',
        public string $subgroup = '',
        public array $values = [],
        public array $options = [],
        public string $description = '',
        public string $url = '',
        public string $keywords = '',
        public array $details = [],
        public array $links = [],
    ) {}

    /**
     * The name as cards and the details window show it: "Nursing (BSN)".
     */
    public function display_name(): string
    {
        return $this->subtitle === '' ? $this->name : $this->name.' ('.$this->subtitle.')';
    }

    /**
     * The item's values in one column, or none.
     *
     * @return list<string>
     */
    public function values_for(string $key): array
    {
        return $this->values[$key] ?? [];
    }

    /**
     * Everything the search box matches against, lowercased, one space between fields.
     *
     * Each field is already trimmed plain text (ItemParser), so joining the
     * non-empty ones with single spaces leaves no doubled or edge whitespace.
     */
    public function search_text(): string
    {
        $parts = [$this->display_name(), $this->group, $this->subgroup, $this->keywords];

        foreach ($this->values as $values) {
            $parts[] = implode(' ', $values);
        }

        $parts[] = implode(' ', $this->options);

        return mb_strtolower(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }
}
