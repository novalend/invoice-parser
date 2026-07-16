<?php

namespace App\Import\Parser;

use App\Entity\Invoice;
use App\Exception\ImportException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * This version of this parse use more "doctrine orm" than the others
 * We fetch the object and we update it in memory
 * We invoke the "flush" operation only every "FLUSH_EVERY" instead of every row
 *
 * It can be a litle more slow because we fetch an object first but the update should be faster
 */
#[AsTaggedItem(index: 'default-json-v3')]
readonly class DefaultJSONParserV3 implements ParserInterface
{

    private const FLUSH_EVERY = 10;

    public function __construct(
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {

    }

    public function parse(string $filename): void
    {
        $data = @file_get_contents($filename);
        if (!$data) {
            throw new ImportException("Unable to read file {$filename}");
        }

        $json = json_decode($data, true);
        if (null === $json) {
            throw new ImportException("Unable to parse {$filename} as JSON");
        }

        $i = 0;

        foreach ($json as $line) {
            $invoice = $this->em->getRepository(Invoice::class)->findOneBy(['name' => $line['nom']]);
            if (null === $invoice) {
                $this->logger->notice("Invoice {$line['nom']} not found");

                continue;
            }

            $invoice->setAmount($line['montant']);

            // Occurs only every "FLUSH_EVERY"
            if ($i++ % self::FLUSH_EVERY === 0) {
                $this->em->flush();
                $this->em->clear();
            }
        }

        // in case there are some invoice not updated because we didn't reach "FLUSH_EVERY"
        $this->em->flush();
        $this->em->clear();
    }
}