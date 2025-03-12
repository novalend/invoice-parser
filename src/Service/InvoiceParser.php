<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Invoice;
use App\Serializer\Invoice\DeserializerFactory;

/**
 * Parse a file and extract each invoices.
 *
 * Supported file type : csv, json
 */
class InvoiceParser
{
    /**
     * Deserializes data into Invoice entity.
     *
     * @return array<Invoice>
     *
     * @throws \Exception
     */
    public function parse(string $filename): array
    {
        if (!file_exists($filename)) {
            throw new \Exception('File "'.$filename.'" not found');
        }

        if (($content = file_get_contents($filename)) === false) {
            throw new \Exception('Unable to read file : "'.$filename.'"');
        }

        $filetype = pathinfo($filename, PATHINFO_EXTENSION);

        return DeserializerFactory::getDeserializer($filetype)->deserialize($content);
    }
}
