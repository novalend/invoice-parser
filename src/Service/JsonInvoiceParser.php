<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\InvoiceUpdateDTO;
use App\Exception\FileNotReadableException;
use App\Exception\ParseException;
use App\Interface\InvoiceParserInterface;

class JsonInvoiceParser implements InvoiceParserInterface
{
    /**
     * Parses a JSON file and returns an array of InvoiceUpdateDTO objects.
     *
     * @param string $filePath The path to the JSON file.
     *
     * @return InvoiceUpdateDTO[] An array of InvoiceUpdateDTO objects.
     */
    public function parse(string $filePath): array
    {
        if (!is_readable($filePath)) {
            throw FileNotReadableException::forPath($filePath);
        }

        try {
            $content = file_get_contents($filePath);
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw ParseException::jsonError($filePath, $e);
        }

        $invoices = [];

        foreach ($data as $item) {
            $invoices[] = new InvoiceUpdateDTO(
                name: $item['nom'],
                amount: (float) $item['montant'],
                currency: $item['devise']
            );
        }

        return $invoices;
    }
}
