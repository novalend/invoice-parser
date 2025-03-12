<?php

declare(strict_types=1);

namespace App\Serializer\Invoice;

use Symfony\Component\Serializer\NameConverter\NameConverterInterface;

/**
 * Mapping for json fields name.
 *
 * @todo See if it is possible to update field names in json file to remove this mapping
 */
class JsonMappingNameConverter implements NameConverterInterface
{
    #[\Override]
    public function normalize(string $propertyName): string
    {
        return $propertyName;
    }

    #[\Override]
    public function denormalize(string $propertyName): string
    {
        return match ($propertyName) {
            'montant' => 'amount',
            'devise' => 'currency',
            'nom' => 'name',
            'date' => 'date',
            default => $propertyName
        };
    }
}
