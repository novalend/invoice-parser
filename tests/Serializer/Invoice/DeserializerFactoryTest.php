<?php

declare(strict_types=1);

namespace App\Tests\Serialiser\Invoice;

use App\Serializer\Invoice\CsvDeserializer;
use App\Serializer\Invoice\DeserializerFactory;
use App\Serializer\Invoice\JsonDeserializer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DeserializerFactoryTest extends KernelTestCase
{
    public function testUnsupportedFiletype(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File type "jpg" unsupported');

        (new DeserializerFactory())->getDeserializer('jpg');
    }

    /**
     * @dataProvider dataTypeProvider
     */
    public function testGetDeserializer(string $type, string $expectedClassName): void
    {
        $deserialiser =  (new DeserializerFactory())->getDeserializer($type);

        $this->assertInstanceOf($expectedClassName, $deserialiser);
    }

    public function dataTypeProvider(): array
    {
        return [
            [
                'json',
                JsonDeserializer::class
            ], [
                'csv',
                CsvDeserializer::class
            ]
        ];
    }
}
