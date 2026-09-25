<?php

declare(strict_types=1);

namespace App\Service;

final class InvoiceUpdateReport
{
    /**
     * @param int      $updated       number of parsed invoices matched to at least one stored invoice
     * @param string[] $notFoundNames names of parsed invoices with no stored counterpart
     */
    public function __construct(
        public readonly int $updated,
        public readonly array $notFoundNames,
    ) {
    }
}
