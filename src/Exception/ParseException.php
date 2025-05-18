<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

class ParseException extends RuntimeException
{
    public static function jsonError(string $path, \Throwable $e): self
    {
        return new self("Error parsing JSON file {$path}: " . $e->getMessage(), 0, $e);
    }

    public static function csvError(string $path): self
    {
        return new self("Error parsing CSV file: {$path}");
    }
}
