<?php

declare(strict_types=1);

namespace App\Service\Parser;

interface ParserInterface
{
    public function supports(string $fp): bool;

    public function parse(string $fp): array;


}
