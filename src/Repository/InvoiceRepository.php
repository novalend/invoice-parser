<?php

declare(strict_types=1);


namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

use Doctrine\DBAL\Connection;

class InvoiceRepository extends ServiceEntityRepository
{
    private Connection $conn;

    public function __construct(Connection $conn)
    {
        $this->conn = $conn;
    }

    public function updateAmountsByNames(array $batch): void
    {
        $caseStatements = [];
        $names = [];
        $params = [];

        foreach ($batch as $i => $update) {
            $caseStatements[] = "WHEN name = :name$i THEN :amount$i";
            $names[] = ":name$i";
            $params["name$i"] = $update['name'];
            $params["amount$i"] = $update['amount'];
        }

        $sql = "UPDATE invoice SET amount = CASE " . implode(' ', $caseStatements)
            . " ELSE amount END WHERE name IN (" . implode(', ', $names) . ")";

        $this->conn->executeStatement($sql, $params);
    }

}
