<?php

declare(strict_types=1);

namespace App\Serializer\Invoice;

/**
 * Get deserializes based on file type.
 *
 * Supported file type : csv, json
 */
class DeserializerFactory
{
    public const DESERIALIZERS = [
        'json' => JsonDeserializer::class,
        'csv' => CsvDeserializer::class,
    ];

    public static function getDeserializer(string $filetype): SerializerInterface
    {
        if (!isset(self::DESERIALIZERS[$filetype])) {
            throw new \Exception('File type "'.$filetype.'" unsupported');
        }

        return new (self::DESERIALIZERS[$filetype]);
    }
}
