<?php

namespace App\Constant;

class FileConstant
{
    public const CSV = 'csv';

    public const JSON = 'json';

    public const SUPPORTED_FORMATS = [
        self::CSV,
        self::JSON,
    ];
}
