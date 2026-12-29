<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** How a Grid chooses its column and row counts. Children fill rows in hierarchy order. */
enum UILayoutGridConstraint: string
{
    /** Fit as many columns as possible within the group's width. */
    case Auto = 'Auto';

    /** Use up to the specified number of columns. */
    case FixedColumns = 'FixedColumns';

    /** Compute the columns needed for up to the specified number of rows. */
    case FixedRows = 'FixedRows';
}
