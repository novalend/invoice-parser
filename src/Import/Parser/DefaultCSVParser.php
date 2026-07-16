<?php

namespace App\Import\Parser;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: 'default-csv')]
readonly class DefaultCSVParser implements ParserInterface
{

    public function __construct(
        private EntityManagerInterface $em,
    ) {

    }

    public function parse(string $filename): void
    {
        $d = array_map(function($r) {
            return str_getcsv($r, "\t");
        }, file($filename));

        $c = 0;

        while (true) {
            if(!isset($d[$c])) {
                break;
            }

            $this->em->getConnection()->executeStatement(
                "UPDATE invoice SET amount = {$d[$c][0]} WHERE name = '{$d[$c][2]}'"
            );

            $c++;
        }
    }
}