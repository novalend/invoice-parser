<?php

namespace App\Import\Parser;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: 'default-json')]
readonly class DefaultJSONParser implements ParserInterface
{

    public function __construct(
        private EntityManagerInterface $em,
    ) {

    }

    public function parse(string $filename): void
    {
        $f = file_get_contents($filename);
        $d = preg_split("/\r\n|\n|\r/", $f);
        $c = 0;
        $m = "";
        $n = "";
        /** Tant qu'il y a une ligne */
        while (true) {
            if (!isset($d[$c])) {
                break;

            }
            if (str_contains($d[$c], "montant")) {
                $m = explode(": ", $d[$c])[1];
                $m = substr($m, 0, strlen($m) - 1);
            }
            if (str_contains($d[$c], "nom")) {
                $n = explode(": ", $d[$c])[1];
                $n = substr($n, 0, strlen($n) - 1);
            }
            if (str_contains($d[$c], "}")) {
                $this->em->getConnection()->executeStatement(
                    "UPDATE invoice SET amount = {$m} WHERE name = '{$n}'"
                );
            }
            $c++;
        }
    }
}