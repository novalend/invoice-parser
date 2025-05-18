<?php

declare(strict_types=1);

namespace App\Exception;

use InvalidArgumentException;

class UnsupportedFormatException extends InvalidArgumentException
{
    public static function forExtension(string $ext): self
    {
        return new self("Unsupported file format: {$ext}");
    }
}
