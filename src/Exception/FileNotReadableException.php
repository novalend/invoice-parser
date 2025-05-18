<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

class FileNotReadableException extends RuntimeException
{
    public static function forPath(string $path): self
    {
        return new self("File not readable: {$path}");
    }
}
