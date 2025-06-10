<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Parser\InvoiceParserInterface;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use RuntimeException;

class InvoiceParser
{
    private EntityManagerInterface $em;
    /** @var array<string, InvoiceParserInterface> */
    private array $parsers;

    public function __construct(EntityManagerInterface $em, iterable $parsers)
    {
        $this->em = $em;
        $this->parsers = [];
        foreach ($parsers as $parser) {
            if (!$parser instanceof InvoiceParserInterface) {
                throw new InvalidArgumentException(sprintf(
                    'Parser must implement %s, %s given',
                    InvoiceParserInterface::class,
                    get_class($parser)
                ));
            }
            $className = (new \ReflectionClass($parser))->getShortName();
            $key = strtolower($className);
            $this->parsers[$key] = $parser;
        }
    }

    public function parse(string $filePath): int
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $parserKey = match ($extension) {
            'json' => 'jsonparser',
            'csv' => 'csvparser',
            default => throw new RuntimeException("Unsupported file extension: $extension"),
        };

        if (!isset($this->parsers[$parserKey])) {
            throw new RuntimeException("Parser not found for: $parserKey");
        }

        $parser = $this->parsers[$parserKey];
        $count = 0;

        foreach ($parser->parse($filePath) as $invoiceData) {
            $this->updateInvoice(
                $invoiceData['amount'],
                $invoiceData['name'],
                $invoiceData['currency'],
                $invoiceData['date']
            );
            $count++;
        }

        return $count;
    }

    private function updateInvoice(float $amount, string $name, string $currency, string $date): void
    {
        $conn = $this->em->getConnection();

        $existing = $conn->fetchOne(
            "SELECT COUNT(*) FROM invoice WHERE name = :name AND date = :date",
            ['name' => $name, 'date' => $date]
        );

        if ((int)$existing > 0) {
            $conn->executeStatement(
                "UPDATE invoice 
             SET amount = :amount, currency = :currency 
             WHERE name = :name AND date = :date",
                [
                    'amount' => $amount,
                    'currency' => $currency,
                    'name' => $name,
                    'date' => $date,
                ]
            );
        } else {
            $conn->executeStatement(
                "INSERT INTO invoice (name, amount, currency, date) 
             VALUES (:name, :amount, :currency, :date)",
                [
                    'name' => $name,
                    'amount' => $amount,
                    'currency' => $currency,
                    'date' => $date,
                ]
            );
        }
    }
}
