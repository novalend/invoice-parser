<?php

declare(strict_types=1);

namespace App\Serializer\Invoice;

interface SerializerInterface
{
    /**
     * Deserializes data into Invoice entity.
     *
     * @return array<\App\Entity\Invoice>
     */
    public function deserialize(string $content): mixed;
}
