<?php

namespace App\Import\Parser;

use App\Exception\ImportException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * This version use the "json_decode" function instead of parsing every character like the v1 version
 */
#[AsTaggedItem(index: 'default-json-v2')]
readonly class DefaultJSONParserV2 implements ParserInterface
{

    public function __construct(
        private EntityManagerInterface $em,
    ) {

    }

    public function parse(string $filename): void
    {
        $data = file_get_contents($filename);
        if (!$data) {
            throw new ImportException("Unable to read file {$filename}");
        }

        $json = json_decode($data, true);
        if (null === $json) {
            throw new ImportException("Unable to parse {$filename} as JSON");
        }

        foreach ($json as $line) {
            $this->em->getConnection()->executeStatement(
                "UPDATE invoice SET amount = {$line["montant"]} WHERE name = '{$line["nom"]}'"
            );
        }
    }
}