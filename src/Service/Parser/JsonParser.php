<?php

declare(strict_types=1);

namespace App\Service\Parser;

class JsonParser implements ParserInterface
{
    public function supports(string $fp): bool
    {
        return str_ends_with($fp, '.json');
    }

    public function parse(string $fp): array
    {
        if (!file_exists($fp)) {
            throw new \RuntimeException("Fichier JSON non trouvé : $fp");
        }

        $content = file_get_contents($fp);
        if ($content === false) {
            return [];
        }
        
        $data = json_decode($content, true);
        if (!is_array($data)) {
            return [];
        }

        $invoices = [];
        foreach ($data as $invoice) {
            $invoices[] = [
                'name' => $invoice['nom'] ?? null,
                'amount' => $invoice['montant'] ?? 0,
            ];
        }

        return $invoices;
    }
}