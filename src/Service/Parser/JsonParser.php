<?php

namespace App\Service\Parser;

use RuntimeException;

class JsonParser implements InvoiceParserInterface
{
    public function parse(string $filePath): iterable
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Failed to read file: $filePath");
        }

        $data = json_decode($content, true);
        if ($data === null) {
            throw new RuntimeException("Invalid JSON in file: $filePath");
        }

        foreach ($data as $entry) {
            yield [
                'name' => $entry['nom'] ?? throw new RuntimeException('Missing name in JSON'),
                'amount' => (float)($entry['montant'] ?? throw new RuntimeException('Missing amount in JSON')),
                'currency' => $entry['devise'] ?? throw new RuntimeException('Missing currency in JSON'),
                'date' => $entry['date'] ?? throw new RuntimeException('Missing date in JSON'),
            ];
        }
    }
}
