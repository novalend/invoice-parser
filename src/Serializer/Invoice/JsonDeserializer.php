<?php

declare(strict_types=1);

namespace App\Serializer\Invoice;

use App\Entity\Invoice;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

/**
 * Deserializes json data into Invoice entity.
 */
class JsonDeserializer implements SerializerInterface
{
    private Serializer $serializer;

    public function __construct()
    {
        $encoders = [new JsonEncoder()];
        $normalizers = [
            new ObjectNormalizer(nameConverter: new JsonMappingNameConverter(), propertyTypeExtractor: new ReflectionExtractor()),
            new ArrayDenormalizer(),
            new DateTimeNormalizer(),
        ];

        $this->serializer = new Serializer($normalizers, $encoders);
    }

    /**
     * Deserializes json data into Invoice entity.
     *
     * @return array<Invoice>
     */
    #[\Override]
    public function deserialize(string $content): array
    {
        if (empty($content)) {
            return [];
        }

        return $this->serializer->deserialize($content, Invoice::class.'[]', 'json');
    }
}
