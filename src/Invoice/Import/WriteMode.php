<?php

declare(strict_types=1);

namespace App\Invoice\Import;

/**
 * How parsed invoices are pushed to the database.
 */
enum WriteMode: string
{
    /** Append new rows (default). */
    case Insert = 'insert';

    /** Update the amount/currency of existing rows matched by name. */
    case Update = 'update';
}
