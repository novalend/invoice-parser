<?php

declare(strict_types=1);

namespace App\Exception;

class UnsupportedInvoiceFormatException extends \RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(sprintf('Aucun reader ne sait traiter le fichier "%s".', $path));
    }
}
