<?php

declare(strict_types=1);

namespace App\Service;

interface ParserInterface
{
    public function parse(string $filePath): void;
}