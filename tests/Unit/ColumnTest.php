<?php

/**
 * UAMSWeb\FilteredList\Column: pure PHP, no WordPress.
 *
 * @see includes/Column.php
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Column;

it('lists every role in the order the editor shows them', function (): void {
    expect(Column::roles())->toBe(['name', 'subtitle', 'group', 'subgroup', 'filter', 'fact', 'option', 'description', 'url', 'keywords', 'hidden']);
});

it('lists the roles only one column may hold', function (): void {
    expect(Column::single_roles())->toBe(['name', 'subtitle', 'group', 'subgroup', 'description', 'url', 'keywords']);
});

it('suggests no role unless it is given one', function (): void {
    expect((new Column('pace', 'Pace', 0, Column::FACT))->suggested)->toBe('');
});
