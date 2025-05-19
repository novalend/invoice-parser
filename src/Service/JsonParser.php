<?php

declare(strict_types=1);


namespace App\Service;


use Doctrine\ORM\EntityManagerInterface;

class JsonParser implements ParserInterface
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function parse(string $filePath): void
    {
        $content = file_get_contents($filePath);
        $invoices = json_decode($content, true);

        if (!$invoices) {
            throw new \RuntimeException("Fichier JSON invalide : $filePath");
        }

        $conn = $this->em->getConnection();

        foreach ($invoices as $invoice) {
            $name = $invoice['nom'] ?? null;
            $amount = $invoice['montant'] ?? null;

            if ($name && $amount !== null) {
                $conn->executeStatement(
                    'UPDATE invoice SET amount = :amount WHERE name = :name',
                    ['amount' => $amount, 'name' => $name]
                );
            }
        }
    }

}
