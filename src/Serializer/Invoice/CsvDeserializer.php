<?php

declare(strict_types=1);

namespace App\Serializer\Invoice;

use App\Entity\Invoice;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

/**
 * Deserializes csv data into Invoice entity.
 */
class CsvDeserializer implements SerializerInterface
{
    /**
     * Patch to manually add field names.
     *
     * @todo See if it is possible to add field names in csv file to remove this patch
     */
    public const CONTENT_PREFIX = "amount\tcurrency\tname\tdate\n";

    /**
     * Csv delimiter.
     */
    public const DELIMITER = "\t";

    private Serializer $serializer;

    public function __construct()
    {
        $encoders = [new CsvEncoder()];
        $normalizers = [
            new ObjectNormalizer(propertyTypeExtractor: new ReflectionExtractor()),
            new ArrayDenormalizer(),
            new DateTimeNormalizer(),
        ];

        $this->serializer = new Serializer($normalizers, $encoders);
    }

    /**
     * Deserializes csv data into Invoice entity.
     *
     * @return array<Invoice>
     */
    #[\Override]
    public function deserialize(string $content): array
    {
        /* @see CONTENT_PREFIX todo */
        $content = self::CONTENT_PREFIX.$content;

        return $this->serializer->deserialize($content, Invoice::class.'[]', 'csv', [
            'csv_delimiter' => self::DELIMITER,
        ]);
    }
}
